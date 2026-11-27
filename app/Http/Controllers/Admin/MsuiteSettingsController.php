<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateMsuiteSettingsRequest;
use App\Models\BitelSystem;
use App\Models\MsuiteConnectionCheck;
use App\Services\MsuiteConnectionCheckRecorder;
use App\Services\MsuiteConnectionService;
use App\Services\MsuiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MsuiteSettingsController extends Controller
{
    public function index(MsuiteSettings $settings): Response
    {
        return Inertia::render('Admin/MsuiteSettings', [
            'settings' => $settings->adminValues(),
            'systems' => BitelSystem::query()->where('active', true)->orderBy('name')->get(['code', 'name']),
            'checks' => MsuiteConnectionCheck::query()->latest()->limit(20)->get([
                'id', 'component', 'status', 'http_status', 'bridge_http_status', 'duration_ms', 'attempts', 'error_code', 'error_description', 'recommendation', 'created_at',
            ]),
            'lastSuccessful' => MsuiteConnectionCheck::query()->where('component', 'bitel')->where('status', 'connected')->latest()->value('created_at'),
        ]);
    }

    public function update(UpdateMsuiteSettingsRequest $request, MsuiteSettings $settings): RedirectResponse
    {
        $data = $request->validated();
        $token = trim((string) ($data['bridge_token'] ?? ''));
        $bridgeUrl = rtrim($data['bridge_host'], '/').':'.$data['bridge_port'];

        $values = [
            'connection_name' => $data['connection_name'],
            'container_name' => $data['container_name'],
            'container_ip' => $data['container_ip'] ?? '',
            'bridge_url' => $bridgeUrl,
            'bitel_base_url' => $data['bitel_base_url'],
            'connect_timeout' => $data['connect_timeout'],
            'request_timeout' => $data['request_timeout'],
            'max_retries' => $data['max_retries'],
            'monitor_interval' => $data['monitor_interval'],
            'enabled' => (int) $data['enabled'],
            'mode' => $data['mode'],
            'verify_ssl' => (int) $data['verify_ssl'],
        ];

        if ($token !== '') {
            $values['bridge_token'] = $token;
        }

        $settings->save($values);

        return back()->with('notice', 'Configuración de conexión guardada.');
    }

    public function check(
        Request $request,
        string $component,
        MsuiteConnectionService $connection,
        MsuiteConnectionCheckRecorder $recorder,
    ): RedirectResponse {
        abort_unless(in_array($component, ['bridge', 'msuite', 'bitel'], true), 404);

        if ($component === 'bitel') {
            $data = $request->validate(['destination_id' => ['required', 'string', 'exists:bitel_systems,code']]);
            $system = BitelSystem::query()->where('code', $data['destination_id'])->where('active', true)->firstOrFail();
            $result = $connection->testConnection($system->code);
        } else {
            $result = $component === 'bridge' ? $connection->health() : $connection->status();
        }

        $record = $recorder->record($component, $result);

        return back()->with('notice', 'Comprobación registrada.')->with('latestCheckId', $record->id);
    }
}
