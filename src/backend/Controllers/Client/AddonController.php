<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Draco;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Pterodactyl\Models\Server;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Draco\DracoConfig;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;

class AddonController extends Controller
{
    private const UA = 'DracoSuite/1.0 (+https://pterodactyl.io)';

    private const ALLOWED_HOSTS = [
        'cdn.modrinth.com',
        'hangarcdn.papermc.io',
        'hangar.papermc.io',
        'api.spiget.org',
        'cdn.spiget.org',
        'github.com',
        'objects.githubusercontent.com',
        'release-assets.githubusercontent.com',
        'codeload.github.com',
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

    private function isEnabled(string $type): bool
    {
        $cfg = DracoConfig::get();
        return $type === 'mods' ? !empty($cfg['enable_mods']) : !empty($cfg['enable_plugins']);
    }

    private function isAllowedUrl(string $url): bool
    {
        if (!str_starts_with($url, 'https://')) return false;
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return in_array($host, self::ALLOWED_HOSTS, true);
    }

    public function search(Request $request, Server $server): JsonResponse
    {
        $type   = $request->query('type') === 'mods' ? 'mods' : 'plugins';
        $source = (string) $request->query('source', 'modrinth');
        $query  = trim((string) $request->query('q', ''));
        $loader = trim((string) $request->query('loader', ''));
        $mcVer  = trim((string) $request->query('version', ''));
        $sort   = (string) $request->query('sort', '');
        $page   = max(1, (int) $request->query('page', 1));
        $limit  = 18;
        $offset = ($page - 1) * $limit;

        if (!$this->isEnabled($type)) {
            return response()->json(['error' => ucfirst($type) . ' downloader is disabled in Edit Theme.'], 403);
        }

        try {
            if ($type === 'plugins' && $source === 'hangar') {
                return response()->json($this->searchHangar($query, $offset, $limit));
            }
            if ($type === 'plugins' && $source === 'spiget') {
                return response()->json($this->searchSpiget($query, $page, $limit));
            }
            return response()->json($this->searchModrinth($type, $query, $loader, $mcVer, $sort, $offset, $limit));
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Search failed: ' . $e->getMessage()], 502);
        }
    }

    private function searchModrinth(string $type, string $query, string $loader, string $mcVer, string $sort, int $offset, int $limit): array
    {
        $facets = [];
        if ($type === 'plugins') {
            $facets[] = $loader !== ''
                ? ["categories:{$loader}"]
                : ['categories:paper', 'categories:spigot', 'categories:bukkit', 'categories:purpur', 'categories:folia', 'categories:velocity', 'categories:bungeecord'];
        } else {
            $facets[] = ['project_type:mod'];
            $facets[] = $loader !== ''
                ? ["categories:{$loader}"]
                : ['categories:forge', 'categories:fabric', 'categories:neoforge', 'categories:quilt'];
        }
        if ($mcVer !== '') {
            $facets[] = ["versions:{$mcVer}"];
        }

        $allowedSorts = ['downloads', 'relevance', 'updated', 'newest'];
        $index = in_array($sort, $allowedSorts, true) ? $sort : ($query === '' ? 'downloads' : 'relevance');

        $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
            ->get('https://api.modrinth.com/v2/search', [
                'query'  => $query,
                'facets' => json_encode($facets),
                'limit'  => $limit,
                'offset' => $offset,
                'index'  => $index,
            ]);

        if (!$res->ok()) throw new \RuntimeException('Modrinth HTTP ' . $res->status());
        $data = $res->json();
        $items = [];
        foreach ($data['hits'] ?? [] as $h) {
            $items[] = [
                'id'          => (string) ($h['project_id'] ?? $h['slug'] ?? ''),
                'name'        => (string) ($h['title'] ?? 'Unknown'),
                'description' => (string) ($h['description'] ?? ''),
                'author'      => (string) ($h['author'] ?? ''),
                'icon'        => (string) ($h['icon_url'] ?? ''),
                'downloads'   => (int) ($h['downloads'] ?? 0),
                'source'      => 'modrinth',
                'url'         => 'https://modrinth.com/' . ($type === 'plugins' ? 'plugin' : 'mod') . '/' . ($h['slug'] ?? ''),
            ];
        }
        return ['items' => $items, 'total' => (int) ($data['total_hits'] ?? count($items))];
    }

    private function searchHangar(string $query, int $offset, int $limit): array
    {
        $params = ['limit' => $limit, 'offset' => $offset, 'sort' => '-downloads'];
        if ($query !== '') $params['q'] = $query;

        $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
            ->get('https://hangar.papermc.io/api/v1/projects', $params);

        if (!$res->ok()) throw new \RuntimeException('Hangar HTTP ' . $res->status());
        $data = $res->json();
        $items = [];
        foreach ($data['result'] ?? [] as $p) {
            $owner = (string) ($p['namespace']['owner'] ?? '');
            $slug  = (string) ($p['namespace']['slug'] ?? $p['name'] ?? '');
            $items[] = [
                'id'          => $slug,
                'name'        => (string) ($p['name'] ?? $slug),
                'description' => (string) ($p['description'] ?? ''),
                'author'      => $owner,
                'icon'        => (string) ($p['avatarUrl'] ?? ''),
                'downloads'   => (int) ($p['stats']['downloads'] ?? 0),
                'source'      => 'hangar',
                'url'         => "https://hangar.papermc.io/{$owner}/{$slug}",
            ];
        }
        return ['items' => $items, 'total' => (int) ($data['pagination']['count'] ?? count($items))];
    }

    private function searchSpiget(string $query, int $page, int $limit): array
    {
        $endpoint = $query !== ''
            ? 'https://api.spiget.org/v2/search/resources/' . rawurlencode($query)
            : 'https://api.spiget.org/v2/resources';

        $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
            ->get($endpoint, ['size' => $limit, 'page' => $page, 'sort' => '-downloads']);

        if ($res->status() === 404) return ['items' => [], 'total' => 0];
        if (!$res->ok()) throw new \RuntimeException('Spiget HTTP ' . $res->status());

        $items = [];
        foreach ($res->json() ?? [] as $r) {
            if (!empty($r['premium']) || !empty($r['external'])) continue;
            $iconUrl = !empty($r['icon']['url']) ? 'https://www.spigotmc.org/' . ltrim((string) $r['icon']['url'], '/') : '';
            $items[] = [
                'id'          => (string) $r['id'],
                'name'        => (string) ($r['name'] ?? 'Plugin'),
                'description' => (string) ($r['tag'] ?? ''),
                'author'      => 'SpigotMC',
                'icon'        => $iconUrl,
                'downloads'   => (int) ($r['downloads'] ?? 0),
                'source'      => 'spiget',
                'url'         => 'https://www.spigotmc.org/resources/' . $r['id'],
            ];
        }
        return ['items' => $items, 'total' => count($items)];
    }

    public function versions(Request $request, Server $server): JsonResponse
    {
        $source = (string) $request->query('source', 'modrinth');
        $id     = trim((string) $request->query('id', ''));
        $loader = trim((string) $request->query('loader', ''));
        $mcVer  = trim((string) $request->query('version', ''));

        if ($id === '') return response()->json(['versions' => []]);

        try {
            $versions = [];

            if ($source === 'modrinth') {
                $params = [];
                if ($loader !== '') $params['loaders'] = json_encode([$loader]);
                if ($mcVer !== '') $params['game_versions'] = json_encode([$mcVer]);

                $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
                    ->get('https://api.modrinth.com/v2/project/' . rawurlencode($id) . '/version', $params);

                foreach (array_slice($res->json() ?? [], 0, 24) as $v) {
                    $file = null;
                    foreach ($v['files'] ?? [] as $f) {
                        if (!empty($f['primary'])) { $file = $f; break; }
                    }
                    if (!$file) $file = $v['files'][0] ?? null;
                    if (!$file || empty($file['url'])) continue;

                    $versions[] = [
                        'name'     => (string) ($v['name'] ?? $v['version_number']),
                        'version'  => (string) ($v['version_number'] ?? ''),
                        'mc'       => implode(', ', array_slice($v['game_versions'] ?? [], 0, 5)),
                        'loaders'  => implode(', ', $v['loaders'] ?? []),
                        'filename' => (string) $file['filename'],
                        'url'      => (string) $file['url'],
                    ];
                }
            } elseif ($source === 'hangar') {
                $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
                    ->get('https://hangar.papermc.io/api/v1/projects/' . rawurlencode($id) . '/versions', ['limit' => 18]);

                foreach ($res->json()['result'] ?? [] as $v) {
                    $downloads = $v['downloads'] ?? [];
                    $dl = $downloads['PAPER'] ?? $downloads['VELOCITY'] ?? $downloads['WATERFALL'] ?? (reset($downloads) ?: null);
                    $url = is_array($dl) ? ($dl['downloadUrl'] ?? $dl['externalUrl'] ?? null) : null;
                    if (!$url || !$this->isAllowedUrl((string) $url)) continue;

                    $mcList = $v['platformDependencies']['PAPER'] ?? $v['platformDependencies']['VELOCITY'] ?? [];
                    $versions[] = [
                        'name'     => (string) ($v['name'] ?? 'Release'),
                        'version'  => (string) ($v['name'] ?? ''),
                        'mc'       => implode(', ', array_slice($mcList, 0, 5)),
                        'loaders'  => implode(', ', array_keys($downloads)),
                        'filename' => (string) ($dl['fileInfo']['name'] ?? ($id . '-' . ($v['name'] ?? 'latest') . '.jar')),
                        'url'      => (string) $url,
                    ];
                }
            } elseif ($source === 'spiget') {
                $safeId = preg_replace('/[^0-9]/', '', $id);
                if ($safeId !== '') {
                    $versions[] = [
                        'name'     => 'Latest SpigotMC Release',
                        'version'  => 'Latest',
                        'mc'       => 'Spigot / Paper',
                        'loaders'  => 'spigot',
                        'filename' => 'spigot-' . $safeId . '.jar',
                        'url'      => "https://api.spiget.org/v2/resources/{$safeId}/download",
                    ];
                }
            }

            return response()->json(['versions' => $versions]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage(), 'versions' => []], 502);
        }
    }

