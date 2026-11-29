<?php

namespace App\Mcp\Tools;

use App\Services\DashboardService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Mendapatkan ringkasan statistik inventory, total barang, status ketersediaan, dan grafik stok gudang Stockroom.')]
class GetInventorySummaryTool extends Tool
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'warehouse_id' => $schema->integer()->nullable()->description('ID gudang spesifik (opsional). Jika kosong, menggunakan gudang aktif.'),
        ];
    }

    public function handle(Request $request): Response
    {
        $warehouseId = $request->get('warehouse_id');

        $stats = $this->dashboardService->getStats($warehouseId ? (int) $warehouseId : null);
        $chart = $this->dashboardService->getStatusDistribution($warehouseId ? (int) $warehouseId : null);
        $notifications = $this->dashboardService->getNotifications($warehouseId ? (int) $warehouseId : null);

        $payload = [
            'summary' => $stats,
            'status_chart' => $chart,
            'active_alerts' => $notifications,
        ];

        return Response::text(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
