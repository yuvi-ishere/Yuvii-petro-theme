<?php
declare(strict_types=1);

$panel = rtrim($argv[1] ?? '/var/www/pterodactyl', '/');
$backup = $panel . '/.draco-backup';

function fail(string $msg): void {
    fwrite(STDERR, "[PATCH ERROR] {$msg}\n");
    exit(1);
}

function stripBlock(string $content, string $start, string $end): string {
    $pattern = '/' . preg_quote($start, '/') . '[\s\S]*?' . preg_quote($end, '/') . '\r?\n?/m';
    return (string) preg_replace($pattern, '', $content);
}

function lintPhp(string $file, string $backupFile): void {
    $out = [];
    $code = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    if ($code !== 0) {
        if (is_file($backupFile)) {
            copy($backupFile, $file);
        }
        fail("PHP syntax error in {$file}; restored backup.\n" . implode("\n", $out));
    }
}

// 1. Patch routes/admin.php
$adminRoutes = "{$panel}/routes/admin.php";
$content = file_get_contents($adminRoutes);
if ($content === false) fail("Cannot read {$adminRoutes}");

$start = '// DRACO_ADMIN_ROUTES_START';
$end   = '// DRACO_ADMIN_ROUTES_END';
$content = rtrim(stripBlock($content, $start, $end)) . "\n\n";
$content .= <<<PHP
{$start}
if (file_exists(base_path('routes/draco-admin.php'))) {
    require base_path('routes/draco-admin.php');
}
{$end}

PHP;
file_put_contents($adminRoutes, $content);
lintPhp($adminRoutes, "{$backup}/routes/admin.php");

// 2. Patch routes/api-client.php
$clientRoutes = "{$panel}/routes/api-client.php";
$content = file_get_contents($clientRoutes);
if ($content === false) fail("Cannot read {$clientRoutes}");

$start = '// DRACO_CLIENT_ROUTES_START';
$end   = '// DRACO_CLIENT_ROUTES_END';
$content = rtrim(stripBlock($content, $start, $end)) . "\n\n";
$content .= <<<PHP
{$start}
if (file_exists(base_path('routes/draco-client.php'))) {
    require base_path('routes/draco-client.php');
}
{$end}

PHP;
file_put_contents($clientRoutes, $content);
lintPhp($clientRoutes, "{$backup}/routes/api-client.php");

// 3. Patch resources/views/layouts/admin.blade.php
$adminLayout = "{$panel}/resources/views/layouts/admin.blade.php";
$content = file_get_contents($adminLayout);
if ($content === false) fail("Cannot read {$adminLayout}");

// 3a. Admin Head hook (favicon + fonts)
$aHeadStart = '{{-- DRACO_ADMIN_HEAD_START --}}';
$aHeadEnd   = '{{-- DRACO_ADMIN_HEAD_END --}}';
$content = stripBlock($content, $aHeadStart, $aHeadEnd);
$aHeadBlock = <<<BLADE
{$aHeadStart}
@includeIf('admin.draco.head')
{$aHeadEnd}
</head>
BLADE;
if (stripos($content, '</head>') !== false) {
    $content = (string) preg_replace('/<\/head>/i', $aHeadBlock, $content, 1);
}

// 3b. Native "Edit Theme" under Basic Administration -> Application API
$navStart = '{{-- DRACO_ADMIN_NAV_START --}}';
$navEnd   = '{{-- DRACO_ADMIN_NAV_END --}}';
$content = stripBlock($content, $navStart, $navEnd);

$navBlock = <<<BLADE
{$navStart}
                        @if(Route::has('admin.draco.index'))
                            <li class="{{ str_starts_with(Route::currentRouteName() ?? '', 'admin.draco') ? 'active' : '' }}">
                                <a href="{{ route('admin.draco.index') }}">
                                    <i class="fa fa-paint-brush"></i> <span>Edit Theme</span>
                                </a>
                            </li>
                        @endif
                        {$navEnd}
BLADE;

$apiPattern = '/(<li[^>]*>\s*<a[^>]*route\([\'"]admin\.api\.index[\'"]\)[\s\S]*?<\/li>)/i';
if (preg_match($apiPattern, $content)) {
    $content = (string) preg_replace($apiPattern, "$1\n                        " . $navBlock, $content, 1);
} else {
    $fallbackPattern = '/(<li[^>]*>[\s\S]*?Application API[\s\S]*?<\/li>)/i';
    if (preg_match($fallbackPattern, $content)) {
        $content = (string) preg_replace($fallbackPattern, "$1\n                        " . $navBlock, $content, 1);
    } else {
        echo "[WARN] Could not locate Application API item in admin.blade.php; skipped nav hook.\n";
    }
}

// 3c. Admin Body Wrapper hook
$wrapStart = '{{-- DRACO_ADMIN_WRAPPER_START --}}';
$wrapEnd   = '{{-- DRACO_ADMIN_WRAPPER_END --}}';
$content = stripBlock($content, $wrapStart, $wrapEnd);

$wrapBlock = <<<BLADE
{$wrapStart}
@includeIf('admin.draco.wrapper')
{$wrapEnd}
</body>
BLADE;
if (stripos($content, '</body>') !== false) {
    $content = (string) preg_replace('/<\/body>/i', $wrapBlock, $content, 1);
}
file_put_contents($adminLayout, $content);

// 4. Patch resources/views/templates/wrapper.blade.php (Dashboard + Auth Screens)
$dashWrapper = "{$panel}/resources/views/templates/wrapper.blade.php";
$content = file_get_contents($dashWrapper);
if ($content === false) fail("Cannot read {$dashWrapper}");

$headStart = '{{-- DRACO_DASH_HEAD_START --}}';
$headEnd   = '{{-- DRACO_DASH_HEAD_END --}}';
$content = stripBlock($content, $headStart, $headEnd);

$headBlock = <<<BLADE
{$headStart}
@includeIf('templates.draco.head')
{$headEnd}
</head>
BLADE;
if (stripos($content, '</head>') !== false) {
    $content = (string) preg_replace('/<\/head>/i', $headBlock, $content, 1);
}

$bodyStart = '{{-- DRACO_DASH_BODY_START --}}';
$bodyEnd   = '{{-- DRACO_DASH_BODY_END --}}';
$content = stripBlock($content, $bodyStart, $bodyEnd);

$bodyBlock = <<<BLADE
{$bodyStart}
@includeIf('templates.draco.wrapper')
{$bodyEnd}
</body>
BLADE;
if (stripos($content, '</body>') !== false) {
    $content = (string) preg_replace('/<\/body>/i', $bodyBlock, $content, 1);
}
file_put_contents($dashWrapper, $content);

echo "[PATCH OK] All 4 Pterodactyl core hook targets patched cleanly.\n";
// END patch.php
