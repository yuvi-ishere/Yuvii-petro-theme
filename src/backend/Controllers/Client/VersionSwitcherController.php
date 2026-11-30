<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Draco;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerVariable;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Draco\DracoConfig;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;

class VersionSwitcherController extends Controller
{
    private const UA = 'DracoSuite/1.0 (+https://pterodactyl.io)';

    private const SOFTWARES = ['paper', 'purpur', 'vanilla', 'fabric', 'velocity', 'folia'];

    private const ALLOWED_HOSTS = [
        'fill-data.papermc.io',
        'fill.papermc.io',
        'api.purpurmc.org',
        'piston-data.mojang.com',
        'launcher.mojang.com',
        'meta.fabricmc.net',
    ];

    private DaemonFileRepository $fileRepository;

    public function __construct(DaemonFileRepository $fileRepository)
    {
        $this->fileRepository = $fileRepository;
    }

    private function hasPermission(Request $request, Server $server, string $perm): bool
    {
        $user = $request->user();
        if (!$user) return false;
        if ($user->root_admin || (int) $server->owner_id === (int) $user->id) return true;
        $sub = $server->subusers()->where('user_id', $user->id)->first();
        return $sub && in_array($perm, $sub->permissions ?? [], true);
    }

    private function isAllowedUrl(string $url): bool
    {
        if (!str_starts_with($url, 'https://')) return false;
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return in_array($host, self::ALLOWED_HOSTS, true);
    }

    private function detectJarFilename(Server $server): string
    {
        $server->loadMissing('variables');
        foreach ($server->variables as $var) {
            if (strtoupper((string) $var->env_variable) === 'SERVER_JARFILE') {
                $val = basename(trim((string) ($var->server_value ?: $var->default_value)));
                $val = preg_replace('/[^a-zA-Z0-9._-]/', '_', $val) ?: '';
                if ($val !== '' && str_ends_with(strtolower($val), '.jar')) {
                    return $val;
                }
            }
        }
        return 'server.jar';
    }

