<?php

use App\Services\MsuiteHealthMonitor;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(MsuiteHealthMonitor::class)->runIfDue())
    ->everyMinute()
    ->name('msuite-health-monitor')
    ->withoutOverlapping();
