<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Helpers\ResponseHelper;

class DashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    public function getDashboard()
    {
        $data = $this->dashboardService->getDashboardData();

        return ResponseHelper::success(
            $data,
            'Dashboard data fetched successfully'
        );
    }
}