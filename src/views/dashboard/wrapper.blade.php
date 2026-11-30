@php
    $d = class_exists(\Pterodactyl\Services\Draco\DracoConfig::class)
        ? \Pterodactyl\Services\Draco\DracoConfig::get()
        : [];
    $authUser = auth()->user();$userMeta = [
        'username' => $authUser ? (string) ($authUser->username ?? $authUser->name_first ?? 'User') : '',
        'admin'    => $authUser ? (bool) ($authUser->root_admin ?? false) : false,
    ];
    $publicCfg =$d;
    unset($publicCfg['custom_css']);
@endphp

<div class="draco-bg-layer" aria-hidden="true"></div>
<div class="draco-glow-layer" aria-hidden="true"></div>
<div class="draco-dim-layer" aria-hidden="true"></div>

<script>
window.DRACO_CONFIG = @json($publicCfg);
window.DRACO_USER = @json($userMeta);
</script>

@if(file_exists(public_path('draco/draco.js')))
<script defer src="/draco/draco.js?v={{ filemtime(public_path('draco/draco.js')) }}"></script>
@endif

@if(file_exists(public_path('draco/draco-addons.js')))
<script defer src="/draco/draco-addons.js?v={{ filemtime(public_path('draco/draco-addons.js')) }}"></script>
@endif

@if(file_exists(public_path('draco/draco-tools.js')))
<script defer src="/draco/draco-tools.js?v={{ filemtime(public_path('draco/draco-tools.js')) }}"></script>
@endif

@if(file_exists(public_path('draco/draco-switchers.js')))
<script defer src="/draco/draco-switchers.js?v={{ filemtime(public_path('draco/draco-switchers.js')) }}"></script>
@endif
<!-- END dashboard/wrapper.blade.php -->