    public function versions(Request $request, Server $server): JsonResponse
    {
        $cfg = DracoConfig::get();
        if (empty($cfg['enable_versions'])) {
            return response()->json(['error' => 'Version Switcher is disabled in Edit Theme.'], 403);
        }

        $software = strtolower(trim((string) $request->query('software', 'paper')));
        if (!in_array($software, self::SOFTWARES, true)) {
            return response()->json(['error' => 'Unsupported software type.'], 422);
        }

        try {
            $list = Cache::remember("draco_ver_list_{$software}", 600, function () use ($software) {
                if (in_array($software, ['paper', 'velocity', 'folia'], true)) {
                    return $this->fetchPaperFillVersions($software);
                }
                if ($software === 'purpur') {
                    return $this->fetchPurpurVersions();
                }
                if ($software === 'vanilla') {
                    return $this->fetchVanillaVersions();
                }
                return $this->fetchFabricVersions();
            });

            return response()->json([
                'software' => $software,
                'jar_name' => $this->detectJarFilename($server),
                'versions' => $list,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Could not fetch versions: ' . $e->getMessage()], 502);
        }
    }

    private function fetchPaperFillVersions(string $project): array
    {
        $res = Http::withHeaders(['User-Agent' => self::UA, 'Accept' => 'application/json'])
            ->timeout(12)
            ->get("https://fill.papermc.io/v3/projects/{$project}/versions");

        if (!$res->ok()) throw new \RuntimeException("PaperMC Fill v3 HTTP {$res->status()}");
        $data = $res->json();
        $out = [];
        foreach ($data['versions'] ?? [] as $entry) {
            $verObj = $entry['version'] ?? $entry;
            $id = (string) ($verObj['id'] ?? '');
            if ($id === '') continue;
            $out[] = [
                'id'      => $id,
                'support' => (string) ($verObj['support']['status'] ?? 'SUPPORTED'),
                'java'    => isset($verObj['java']['version']['minimum']) ? (int) $verObj['java']['version']['minimum'] : null,
            ];
        }
        return $out;
    }

    private function fetchPurpurVersions(): array
    {
        $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
            ->get('https://api.purpurmc.org/v2/purpur');

        if (!$res->ok()) throw new \RuntimeException("PurpurMC HTTP {$res->status()}");
        $vers = array_reverse($res->json()['versions'] ?? []);
        $out = [];
        foreach ($vers as $v) {
            $out[] = ['id' => (string) $v, 'support' => 'SUPPORTED', 'java' => null];
        }
        return $out;
    }

    private function fetchVanillaVersions(): array
    {
        $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
            ->get('https://piston-meta.mojang.com/mc/game/version_manifest_v2.json');

        if (!$res->ok()) throw new \RuntimeException("Mojang API HTTP {$res->status()}");
        $out = [];
        foreach ($res->json()['versions'] ?? [] as $v) {
            if (($v['type'] ?? '') !== 'release') continue;
            $out[] = [
                'id'      => (string) ($v['id'] ?? ''),
                'support' => 'RELEASE',
                'java'    => null,
            ];
        }
        return $out;
    }

    private function fetchFabricVersions(): array
    {
        $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
            ->get('https://meta.fabricmc.net/v2/versions/game');

        if (!$res->ok()) throw new \RuntimeException("Fabric Meta HTTP {$res->status()}");
        $out = [];
        foreach ($res->json() ?? [] as $v) {
            if (empty($v['stable'])) continue;
            $out[] = [
                'id'      => (string) ($v['version'] ?? ''),
                'support' => 'STABLE',
                'java'    => null,
            ];
        }
        return $out;
    }

    public function builds(Request $request, Server $server): JsonResponse
    {
        $cfg = DracoConfig::get();
        if (empty($cfg['enable_versions'])) {
            return response()->json(['error' => 'Version Switcher is disabled in Edit Theme.'], 403);
        }

        $software = strtolower(trim((string) $request->query('software', 'paper')));
        $version  = trim((string) $request->query('version', ''));
        if (!in_array($software, self::SOFTWARES, true) || $version === '') {
            return response()->json(['error' => 'Invalid software or version.'], 422);
        }

        try {
            $builds = [];
            $javaMin = null;

            if (in_array($software, ['paper', 'velocity', 'folia'], true)) {
                $res = Http::withHeaders(['User-Agent' => self::UA, 'Accept' => 'application/json'])
                    ->timeout(12)
                    ->get("https://fill.papermc.io/v3/projects/{$software}/versions/" . rawurlencode($version) . "/builds");

                if (!$res->ok()) throw new \RuntimeException("Fill v3 builds HTTP {$res->status()}");
                $json = $res->json();
                $rows = isset($json['builds']) && is_array($json['builds']) ? $json['builds'] : (is_array($json) ? $json : []);

                foreach (array_slice($rows, 0, 15) as $b) {
                    $dl = $b['downloads']['server:default'] ?? $b['downloads']['application'] ?? null;
                    $url = is_array($dl) ? ($dl['url'] ?? null) : null;
                    if (!$url || !$this->isAllowedUrl((string) $url)) continue;
                    $builds[] = [
                        'id'       => (string) ($b['id'] ?? 'latest'),
                        'label'    => 'Build #' . ($b['id'] ?? 'latest'),
                        'channel'  => (string) ($b['channel'] ?? 'STABLE'),
                        'filename' => (string) ($dl['name'] ?? "{$software}-{$version}.jar"),
                        'size'     => (int) ($dl['size'] ?? 0),
                        'url'      => (string) $url,
                    ];
                }
            } elseif ($software === 'purpur') {
                $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
                    ->get('https://api.purpurmc.org/v2/purpur/' . rawurlencode($version));

                if (!$res->ok()) throw new \RuntimeException("PurpurMC HTTP {$res->status()}");
                $all = array_reverse($res->json()['builds']['all'] ?? []);
                foreach (array_slice($all, 0, 15) as $idx => $bid) {
                    $builds[] = [
                        'id'       => (string) $bid,
                        'label'    => 'Build #' . $bid,
                        'channel'  => $idx === 0 ? 'LATEST' : 'STABLE',
                        'filename' => "purpur-{$version}-{$bid}.jar",
                        'size'     => 0,
                        'url'      => "https://api.purpurmc.org/v2/purpur/" . rawurlencode($version) . "/" . rawurlencode((string) $bid) . "/download",
                    ];
                }
            } elseif ($software === 'vanilla') {
                $manifest = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
                    ->get('https://piston-meta.mojang.com/mc/game/version_manifest_v2.json')->json();

                $metaUrl = null;
                foreach ($manifest['versions'] ?? [] as $v) {
                    if (($v['id'] ?? '') === $version) {
                        $metaUrl = (string) ($v['url'] ?? '');
                        break;
                    }
                }
                if (!$metaUrl) throw new \RuntimeException('Vanilla version metadata not found.');

                $vMeta = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)->get($metaUrl)->json();
                $srvDl = $vMeta['downloads']['server'] ?? null;
                if (!$srvDl || empty($srvDl['url'])) {
                    throw new \RuntimeException('Official server.jar is not published for Minecraft ' . $version);
                }
                $javaMin = isset($vMeta['javaVersion']['majorVersion']) ? (int) $vMeta['javaVersion']['majorVersion'] : null;
                $builds[] = [
                    'id'       => $version,
                    'label'    => "Official Vanilla {$version}",
                    'channel'  => 'RELEASE',
                    'filename' => "vanilla-{$version}.jar",
                    'size'     => (int) ($srvDl['size'] ?? 0),
                    'url'      => (string) $srvDl['url'],
                ];
            } elseif ($software === 'fabric') {
                $loadersRes = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
                    ->get('https://meta.fabricmc.net/v2/versions/loader/' . rawurlencode($version));
                $instRes = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
                    ->get('https://meta.fabricmc.net/v2/versions/installer');

                if (!$loadersRes->ok() || !$instRes->ok()) {
                    throw new \RuntimeException('Fabric Meta lookup failed.');
                }

                $installerVer = '1.0.1';
                foreach ($instRes->json() ?? [] as $inst) {
                    if (!empty($inst['stable']) && !empty($inst['version'])) {
                        $installerVer = (string) $inst['version'];
                        break;
                    }
                }

                foreach (array_slice($loadersRes->json() ?? [], 0, 12) as $idx => $entry) {
                    $lVer = (string) ($entry['loader']['version'] ?? '');
                    if ($lVer === '') continue;
                    $stable = !empty($entry['loader']['stable']);
                    $builds[] = [
                        'id'       => $lVer,
                        'label'    => "Fabric Loader {$lVer} (Installer {$installerVer})",
                        'channel'  => $idx === 0 ? 'RECOMMENDED' : ($stable ? 'STABLE' : 'BETA'),
                        'filename' => "fabric-server-mc.{$version}-loader.{$lVer}.jar",
                        'size'     => 0,
                        'url'      => "https://meta.fabricmc.net/v2/versions/loader/" . rawurlencode($version) . "/" . rawurlencode($lVer) . "/" . rawurlencode($installerVer) . "/server/jar",
                    ];
                }
            }

            return response()->json([
                'software' => $software,
                'version'  => $version,
                'jar_name' => $this->detectJarFilename($server),
                'java_min' => $javaMin,
                'builds'   => $builds,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage(), 'builds' => []], 502);
        }
    }

    public function install(Request $request, Server $server): JsonResponse
    {
        $cfg = DracoConfig::get();
        if (empty($cfg['enable_versions'])) {
            return response()->json(['error' => 'Version Switcher is disabled in Edit Theme.'], 403);
        }
        if (!$this->hasPermission($request, $server, 'file.create')) {
            return response()->json(['error' => 'Missing file.create permission.'], 403);
        }

        $software  = strtolower(trim((string) $request->input('software', 'paper')));
        $version   = trim((string) $request->input('version', ''));
        $buildId   = trim((string) $request->input('build', 'latest'));
        $url       = trim((string) $request->input('url', ''));
        $wipeAll   = (bool) $request->input('wipe_files', false);
        $deleteOld = (bool) $request->input('delete_old_jar', true);

        if (!$this->isAllowedUrl($url)) {
            $host = (string) parse_url($url, PHP_URL_HOST);
            return response()->json(['error' => 'Download host is not permitted: ' . $host], 422);
        }
        if ($wipeAll && !$this->hasPermission($request, $server, 'file.delete')) {
            return response()->json(['error' => 'Missing file.delete permission to wipe server files.'], 403);
        }

        @set_time_limit(180);
        $jarName = $this->detectJarFilename($server);
        $repo    = $this->fileRepository->setServer($server);

        try {
            if ($wipeAll) {
                $entries = $repo->getDirectory('/');
                $names = [];
                foreach ($entries as $e) {
                    if (!empty($e['name'])) $names[] = (string) $e['name'];
                }
                if (!empty($names)) {
                    $repo->deleteFiles('/', $names);
                }
            } elseif ($deleteOld && $this->hasPermission($request, $server, 'file.delete')) {
                try {
                    $repo->deleteFiles('/', [$jarName]);
                } catch (\Throwable $e) {
                    // File may not exist yet
                }
            }

            try {
                $repo->pull($url, '/', [
                    'filename'   => $jarName,
                    'use_header' => false,
                    'foreground' => true,
                ]);
            } catch (\Throwable $pullErr) {
                $dl = Http::withHeaders(['User-Agent' => self::UA])->timeout(90)->get($url);
                if (!$dl->ok()) throw new \RuntimeException('Download failed (HTTP ' . $dl->status() . ')');
                $repo->putContent('/' . $jarName, $dl->body());
            }

            // Keep matching startup variables in sync if present on this egg
            $server->loadMissing('variables');
            foreach ($server->variables as $var) {
                $env = strtoupper((string) $var->env_variable);
                $newVal = null;
                if (in_array($env, ['MINECRAFT_VERSION', 'MC_VERSION', 'VERSION'], true) && $version !== '') {
                    $newVal = $version;
                } elseif (in_array($env, ['BUILD_NUMBER', 'DL_VERSION'], true) && $buildId !== '') {
                    $newVal = $buildId;
                } elseif ($env === 'SERVER_JARFILE') {
                    $newVal = $jarName;
                }
                if ($newVal !== null) {
                    ServerVariable::query()->updateOrCreate(
                        ['server_id' => $server->id, 'variable_id' => $var->id],
                        ['variable_value' => $newVal]
                    );
                }
            }

            $prettySw = ucfirst($software);
            return response()->json([
                'message'  => "Installed {$prettySw} {$version} ({$buildId}) as /{$jarName}. Restart your server to boot it.",
                'jar_name' => $jarName,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Version install failed: ' . $e->getMessage()], 500);
        }
    }
}
// END VersionSwitcherController.php
