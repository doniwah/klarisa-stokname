<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemHistory;
use App\Models\Stocktake;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StocktakeService
{
    /**
     * Record a stock opname inspection.
     */
    public function record(array $data): Stocktake
    {
        $itemId = $data['item_id'] ?? null;
        $item = Item::find($itemId);

        if (! $item) {
            throw ValidationException::withMessages([
                'item_id' => ['Barang yang diperiksa tidak ditemukan.'],
            ]);
        }

        $physicalStock = (int) ($data['physical_stock'] ?? 0);
        $systemStock = (int) $item->stock;
        $difference = $physicalStock - $systemStock;

        return DB::transaction(function () use ($data, $item, $systemStock, $physicalStock, $difference) {
            // Delete any existing stocktake record for this item in this session if required
            Stocktake::where('item_id', $item->id)->delete();

            $stocktake = Stocktake::create([
                'warehouse_id' => $item->warehouse_id,
                'item_id' => $item->id,
                'system_stock' => $systemStock,
                'physical_stock' => $physicalStock,
                'difference' => $difference,
                'notes' => $data['notes'] ?? null,
                'photo' => $data['photo'] ?? null,
                'recorded_at' => now(),
            ]);

            // If auto-adjust stock is desired or if physical stock updates item stock:
            if (! empty($data['adjust_stock'])) {
                $item->update(['stock' => $physicalStock]);
            }

            // Record item history
            $diffLabel = $difference > 0 ? "+{$difference}" : (string) $difference;
            $notePart = ! empty($data['notes']) ? " · {$data['notes']}" : '';
            ItemHistory::create([
                'item_id' => $item->id,
                'title' => 'Stock opname',
                'detail' => "Stok sistem {$systemStock} · Fisik {$physicalStock} · Selisih {$diffLabel}{$notePart} · " . now()->isoFormat('D MMM YYYY'),
            ]);

            return $stocktake->load('item');
        });
    }

    /**
     * Get recent stocktake history.
     */
    public function getRecentHistory(?int $warehouseId = null, int $limit = 10): Collection
    {
        $query = Stocktake::with('item')->orderBy('recorded_at', 'desc');

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->limit($limit)->get();
    }

    /**
     * Get stocktake progress summary stats.
     */
    public function getProgressSummary(?int $warehouseId = null): array
    {
        $itemQuery = Item::query();
        $stocktakeQuery = Stocktake::query();

        if ($warehouseId) {
            $itemQuery->where('warehouse_id', $warehouseId);
            $stocktakeQuery->where('warehouse_id', $warehouseId);
        }

        $totalItems = $itemQuery->count();
        $baseTotal = max($totalItems, 12);

        $checkedCount = $stocktakeQuery->distinct('item_id')->count('item_id');
        $matchCount = (clone $stocktakeQuery)->where('difference', 0)->count();
        $mismatchCount = (clone $stocktakeQuery)->where('difference', '!=', 0)->count();
        $uncheckedCount = max($baseTotal - $checkedCount, 0);
        $percentage = $baseTotal > 0 ? min(round(($checkedCount / $baseTotal) * 100), 100) : 0;

        return [
            'total_items' => $baseTotal,
            'checked_count' => $checkedCount,
            'match_count' => $matchCount,
            'mismatch_count' => $mismatchCount,
            'unchecked_count' => $uncheckedCount,
            'progress_percent' => $percentage,
        ];
    }
}
