<?php

namespace Tests\Unit;

use App\Services\MockBitelConnection;
use App\Services\MsuiteConnectionService;
use App\Services\MsuiteSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class BitelConnectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(MsuiteSettings::class, new FakeMsuiteSettings);
    }

    public function test_mock_output_is_simulated_and_does_not_invent_bitel_data(): void
    {
        $result = (new MockBitelConnection)->request(['request_id' => (string) Str::uuid()]);

        $this->assertTrue($result['simulated']);
        $this->assertSame('DEMO_NO_BITEL_DATA', $result['error']);
    }

    public function test_valid_request_is_sent_through_configured_local_bridge(): void
    {
        config(['services.msuite.enabled' => true, 'services.msuite.bridge_url' => 'http://127.0.0.1:18080', 'services.msuite.bridge_token' => 'test-token']);
        Http::fake(['127.0.0.1:18080/api/v1/request' => Http::response(['success' => true], 200)]);

        $result = app(MsuiteConnectionService::class)->request([
            'request_id' => (string) Str::uuid(),
            'destination_id' => 'bitel-portal',
            'method' => 'GET',
            'path' => '/',
        ]);

        $this->assertTrue($result['success']);
        Http::assertSent(fn ($request): bool => $request->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_arbitrary_destinations_and_absolute_paths_are_rejected(): void
    {
        config(['services.msuite.enabled' => true, 'services.msuite.bridge_url' => 'http://127.0.0.1:18080', 'services.msuite.bridge_token' => 'test-token']);

        $this->expectException(ValidationException::class);
        app(MsuiteConnectionService::class)->request([
            'request_id' => (string) Str::uuid(), 'destination_id' => 'https://example.com', 'method' => 'GET', 'path' => '//example.com',
        ]);
    }

    public function test_non_loopback_bridge_url_is_refused(): void
    {
        config(['services.msuite.enabled' => true, 'services.msuite.bridge_url' => 'https://example.com', 'services.msuite.bridge_token' => 'test-token']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Bridge URL must use a loopback host');
        app(MsuiteConnectionService::class)->health();
    }

    public function test_health_retries_are_bounded_and_report_timeout(): void
    {
        config(['services.msuite.enabled' => true, 'services.msuite.bridge_url' => 'http://127.0.0.1:18080', 'services.msuite.bridge_token' => 'test-token', 'services.msuite.max_retries' => 2]);
        Http::fake(fn () => throw new ConnectionException('Operation timed out'));

        $result = app(MsuiteConnectionService::class)->health();

        $this->assertSame('CONNECTION_TIMEOUT', $result['error']);
        $this->assertSame(3, $result['attempts']);
    }

    public function test_bridge_success_does_not_turn_a_bitel_timeout_into_a_success(): void
    {
        config(['services.msuite.enabled' => true, 'services.msuite.bridge_url' => 'http://127.0.0.1:18080', 'services.msuite.bridge_token' => 'test-token']);
        Http::fake(['127.0.0.1:18080/api/v1/request' => Http::response([
            'success' => false,
            'status_code' => 504,
            'error' => 'BITEL_UNREACHABLE',
        ], 200)]);

        $result = app(MsuiteConnectionService::class)->request([
            'request_id' => (string) Str::uuid(),
            'destination_id' => 'bitel-portal',
            'method' => 'GET',
            'path' => '/',
        ]);

        $this->assertTrue($result['available']);
        $this->assertFalse($result['success']);
        $this->assertSame('BITEL_UNREACHABLE', $result['error']);
        $this->assertSame('error', $result['status']);
    }
}

class FakeMsuiteSettings extends MsuiteSettings
{
    public function get(string $key, mixed $default = null): mixed
    {
        return config('services.msuite.'.$key, $default);
    }

    public function enabled(): bool
    {
        return (bool) config('services.msuite.enabled');
    }
}
