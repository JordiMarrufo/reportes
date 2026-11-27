<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DashboardSummaryService;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_authenticated_user_sees_dashboard_with_demo_status(): void
    {
        $this->app->instance(DashboardSummaryService::class, new FakeDashboardSummaryService);

        $this->actingAs(new User(['name' => 'Test User', 'email' => 'test@example.test']))
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('metrics.users', 0)
                ->where('whatsapp.status', 'not_configured'));
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_msuite_settings_are_not_public(): void
    {
        $this->get('/admin/settings/msuite')->assertRedirect('/login');
    }

    public function test_login_screen_is_available_to_guests(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }
}

class FakeDashboardSummaryService extends DashboardSummaryService
{
    public function __construct() {}

    public function summary(): array
    {
        return [
            'connections' => ['bridge' => null, 'msuite' => null, 'bitel' => null, 'lastSuccessful' => null],
            'mode' => 'mock',
            'msuiteEnabled' => false,
            'whatsapp' => ['status' => 'not_configured'],
            'metrics' => ['generated' => 0, 'sent' => null, 'pending' => 0, 'failed' => 0, 'users' => 0],
            'recent' => [],
            'alerts' => [],
            'authorizedSystems' => 0,
        ];
    }
}
