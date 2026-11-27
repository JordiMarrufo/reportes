<?php

namespace App\Http\Controllers;

use App\Services\DashboardSummaryService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(DashboardSummaryService $summary): Response
    {
        return Inertia::render('Dashboard', $summary->summary());
    }
}
