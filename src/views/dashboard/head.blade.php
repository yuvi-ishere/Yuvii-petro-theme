@php
    $d = class_exists(\Pterodactyl\Services\Draco\DracoConfig::class)
        ? \Pterodactyl\Services\Draco\DracoConfig::get()
        : [];
    $rgb = function ($hex) {
        return class_exists(\Pterodactyl\Services\Draco\DracoConfig::class)
            ? \Pterodactyl\Services\Draco\DracoConfig::hexToRgb((string) $hex) : '16, 33, 31'; };$font    = $d['font_family'] ?? 'Plus Jakarta Sans';$fontUrl = class_exists(\Pterodactyl\Services\Draco\DracoConfig::class)
        ? \Pterodactyl\Services\Draco\DracoConfig::googleFontUrl($font)
        : 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap';
    $fav     = trim((string) ($d['favicon_url'] ?? ''));$panelBg = trim((string) ($d['panel_bg'] ?? ''));$loginBg = trim((string) ($d['login_bg'] ?? '')) ?:$panelBg;
    $op      = round(max(20, min(100, (int) ($d['card_opacity'] ?? 80))) / 100, 2);
    $dim     = round(max(0, min(90, (int) ($d['bg_dim'] ?? 50))) / 100, 2);
    $blur    = max(0, min(24, (int) ($d['bg_blur'] ?? 14)));
    $rad     = max(6, min(24, (int) ($d['border_radius'] ?? 14)));
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="{{ $fontUrl }}" rel="stylesheet">

@if($fav !== '')
<link rel="icon" href="{{ $fav }}" sizes="any">
<link rel="shortcut icon" href="{{ $fav }}">
@endif

@if(file_exists(public_path('draco/draco.css')))
<link rel="stylesheet" href="/draco/draco.css?v={{ filemtime(public_path('draco/draco.css')) }}">
@endif

<style id="draco-vars">
:root {
    --draco-font: '{{ $font }}', system-ui, -apple-system, sans-serif;
    --draco-bg: {{ $d['bg_color'] ?? '#060d0c' }};
    --draco-accent: {{ $d['accent_primary'] ?? '#10b981' }};
    --draco-accent-2: {{ $d['accent_secondary'] ?? '#06b6d4' }};
    --draco-accent-rgb: {{ $rgb($d['accent_primary'] ?? '#10b981') }};
    --draco-accent2-rgb: {{ $rgb($d['accent_secondary'] ?? '#06b6d4') }};
    --draco-sidebar-rgb: {{ $rgb($d['sidebar_color'] ?? '#0a1514') }};
    --draco-card-rgb: {{ $rgb($d['card_color'] ?? '#10211f') }};
    --draco-console-rgb: {{ $rgb($d['console_color'] ?? '#040a09') }};
    --draco-text: {{ $d['text_color'] ?? '#f3f4f6' }};
    --draco-muted: {{ $d['muted_color'] ?? '#94a3b8' }};
    --draco-blur: {{ $blur }}px;
    --draco-dim: {{ $dim }};
    --draco-opacity: {{ $op }};
    --draco-radius: {{ $rad }}px;
    --draco-bg-url: {!! $panelBg !== '' ? "url('" . e($panelBg) . "')" : 'none' !!};
    --draco-login-bg-url: {!! $loginBg !== '' ? "url('" . e($loginBg) . "')" : 'none' !!};
}
{!! $d['custom_css'] ?? '' !!}
</style>
<!-- END dashboard/head.blade.php -->
