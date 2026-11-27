<?php

namespace App\Services;

use App\Models\BitelSystem;
use App\Models\MsuiteConnectionCheck;
use App\Models\ReportRequest;
use App\Models\User;

class DashboardSummaryService
{
    public function __construct(private readonly MsuiteSettings $settings) {}

    /** @return array<string, mixed> */
    public function summary(): array
    {
        $latestChecks = MsuiteConnectionCheck::query()->latest()->get([
            'component', 'status', 'http_status', 'duration_ms', 'error_code', 'created_at', 'details',
        ]);
        $latestByComponent = $latestChecks->unique('component')->keyBy('component');
        $recentReports = ReportRequest::query()->latest()->limit(8)->get(['id', 'status', 'error_code', 'created_at']);

        return [
            'mode' => $this->settings->mode(),
            'msuiteEnabled' => $this->settings->enabled(),
            'connections' => [
                'bridge' => $latestByComponent->get('bridge'),
                'msuite' => $latestByComponent->get('msuite'),
                'bitel' => $latestByComponent->get('bitel'),
                'lastSuccessful' => MsuiteConnectionCheck::query()->where('component', 'bitel')->where('status', 'connected')->latest()->value('created_at'),
            ],
            'whatsapp' => ['status' => 'not_configured'],
            'metrics' => [
                'generated' => ReportRequest::query()->where('status', 'completed')->count(),
                'sent' => null,
                'pending' => ReportRequest::query()->whereIn('status', ['pending', 'processing', 'waiting_connectivity'])->count(),
                'failed' => ReportRequest::query()->where('status', 'failed')->count(),
                'users' => User::query()->count(),
            ],
            'recent' => $latestChecks->take(8)->map(fn (MsuiteConnectionCheck $check): array => [
                'type' => 'connection',
                'label' => ucfirst($check->component).' · '.$check->status,
                'error' => $check->error_code,
                'http_status' => $check->http_status,
                'duration_ms' => $check->duration_ms,
                'created_at' => $check->created_at,
            ])->concat($recentReports->map(fn (ReportRequest $report): array => [
                'type' => 'report',
                'label' => 'Solicitud de reporte #'.$report->id.' · '.$report->status,
                'error' => $report->error_code,
                'created_at' => $report->created_at,
            ]))->sortByDesc('created_at')->take(10)->values(),
            'alerts' => $latestChecks->whereNotNull('error_code')->take(5)->map(fn (MsuiteConnectionCheck $check): array => [
                'component' => $check->component,
                'code' => $check->error_code,
                'created_at' => $check->created_at,
            ])->values(),
            'authorizedSystems' => BitelSystem::query()->where('active', true)->count(),
        ];
    }
}
