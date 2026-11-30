<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Draco;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Nest;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerVariable;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Draco\DracoConfig;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;
use Pterodactyl\Services\Servers\ReinstallServerService;

class EggSwitcherController extends Controller
{
    private ReinstallServerService $reinstallService;
    private DaemonFileRepository $fileRepository;

    public function __construct(
        ReinstallServerService $reinstallService,
        DaemonFileRepository $fileRepository
    ) {
        $this->reinstallService = $reinstallService;
        $this->fileRepository   = $fileRepository;
    }

    private function hasPermission(Request $request, Server $server, string $perm): bool
    {
        $user = $request->user();
        if (!$user) return false;
        if ($user->root_admin || (int) $server->owner_id === (int) $user->id) return true;
        $sub = $server->subusers()->where('user_id', $user->id)->first();
        return $sub && in_array($perm, $sub->permissions ?? [], true);
    }

    private function allowedNestIds(Server $server, bool $isAdmin): array
    {
        if ($isAdmin) {
            return Nest::query()->pluck('id')->all();
        }
        $currentNest = Nest::find($server->nest_id);
        $ids = [(int) $server->nest_id];
        if ($currentNest && str_contains(strtolower((string) $currentNest->name), 'minecraft')) {
            $mcIds = Nest::query()->whereRaw('LOWER(name) LIKE ?', ['%minecraft%'])->pluck('id')->all();
            $ids = array_values(array_unique(array_merge($ids, $mcIds)));
        }
        return $ids;
    }

    public function index(Request $request, Server $server): JsonResponse
    {
        $cfg = DracoConfig::get();
        if (empty($cfg['enable_egg_switcher'])) {
            return response()->json(['error' => 'Egg Switcher is disabled in Edit Theme.'], 403);
        }

        $isAdmin = (bool) ($request->user()?->root_admin ?? false);
        $nestIds = $this->allowedNestIds($server, $isAdmin);

        $eggs = Egg::query()
            ->with('nest:id,name')
            ->whereIn('nest_id', $nestIds)
            ->orderBy('nest_id')
            ->orderBy('name')
            ->get()
            ->map(function (Egg $egg) use ($server) {
                $images = [];
                if (is_array($egg->docker_images)) {
                    foreach ($egg->docker_images as $label => $img) {
                        $images[] = [
                            'label' => is_string($label) ? $label : (string) $img,
                            'image' => (string) $img,
                        ];
                    }
                }
                return [
                    'id'          => $egg->id,
                    'name'        => (string) $egg->name,
                    'nest'        => (string) ($egg->nest->name ?? 'General'),
                    'description' => mb_substr(trim(strip_tags((string) $egg->description)), 0, 150),
                    'current'     => (int) $egg->id === (int) $server->egg_id,
                    'images'      => $images,
                ];
            })
            ->values();

        return response()->json([
            'current_egg_id' => $server->egg_id,
            'current_image'  => $server->image,
            'eggs'           => $eggs,
        ]);
    }

    public function switch(Request $request, Server $server): JsonResponse
    {
        $cfg = DracoConfig::get();
        if (empty($cfg['enable_egg_switcher'])) {
            return response()->json(['error' => 'Egg Switcher is disabled in Edit Theme.'], 403);
        }
        if (!$this->hasPermission($request, $server, 'settings.reinstall')) {
            return response()->json(['error' => 'Missing settings.reinstall permission to switch server eggs.'], 403);
        }

        $eggId       = (int) $request->input('egg_id', 0);
        $wipe        = (bool) $request->input('wipe_files', false);
        $pickedImage = trim((string) $request->input('docker_image', ''));

        if ($wipe && !$this->hasPermission($request, $server, 'file.delete')) {
            return response()->json(['error' => 'Missing file.delete permission to wipe server files.'], 403);
        }

        $isAdmin = (bool) ($request->user()?->root_admin ?? false);
        $egg = Egg::with('variables')->find($eggId);

        if (!$egg || !in_array((int) $egg->nest_id, $this->allowedNestIds($server, $isAdmin), true)) {
            return response()->json(['error' => 'Selected egg is not available for this server.'], 404);
        }

        try {
            if ($wipe) {
                $repo = $this->fileRepository->setServer($server);
                $entries = $repo->getDirectory('/');
                $names = [];
                foreach ($entries as $e) {
                    if (!empty($e['name'])) $names[] = (string) $e['name'];
                }
                if (!empty($names)) {
                    $repo->deleteFiles('/', $names);
                }
            }

            $validImages = is_array($egg->docker_images) ? array_values($egg->docker_images) : [];
            $dockerImage = ($pickedImage !== '' && in_array($pickedImage, $validImages, true))
                ? $pickedImage
                : ($validImages[0] ?? $server->image);

            $server->forceFill([
                'nest_id' => $egg->nest_id,
                'egg_id'  => $egg->id,
                'startup' => $egg->startup,
                'image'   => $dockerImage,
            ])->save();

            foreach ($egg->variables as $var) {
                ServerVariable::query()->updateOrCreate(
                    ['server_id' => $server->id, 'variable_id' => $var->id],
                    ['variable_value' => (string) ($var->default_value ?? '')]
                );
            }

            $this->reinstallService->handle($server->fresh());

            return response()->json([
                'message' => "Switched to {$egg->name}! Server reinstallation has started.",
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Egg switch failed: ' . $e->getMessage()], 500);
        }
    }
}
// END EggSwitcherController.php
