<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Dashboard', [
        'mode' => config('services.bitel.mode'),
        'msuiteEnabled' => (bool) config('services.msuite.enabled'),
        'bridgeConfigured' => filled(config('services.msuite.bridge_url')) && filled(config('services.msuite.bridge_token')),
    ]);
});
