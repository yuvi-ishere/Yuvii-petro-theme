@php
    $d = class_exists(\Pterodactyl\Services\Draco\DracoConfig::class)
        ? \Pterodactyl\Services\Draco\DracoConfig::get()
        : [];
    $sync = !empty($d['sync_admin']);
    $rgb = function ($hex) {
        return class_exists(\Pterodactyl\Services\Draco\DracoConfig::class)
            ? \Pterodactyl\Services\Draco\DracoConfig::hexToRgb((string) $hex)
            : '16, 33, 31';
    };
    $op    = round(max(20, min(100, (int) ($d['card_opacity'] ?? 80))) / 100, 2);
    $dim   = round(max(0, min(90, (int) ($d['bg_dim'] ?? 50))) / 100, 2);
    $blur  = max(0, min(24, (int) ($d['bg_blur'] ?? 14)));
    $rad   = max(6, min(24, (int) ($d['border_radius'] ?? 14)));
    $bgUrl = trim((string) ($d['panel_bg'] ?? ''));
    $font  = $d['font_family'] ?? 'Plus Jakarta Sans';
@endphp

@if($sync)
<style id="draco-admin-sync">
:root {
    --da-font: '{{ $font }}', system-ui, -apple-system, sans-serif;
    --da-bg: {{ $d['bg_color'] ?? '#060d0c' }};
    --da-acc: {{ $d['accent_primary'] ?? '#10b981' }};
    --da-acc2: {{ $d['accent_secondary'] ?? '#06b6d4' }};
    --da-acc-rgb: {{ $rgb($d['accent_primary'] ?? '#10b981') }};
    --da-side-rgb: {{ $rgb($d['sidebar_color'] ?? '#0a1514') }};
    --da-card-rgb: {{ $rgb($d['card_color'] ?? '#10211f') }};
    --da-blur: {{ $blur }}px;
    --da-op: {{ $op }};
    --da-rad: {{ $rad }}px;
    --da-text: {{ $d['text_color'] ?? '#f3f4f6' }};
    --da-muted: {{ $d['muted_color'] ?? '#94a3b8' }};
}

html, body, .wrapper, .content-wrapper, .right-side {
    background-color: var(--da-bg) !important;
    background-image: {!! $bgUrl !== ''
        ? "linear-gradient(rgba(5,7,14,{$dim}), rgba(5,7,14,{$dim})), url('" . e($bgUrl) . "')"
        : "radial-gradient(circle at 12% 14%, rgba(var(--da-acc-rgb), 0.18), transparent 42%), radial-gradient(circle at 88% 84%, rgba(6, 182, 212, 0.12), transparent 44%)"
    !!} !important;
    background-size: cover !important;
    background-attachment: fixed !important;
    color: var(--da-text) !important;
    font-family: var(--da-font) !important;
}

.main-header .navbar, .main-header .logo {
    background: rgba(var(--da-side-rgb), 0.92) !important;
    backdrop-filter: blur(var(--da-blur)) !important;
    border-bottom: 1px solid rgba(255,255,255,0.08) !important;
    color: #fff !important;
}
.main-sidebar, .left-side {
    background: rgba(var(--da-side-rgb), 0.96) !important;
    border-right: 1px solid rgba(255,255,255,0.08) !important;
}
.sidebar-menu > li.header {
    background: transparent !important;
    color: var(--da-muted) !important;
    font-size: 11px !important;
    letter-spacing: 0.08em !important;
}
.sidebar-menu > li > a {
    color: var(--da-muted) !important;
    margin: 3px 10px !important;
    border-radius: calc(var(--da-rad) - 4px) !important;
    border-left: none !important;
    transition: background .16s ease, color .16s ease !important;
}
.sidebar-menu > li > a:hover {
    background: rgba(255,255,255,0.06) !important;
    color: #fff !important;
}
.sidebar-menu > li.active > a {
    background: linear-gradient(90deg, rgba(var(--da-acc-rgb), 0.28), transparent) !important;
    color: #fff !important;
    border: 1px solid rgba(var(--da-acc-rgb), 0.45) !important;
}
.box, .nav-tabs-custom, .info-box, .small-box {
    background: rgba(var(--da-card-rgb), var(--da-op)) !important;
    backdrop-filter: blur(var(--da-blur)) !important;
    border: 1px solid rgba(255,255,255,0.08) !important;
    border-top: 2px solid var(--da-acc) !important;
    border-radius: var(--da-rad) !important;
    color: var(--da-text) !important;
}
.box-header, .box-footer {
    background: rgba(5, 7, 14, 0.35) !important;
    border-color: rgba(255,255,255,0.08) !important;
    color: #fff !important;
}
.table, .table td, .table th {
    border-color: rgba(255,255,255,0.07) !important;
    color: var(--da-text) !important;
}
.table-hover > tbody > tr:hover {
    background: rgba(var(--da-acc-rgb), 0.08) !important;
}
.form-control, .select2-container--default .select2-selection--single,
.select2-container--default .select2-selection--multiple, .select2-dropdown {
    background: rgba(7, 10, 18, 0.9) !important;
    border: 1px solid rgba(255,255,255,0.12) !important;
    color: var(--da-text) !important;
    border-radius: 9px !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    color: var(--da-text) !important;
}
.btn-primary, .btn-info {
    background: linear-gradient(135deg, var(--da-acc), var(--da-acc2)) !important;
    border: none !important;
    color: #fff !important;
    border-radius: 9px !important;
    font-weight: 600 !important;
}
.modal-content, .sweet-alert {
    background: rgb(var(--da-card-rgb)) !important;
    color: var(--da-text) !important;
    border: 1px solid rgba(255,255,255,0.12) !important;
    border-radius: var(--da-rad) !important;
}
.main-footer {
    background: rgba(var(--da-side-rgb), 0.9) !important;
    border-top: 1px solid rgba(255,255,255,0.08) !important;
    color: var(--da-muted) !important;
}
</style>
@endif
<!-- END admin/wrapper.blade.php -->