    public function installed(Request $request, Server $server): JsonResponse
    {
        $type   = $request->query('type') === 'mods' ? 'mods' : 'plugins';
        $folder = $type === 'mods' ? '/mods' : '/plugins';

        try {
            $raw = $this->fileRepository->setServer($server)->getDirectory($folder);
            $files = [];
            foreach ($raw as $entry) {
                $isFile = isset($entry['file']) ? (bool) $entry['file'] : (($entry['mimetype'] ?? '') !== 'inode/directory');
                if (!$isFile) continue;
                $name = (string) ($entry['name'] ?? '');
                if ($name === '' || !str_ends_with(strtolower($name), '.jar')) continue;
                $files[] = [
                    'name'        => $name,
                    'size'        => (int) ($entry['size'] ?? 0),
                    'modified_at' => (string) ($entry['modified_at'] ?? ''),
                ];
            }
            usort($files, function ($a, $b) {
                return strcasecmp($a['name'], $b['name']);
            });
            return response()->json(['folder' => $folder, 'files' => $files]);
        } catch (\Throwable $e) {
            return response()->json(['folder' => $folder, 'files' => []]);
        }
    }

    public function install(Request $request, Server $server): JsonResponse
    {
        $type = $request->input('type') === 'mods' ? 'mods' : 'plugins';
        if (!$this->isEnabled($type)) {
            return response()->json(['error' => 'This addon is disabled in Edit Theme.'], 403);
        }
        if (!$this->hasPermission($request, $server, 'file.create')) {
            return response()->json(['error' => 'Missing file.create permission.'], 403);
        }

        $url      = trim((string) $request->input('url', ''));
        $filename = basename(trim((string) $request->input('filename', 'addon.jar')));
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) ?: 'addon.jar';
        if (!str_ends_with(strtolower($filename), '.jar')) {
            $filename .= '.jar';
        }

