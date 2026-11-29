<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Item;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * Compute key dashboard metrics.
     */
    public function getStats(?int $warehouseId = null): array
    {
        $itemQuery = Item::query();
        if ($warehouseId) {
            $itemQuery->where('warehouse_id', $warehouseId);
        }

        $items = $itemQuery->get();

        $totalUnits = (int) $items->sum('stock');
        $inWarehouseUnits = (int) $items->filter(fn($i) => in_array($i->status, ['Di Gudang', 'Tersedia']))->sum('stock');
        $usedUnits = (int) $items->where('status', 'Dipinjam')->sum('stock');
        $outUnits = (int) $items->where('status', 'Keluar')->sum('stock');
        $damagedUnits = (int) $items->filter(fn($i) => in_array($i->status, ['Rusak', 'Dalam perbaikan']))->sum('stock');
        $damagedCount = (int) $items->filter(fn($i) => in_array($i->status, ['Rusak', 'Dalam perbaikan']))->count();
        $reviewCount = (int) $items->where('status', 'Perlu diperiksa')->count();
        $repairUnits = (int) $items->where('status', 'Dalam perbaikan')->sum('stock');
        $distinctCategories = $items->pluck('category')->unique()->count();

        $clientsCount = Client::count();

        return [
            'clients_count' => $clientsCount,
            'total_units' => $totalUnits,
            'in_warehouse_units' => $inWarehouseUnits,
            'available_units' => $inWarehouseUnits, // Backward compatibility with tests
            'used_units' => $usedUnits,
            'out_units' => $outUnits,
            'dispatched_units' => $usedUnits + $outUnits,
            'damaged_units' => $damagedUnits,
            'damaged_count' => $damagedCount,
            'review_count' => $reviewCount,
            'repair_units' => $repairUnits,
            'total_items_count' => $items->count(),
            'categories_count' => $distinctCategories,
        ];
    }

    /**
     * Get inventory status distribution for charts.
     */
    public function getStatusDistribution(?int $warehouseId = null): array
    {
        $itemQuery = Item::query();
        if ($warehouseId) {
            $itemQuery->where('warehouse_id', $warehouseId);
        }

        $items = $itemQuery->get();
        $totalUnits = (int) $items->sum('stock');

        $statuses = [
            ['name' => 'Di Gudang', 'color' => 'green', 'match' => ['Di Gudang', 'Tersedia']],
            ['name' => 'Dipinjam', 'color' => 'blue', 'match' => ['Dipinjam']],
            ['name' => 'Keluar', 'color' => 'gray', 'match' => ['Keluar']],
            ['name' => 'Rusak', 'color' => 'red', 'match' => ['Rusak']],
            ['name' => 'Dalam perbaikan', 'color' => 'orange', 'match' => ['Dalam perbaikan', 'Perlu diperiksa']],
        ];

        $chart = [];
        foreach ($statuses as $st) {
            $count = (int) $items->filter(fn($i) => in_array($i->status, $st['match']))->sum('stock');
            $percent = $totalUnits > 0 ? round(($count / $totalUnits) * 100, 1) : 0;

            $chart[] = [
                'status' => $st['name'],
                'color' => $st['color'],
                'count' => $count,
                'percent' => $percent,
            ];
        }

        return [
            'total_units' => $totalUnits,
            'distribution' => $chart,
        ];
    }

    /**
     * Get recent warehouse activities.
     */
    public function getRecentActivities(?int $warehouseId = null, int $limit = 6): Collection
    {
        $query = Activity::with('item')->latest();

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->limit($limit)->get();
    }

    /**
     * Get actionable notifications.
     */
    public function getNotifications(?int $warehouseId = null): array
    {
        $notifications = [];

        // 1. Items needing review
        $reviewQuery = Item::where('status', 'Perlu diperiksa');
        if ($warehouseId) {
            $reviewQuery->where('warehouse_id', $warehouseId);
        }
        foreach ($reviewQuery->get() as $item) {
            $notifications[] = [
                'id' => "item-{$item->id}",
                'view' => 'warehouse',
                'title' => 'Barang perlu diperiksa',
                'description' => "{$item->name} · {$item->serial}",
            ];
        }

        // 2. Unpaid invoices
        $unpaidInvoices = Invoice::where('status', '!=', 'Lunas')->get();
        foreach ($unpaidInvoices as $invoice) {
            $notifications[] = [
                'id' => "invoice-{$invoice->id}",
                'view' => 'invoices',
                'title' => 'Invoice belum dibayar',
                'description' => "{$invoice->invoice_number} · Rp " . number_format($invoice->total, 0, ',', '.'),
            ];
        }

        return $notifications;
    }
}
