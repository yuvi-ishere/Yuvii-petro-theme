<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Draco;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Pterodactyl\Models\Server;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Draco\DracoConfig;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;

class ModpackController extends Controller
{
    private const UA = 'DracoSuite/1.0 (+https://pterodactyl.io)';

    private const ALLOWED_HOSTS = [
        'cdn.modrinth.com',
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

    private function isAllowedUrl(string $url): bool
    {
        if (!str_starts_with($url, 'https://')) return false;
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return in_array($host, self::ALLOWED_HOSTS, true);
    }

    private function sanitizeRelativePath(string $path): ?string
    {
        $p = str_replace('\\', '/', trim($path));
        $p = ltrim($p, '/');
        if ($p === '' || str_contains($p, "\0")) return null;
        $parts = explode('/', $p);
        $clean = [];
        foreach ($parts as $seg) {
            if ($seg === '' || $seg === '.') continue;
            if ($seg === '..') return null;
            $clean[] = $seg;
        }
        return empty($clean) ? null : implode('/', $clean);
    }

    private function ensureDirTree(DaemonFileRepository $repo, string $dirPath, array &$cache): void
    {
        $dirPath = trim($dirPath, '/');
        if ($dirPath === '' || isset($cache[$dirPath])) return;

        $parts = explode('/', $dirPath);
        $parent = '/';
        $built = '';
        foreach ($parts as $seg) {
            $built = $built === '' ? $seg : ($built . '/' . $seg);
            if (!isset($cache[$built])) {
                try {
                    $repo->createDirectory($seg, $parent);
                } catch (\Throwable $e) {
                    // Already exists
                }
                $cache[$built] = true;
            }
            $parent = '/' . $built;
        }
    }

    public function search(Request $request, Server $server): JsonResponse
    {
        $cfg = DracoConfig::get();
        if (empty($cfg['enable_modpacks'])) {
            return response()->json(['error' => 'Modpacks installer is disabled in Edit Theme.'], 403);
        }

        $query  = trim((string) $request->query('q', ''));
        $loader = trim((string) $request->query('loader', ''));
        $mcVer  = trim((string) $request->query('version', ''));
        $page   = max(1, (int) $request->query('page', 1));
        $limit  = 18;
        $offset = ($page - 1) * $limit;

        $facets = [['project_type:modpack']];
        if ($loader !== '') $facets[] = ["categories:{$loader}"];
        if ($mcVer !== '')  $facets[] = ["versions:{$mcVer}"];

        try {
            $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
                ->get('https://api.modrinth.com/v2/search', [
                    'query'  => $query,
                    'facets' => json_encode($facets),
                    'limit'  => $limit,
                    'offset' => $offset,
                    'index'  => $query === '' ? 'downloads' : 'relevance',
                ]);

            if (!$res->ok()) throw new \RuntimeException('Modrinth HTTP ' . $res->status());
            $data = $res->json();
            $items = [];
            foreach ($data['hits'] ?? [] as $h) {
                $items[] = [
                    'id'          => (string) ($h['project_id'] ?? $h['slug'] ?? ''),
                    'name'        => (string) ($h['title'] ?? 'Modpack'),
                    'description' => (string) ($h['description'] ?? ''),
                    'author'      => (string) ($h['author'] ?? ''),
                    'icon'        => (string) ($h['icon_url'] ?? ''),
                    'downloads'   => (int) ($h['downloads'] ?? 0),
                    'categories'  => array_values(array_intersect($h['categories'] ?? [], ['forge', 'fabric', 'neoforge', 'quilt'])),
                    'url'         => 'https://modrinth.com/modpack/' . ($h['slug'] ?? ''),
                ];
            }
            return response()->json(['items' => $items, 'total' => (int) ($data['total_hits'] ?? count($items))]);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Modpack search failed: ' . $e->getMessage()], 502);
        }
    }

    public function versions(Request $request, Server $server): JsonResponse
    {
        $id     = trim((string) $request->query('id', ''));
        $loader = trim((string) $request->query('loader', ''));
        $mcVer  = trim((string) $request->query('version', ''));
        if ($id === '') return response()->json(['versions' => []]);

        try {
            $params = [];
            if ($loader !== '') $params['loaders'] = json_encode([$loader]);
            if ($mcVer !== '')  $params['game_versions'] = json_encode([$mcVer]);

            $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)
                ->get('https://api.modrinth.com/v2/project/' . rawurlencode($id) . '/version', $params);

            $versions = [];
            foreach (array_slice($res->json() ?? [], 0, 20) as $v) {
                $file = null;
                foreach ($v['files'] ?? [] as $f) {
                    if (str_ends_with(strtolower((string) ($f['filename'] ?? '')), '.mrpack')) {
                        $file = $f;
                        break;
                    }
                }
                if (!$file || empty($file['url'])) continue;
                $versions[] = [
                    'name'     => (string) ($v['name'] ?? $v['version_number']),
                    'version'  => (string) ($v['version_number'] ?? ''),
                    'mc'       => implode(', ', array_slice($v['game_versions'] ?? [], 0, 5)),
                    'loaders'  => implode(', ', $v['loaders'] ?? []),
                    'filename' => (string) $file['filename'],
                    'size'     => (int) ($file['size'] ?? 0),
                    'url'      => (string) $file['url'],
                ];
            }
            return response()->json(['versions' => $versions]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage(), 'versions' => []], 502);
        }
    }

    public function prepare(Request $request, Server $server): JsonResponse
    {
        $cfg = DracoConfig::get();
        if (empty($cfg['enable_modpacks'])) {
            return response()->json(['error' => 'Modpacks installer is disabled in Edit Theme.'], 403);
        }
        if (!$this->hasPermission($request, $server, 'file.create')) {
            return response()->json(['error' => 'Missing file.create permission.'], 403);
        }
        if (!class_exists(\ZipArchive::class)) {
            return response()->json(['error' => 'PHP zip extension (php-zip) is not installed on this server.'], 500);
        }

        $url  = trim((string) $request->input('url', ''));
        $wipe = (bool) $request->input('wipe_mods', false);

        if (!$this->isAllowedUrl($url)) {
            return response()->json(['error' => 'Invalid or unpermitted .mrpack URL.'], 422);
        }

        @set_time_limit(180);

        $tmpFile = tempnam(sys_get_temp_dir(), 'draco_mrpack_');
        if ($tmpFile === false) {
            return response()->json(['error' => 'Unable to allocate temporary file.'], 500);
        }

        try {
            $dl = Http::withHeaders(['User-Agent' => self::UA])->timeout(60)->sink($tmpFile)->get($url);
            if (!$dl->ok()) {
                throw new \RuntimeException('Failed to download .mrpack (HTTP ' . $dl->status() . ')');
            }

            $zip = new \ZipArchive();
            if ($zip->open($tmpFile) !== true) {
                throw new \RuntimeException('Unable to open .mrpack archive.');
            }

            $rawIndex = $zip->getFromName('modrinth.index.json');
            if ($rawIndex === false) {
                $zip->close();
                throw new \RuntimeException('modrinth.index.json missing inside .mrpack.');
            }

            $index = json_decode($rawIndex, true);
            if (!is_array($index)) {
                $zip->close();
                throw new \RuntimeException('Invalid modrinth.index.json format.');
            }

            $repo = $this->fileRepository->setServer($server);
            $dirCache = [];

            // Optional clean wipe of existing /mods and /config folders
            if ($wipe && $this->hasPermission($request, $server, 'file.delete')) {
                try {
                    $repo->deleteFiles('/', ['mods', 'config']);
                } catch (\Throwable $e) {
                    // Ignore if folders do not exist yet
                }
            }

            // Apply overrides/ and server-overrides/ cleanly (skip files > 8 MB to avoid memory spikes)
            $overridesCount = 0;
            $prefixes = ['overrides/', 'server-overrides/'];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = (string) $zip->getNameIndex($i);
                if (str_ends_with($entryName, '/')) continue;

                $rel = null;
                foreach ($prefixes as $pref) {
                    if (str_starts_with($entryName, $pref)) {
                        $rel = $this->sanitizeRelativePath(substr($entryName, strlen($pref)));
                        break;
                    }
                }
                if ($rel === null) continue;

                $stat = $zip->statIndex($i);
                if (is_array($stat) && ($stat['size'] ?? 0) > (8 * 1024 * 1024)) continue;

                $content = $zip->getFromIndex($i);
                if ($content === false) continue;

                $dir = dirname($rel);
                if ($dir !== '.' && $dir !== '') {
                    $this->ensureDirTree($repo, $dir, $dirCache);
                }
                try {
                    $repo->putContent('/' . $rel, $content);
                    $overridesCount++;
                } catch (\Throwable $e) {
                    // Continue applying remaining overrides
                }
            }
            $zip->close();

            // Collect server-compatible mod downloads
            $files = [];
            $skippedClientOnly = 0;
            foreach ($index['files'] ?? [] as $f) {
                $serverEnv = strtolower((string) ($f['env']['server'] ?? 'required'));
                if ($serverEnv === 'unsupported') {
                    $skippedClientOnly++;
                    continue;
                }
                $relPath = $this->sanitizeRelativePath((string) ($f['path'] ?? ''));
                if ($relPath === null) continue;

                $dlUrl = '';
                foreach ($f['downloads'] ?? [] as $candidate) {
                    if ($this->isAllowedUrl((string) $candidate)) {
                        $dlUrl = (string) $candidate;
                        break;
                    }
                }
                if ($dlUrl === '') continue;

                $files[] = [
                    'path' => $relPath,
                    'url'  => $dlUrl,
                ];
            }

            return response()->json([
                'name'                => (string) ($index['name'] ?? 'Modpack'),
                'version'             => (string) ($index['versionId'] ?? ''),
                'dependencies'        => $index['dependencies'] ?? [],
                'overrides_applied'   => $overridesCount,
                'skipped_client_only' => $skippedClientOnly,
                'files'               => $files,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        } finally {
            if (is_file($tmpFile)) @unlink($tmpFile);
        }
    }

    public function installBatch(Request $request, Server $server): JsonResponse
    {
        $cfg = DracoConfig::get();
        if (empty($cfg['enable_modpacks'])) {
            return response()->json(['error' => 'Modpacks installer is disabled.'], 403);
        }
        if (!$this->hasPermission($request, $server, 'file.create')) {
            return response()->json(['error' => 'Missing file.create permission.'], 403);
        }

        $batch = $request->input('files', []);
        if (!is_array($batch) || empty($batch)) {
            return response()->json(['installed' => 0, 'failed' => 0, 'errors' => []]);
        }
        $batch = array_slice($batch, 0, 8);

        @set_time_limit(120);
        $repo = $this->fileRepository->setServer($server);
        $dirCache = [];
        $installed = 0;
        $failed = 0;
        $errors = [];

        foreach ($batch as $item) {
            $relPath = $this->sanitizeRelativePath((string) ($item['path'] ?? ''));
            $url     = trim((string) ($item['url'] ?? ''));
            if ($relPath === null || !$this->isAllowedUrl($url)) {
                $failed++;
                continue;
            }

            $dir = dirname($relPath);
            $dir = ($dir === '.' || $dir === '') ? '' : $dir;
            $filename = basename($relPath);
            $targetDir = $dir === '' ? '/' : ('/' . $dir);

            if ($dir !== '') {
                $this->ensureDirTree($repo, $dir, $dirCache);
            }

            try {
                $repo->pull($url, $targetDir, [
                    'filename'   => $filename,
                    'use_header' => false,
                    'foreground' => true,
                ]);
                $installed++;
            } catch (\Throwable $pullErr) {
                try {
                    $dl = Http::withHeaders(['User-Agent' => self::UA])->timeout(35)->get($url);
                    if (!$dl->ok()) throw new \RuntimeException('HTTP ' . $dl->status());
                    $repo->putContent('/' . $relPath, $dl->body());
                    $installed++;
                } catch (\Throwable $e) {
                    $failed++;
                    $errors[] = $filename . ': ' . $e->getMessage();
                }
            }
        }

        return response()->json([
            'installed' => $installed,
            'failed'    => $failed,
            'errors'    => $errors,
        ]);
    }
}
// END ModpackController.php
