<?php

namespace App\Http\Controllers;

use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService
    ) {}

    public function index(Request $request): View
    {
        $customerId = $request->filled('customer_id')
            ? (int) $request->input('customer_id')
            : null;

        $data = $this->dashboardService->buildDashboardData($request->user(), $customerId);

        return view('dashboard.index', $data);
    }
}
