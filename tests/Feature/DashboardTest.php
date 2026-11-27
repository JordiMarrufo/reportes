<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_dashboard_reports_demo_mode_without_asserting_external_connectivity(): void
    {
        config(['services.bitel.mode' => 'mock', 'services.msuite.enabled' => false]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('mode', 'mock')
                ->where('msuiteEnabled', false));
    }
}
