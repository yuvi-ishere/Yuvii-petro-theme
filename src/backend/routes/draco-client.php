<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Api\Client\Draco\AddonController;
use Pterodactyl\Http\Controllers\Api\Client\Draco\ModpackController;
use Pterodactyl\Http\Middleware\Api\Client\Server\AuthenticateServerAccess;

Route::group([
    'prefix'     => '/servers/{server}/draco',
    'middleware' => [AuthenticateServerAccess::class],
], function () {
    // Phase 4: Plugins & Mods Downloader
    Route::get('/addons/search', [AddonController::class, 'search']);
    Route::get('/addons/versions', [AddonController::class, 'versions']);
    Route::get('/addons/installed', [AddonController::class, 'installed']);
    Route::post('/addons/install', [AddonController::class, 'install']);
    Route::delete('/addons/installed', [AddonController::class, 'delete']);

    // Phase 4: Modpacks Installer (.mrpack)
    Route::get('/modpacks/search', [ModpackController::class, 'search']);
    Route::get('/modpacks/versions', [ModpackController::class, 'versions']);
    Route::post('/modpacks/prepare', [ModpackController::class, 'prepare']);
    Route::post('/modpacks/install-batch', [ModpackController::class, 'installBatch']);

    // Auto-load Phase 5 (Properties & Statistics) and Phase 6 (Versions & Egg Switcher)
    if (file_exists(base_path('routes/draco-client-tools.php'))) {
        require base_path('routes/draco-client-tools.php');
    }
    if (file_exists(base_path('routes/draco-client-switchers.php'))) {
        require base_path('routes/draco-client-switchers.php');
    }
});
// END draco-client.php
