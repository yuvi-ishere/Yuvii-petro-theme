<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin\Draco\ThemeController;

Route::group(['prefix' => 'draco'], function () {
    Route::get('/', [ThemeController::class, 'index'])->name('admin.draco.index');
    Route::match(['post', 'patch'], '/', [ThemeController::class, 'update'])->name('admin.draco.update');
    Route::post('/upload', [ThemeController::class, 'uploadMedia'])->name('admin.draco.upload');
    Route::post('/media/clear', [ThemeController::class, 'clearMedia'])->name('admin.draco.media.clear');
});
// END draco-admin.php
