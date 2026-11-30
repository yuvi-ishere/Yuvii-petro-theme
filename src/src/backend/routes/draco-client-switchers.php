<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Api\Client\Draco\VersionSwitcherController;
use Pterodactyl\Http\Controllers\Api\Client\Draco\EggSwitcherController;

// Phase 6: Minecraft Version Switcher
Route::get('/versions', [VersionSwitcherController::class, 'versions']);
Route::get('/versions/builds', [VersionSwitcherController::class, 'builds']);
Route::post('/versions/install', [VersionSwitcherController::class, 'install']);

// Phase 6: Egg / Software Switcher
Route::get('/eggs', [EggSwitcherController::class, 'index']);
Route::post('/eggs/switch', [EggSwitcherController::class, 'switch']);
// END draco-client-switchers.php
