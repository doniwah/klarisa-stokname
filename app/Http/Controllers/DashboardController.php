<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    public function stats(Request $request): JsonResponse
    {
        $warehouseId = $request->query('warehouse_id');

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => $this->dashboardService->getStats($warehouseId),
                'chart' => $this->dashboardService->getStatusDistribution($warehouseId),
                'activities' => $this->dashboardService->getRecentActivities($warehouseId),
                'notifications' => $this->dashboardService->getNotifications($warehouseId),
            ],
        ]);
    }
}
