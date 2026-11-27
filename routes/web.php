<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function (): void {
    Route::get('/', function () {
        return Inertia::render('Dashboard', [
            'mode' => config('services.bitel.mode'),
            'msuiteEnabled' => (bool) config('services.msuite.enabled'),
            'bridgeConfigured' => filled(config('services.msuite.bridge_url')) && filled(config('services.msuite.bridge_token')),
        ]);
    })->name('dashboard');
});
