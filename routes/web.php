<?php

use App\Http\Controllers\Admin\MsuiteSettingsController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::middleware('role:superadmin,admin')->prefix('admin/settings/msuite')->name('admin.settings.msuite.')->group(function (): void {
        Route::get('/', [MsuiteSettingsController::class, 'index'])->name('index');
        Route::put('/', [MsuiteSettingsController::class, 'update'])->name('update');
        Route::post('/check/{component}', [MsuiteSettingsController::class, 'check'])->name('check');
    });
});
