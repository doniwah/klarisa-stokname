<?php

namespace App\Http\Controllers;

use App\Services\ClientService;
use App\Services\DashboardService;
use App\Services\InventoryService;
use App\Services\InvoiceService;
use App\Services\StocktakeService;
use App\Services\WarehouseService;
use Illuminate\Contracts\View\View;

class WebController extends Controller
{
    public function __construct(
        protected WarehouseService $warehouseService,
        protected InventoryService $inventoryService,
        protected ClientService $clientService,
        protected InvoiceService $invoiceService,
        protected StocktakeService $stocktakeService,
        protected DashboardService $dashboardService
    ) {}

    public function index(): View
    {
        $activeWarehouse = $this->warehouseService->getActive();
        $warehouses = $this->warehouseService->getAll();

        $warehouseId = $activeWarehouse->id;

        // Fetch data from database through Service Layer
        $items = $this->inventoryService->getAll(['warehouse_id' => $warehouseId]);
        $clients = $this->clientService->getAll();
        $invoices = $this->invoiceService->getAll();
        $stats = $this->dashboardService->getStats($warehouseId);
        $statusChart = $this->dashboardService->getStatusDistribution($warehouseId);
        $activities = $this->dashboardService->getRecentActivities($warehouseId, 6);
        $categories = $this->inventoryService->getCategoriesWithCount($warehouseId);
        $stocktakeHistory = $this->stocktakeService->getRecentHistory($warehouseId, 5);
        $stocktakeSummary = $this->stocktakeService->getProgressSummary($warehouseId);

        return view('stockroom', [
            'activeWarehouse' => $activeWarehouse,
            'warehouses' => $warehouses,
            'items' => $items,
            'clients' => $clients,
            'invoices' => $invoices,
            'stats' => $stats,
            'statusChart' => $statusChart,
            'activities' => $activities,
            'categories' => $categories,
            'stocktakeHistory' => $stocktakeHistory,
            'stocktakeSummary' => $stocktakeSummary,
        ]);
    }
}
