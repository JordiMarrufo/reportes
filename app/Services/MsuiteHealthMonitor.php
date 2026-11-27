<?php

namespace App\Services;

use App\Models\BitelSystem;
use App\Models\MsuiteConnectionCheck;
use Illuminate\Support\Carbon;

class MsuiteHealthMonitor
{
    public function __construct(
        private readonly MsuiteSettings $settings,
        private readonly BitelConnectionManager $connections,
        private readonly MsuiteConnectionCheckRecorder $recorder,
    ) {}

    public function runIfDue(): void
    {
        if (! $this->settings->enabled() || $this->settings->mode() !== 'real') {
            return;
        }

        $interval = max(5, min(1440, (int) $this->settings->get('monitor_interval', 5)));
        $lastCheck = MsuiteConnectionCheck::query()->where('component', 'bridge')->latest()->value('created_at');

        if ($lastCheck && Carbon::parse($lastCheck)->diffInMinutes(now()) < $interval) {
            return;
        }

        $connection = $this->connections->connection();
        $this->recorder->record('bridge', $connection->health());
        $this->recorder->record('msuite', $connection->status());

        $system = BitelSystem::query()->where('code', 'bitel-portal')->where('active', true)->first();
        if ($system) {
            $this->recorder->record('bitel', $connection->testConnection($system->code));
        }
    }
}