        if (!$this->isAllowedUrl($url)) {
            $host = (string) parse_url($url, PHP_URL_HOST);
            return response()->json(['error' => 'Download host is not permitted: ' . $host], 422);
        }

        $folder = $type === 'mods' ? 'mods' : 'plugins';
        $repo   = $this->fileRepository->setServer($server);

        try {
            $repo->createDirectory($folder, '/');
        } catch (\Throwable $e) {
            // Folder already exists
        }

        try {
            $repo->pull($url, "/{$folder}", [
                'filename'   => $filename,
                'use_header' => false,
                'foreground' => true,
            ]);
            return response()->json(['message' => "Installed {$filename} into /{$folder}. Restart your server to load it."]);
        } catch (\Throwable $pullError) {
            try {
                $dl = Http::withHeaders(['User-Agent' => self::UA])->timeout(45)->get($url);
                if (!$dl->ok()) throw new \RuntimeException('Download HTTP ' . $dl->status());
                $repo->putContent("/{$folder}/{$filename}", $dl->body());
                return response()->json(['message' => "Installed {$filename} into /{$folder}. Restart your server to load it."]);
            } catch (\Throwable $e) {
                return response()->json(['error' => 'Install failed: ' . $e->getMessage()], 500);
            }
        }
    }

    public function delete(Request $request, Server $server): JsonResponse
    {
        if (!$this->hasPermission($request, $server, 'file.delete')) {
            return response()->json(['error' => 'Missing file.delete permission.'], 403);
        }

        $type     = $request->input('type') === 'mods' ? 'mods' : 'plugins';
        $folder   = $type === 'mods' ? '/mods' : '/plugins';
        $filename = basename(trim((string) $request->input('filename', '')));

        if ($filename === '' || str_contains($filename, '..')) {
            return response()->json(['error' => 'Invalid filename.'], 422);
        }

        try {
            $this->fileRepository->setServer($server)->deleteFiles($folder, [$filename]);
            return response()->json(['message' => "Deleted {$filename} from {$folder}."]);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Delete failed: ' . $e->getMessage()], 500);
        }
    }
}
// END AddonController.php
