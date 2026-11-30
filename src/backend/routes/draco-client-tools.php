<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Api\Client\Draco\PropertiesController;

// Phase 5: Visual server.properties Editor
Route::get('/properties', [PropertiesController::class, 'index']);
Route::post('/properties', [PropertiesController::class, 'update']);
// END draco-client-tools.php
