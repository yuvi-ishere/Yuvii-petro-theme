<?php
declare(strict_types=1);

$panel = rtrim($argv[1] ?? '/var/www/pterodactyl', '/');
$errors = [];

function checkLint(string $path, array &$errors): void {
    if (!is_file($path)) return;
    $out = [];
    $code = 0;
    exec('php -l ' . escapeshellarg($path) . ' 2>&1', $out, $code);
    if ($code !== 0) {
        $errors[] = "Syntax error in {$path}: " . implode(' ', $out);
    }
}

echo "=== Draco Suite Health Verification ===\n";

// 1. Check PHP version compatibility
if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    $errors[] = 'PHP 8.0 or higher is required (found ' . PHP_VERSION . ').';
}

// 2. Lint patched core routes & Draco PHP files
checkLint("{$panel}/routes/admin.php", $errors);
checkLint("{$panel}/routes/api-client.php", $errors);
checkLint("{$panel}/routes/draco-admin.php", $errors);
checkLint("{$panel}/routes/draco-client.php", $errors);

foreach ([
    "{$panel}/app/Http/Controllers/Admin/Draco",
    "{$panel}/app/Http/Controllers/Api/Client/Draco",
    "{$panel}/app/Services/Draco",
] as $dir) {
    if (is_dir($dir)) {
        foreach (glob("{$dir}/*.php") ?: [] as $file) {
            checkLint($file, $errors);
        }
    }
}

// 3. Verify Blade hooks
$adminBlade = @file_get_contents("{$panel}/resources/views/layouts/admin.blade.php") ?: '';
$dashBlade  = @file_get_contents("{$panel}/resources/views/templates/wrapper.blade.php") ?: '';

foreach ([
    ['DRACO_ADMIN_HEAD_START', $adminBlade, 'admin.blade.php (head hook)'],
    ['DRACO_ADMIN_NAV_START', $adminBlade, 'admin.blade.php (Edit Theme nav hook)'],
    ['DRACO_ADMIN_WRAPPER_START', $adminBlade, 'admin.blade.php (wrapper hook)'],
    ['DRACO_DASH_HEAD_START', $dashBlade, 'wrapper.blade.php (head hook)'],
    ['DRACO_DASH_BODY_START', $dashBlade, 'wrapper.blade.php (body hook)'],
] as $check) {
    if (!str_contains($check[1], $check[0])) {
        $errors[] = "Missing {$check[2]}";
    }
}

// 4. Verify local uploads directory
$uploadDir = "{$panel}/public/draco-uploads";
if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
    $errors[] = "Upload directory missing or not writable: {$uploadDir}";
}

// 5. Verify Laravel boots cleanly
$bootOut = [];
$bootCode = 0;
exec('cd ' . escapeshellarg($panel) . ' && php artisan route:list --path=admin 2>&1', $bootOut, $bootCode);
if ($bootCode !== 0) {
    $errors[] = "Laravel route check failed:\n" . implode("\n", array_slice($bootOut, 0, 12));
}

if (!empty($errors)) {
    fwrite(STDERR, "\n[FAILED] Verification found issues:\n - " . implode("\n - ", $errors) . "\n");
    exit(1);
}

echo "[PASSED] PHP " . PHP_VERSION . ", hooks, upload storage, and Laravel routing are all healthy.\n";
// END verify.php
