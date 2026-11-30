@php
    $dracoHead = class_exists(\Pterodactyl\Services\Draco\DracoConfig::class)
        ? \Pterodactyl\Services\Draco\DracoConfig::get()
        : [];
    $fontUrl = class_exists(\Pterodactyl\Services\Draco\DracoConfig::class)
        ? \Pterodactyl\Services\Draco\DracoConfig::googleFontUrl($dracoHead['font_family'] ?? 'Plus Jakarta Sans')
        : 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap';
    $fav = trim((string) ($dracoHead['favicon_url'] ?? ''));
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="{{ $fontUrl }}" rel="stylesheet">
@if($fav !== '')
<link rel="icon" href="{{ $fav }}" sizes="any">
<link rel="shortcut icon" href="{{ $fav }}">
@endif
<!-- END admin/head.blade.php -->
