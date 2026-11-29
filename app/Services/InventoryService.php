<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Item;
use App\Models\ItemHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Retrieve items with optional search and filters.
     */
    public function getAll(array $filters = []): Collection
    {
        return $this->buildQuery($filters)->get();
    }

    /**
     * Get item details with relations.
     */
    public function getById(int $id): ?Item
    {
        return Item::with(['client', 'histories', 'warehouse'])->find($id);
    }

    /**
     * Create a new inventory item and log initial history & activity.
     */
    public function create(array $data): Item
    {
        if (empty($data['serial']) && !empty($data['type'])) {
            $data['serial'] = $data['type'];
        }

        // Check uniqueness of serial / type
        if (Item::where('serial', $data['serial'])->exists()) {
            throw ValidationException::withMessages([
                'serial' => ['Merk / Type barang ini sudah digunakan.'],
            ]);
        }

        return DB::transaction(function () use ($data) {
            $category = $data['category'] ?? 'Lainnya';
            $icon = $data['icon'] ?? match ($category) {
                'Furniture' => '▤',
                'Aksesoris' => '◉',
                'Peralatan' => '⌁',
                'ATK' => '◈',
                default => '▣',
            };

            $dateLabel = $data['date'] ?? now()->isoFormat('D MMM YYYY');
            $exitDate = !empty($data['exit_date']) ? $data['exit_date'] : null;

            $item = Item::create([
                'warehouse_id' => $data['warehouse_id'] ?? 1,
                'client_id' => $data['client_id'] ?? null,
                'name' => trim($data['name']),
                'serial' => trim($data['serial']),
                'category' => $category,
                'source' => trim($data['source'] ?? 'Pembelian'),
                'date' => $dateLabel,
                'exit_date' => $exitDate,
                'status' => $data['status'] ?? 'Di Gudang',
                'icon' => $icon,
                'stock' => isset($data['stock']) ? (int) $data['stock'] : 1,
                'photo' => $data['photo'] ?? null,
            ]);

            // Riwayat awal
            ItemHistory::create([
                'item_id' => $item->id,
                'title' => 'Barang masuk',
                'detail' => 'Diterima dari ' . ($item->source ?: 'Pembelian') . ' · ' . $dateLabel,
            ]);

            // Catat log aktivitas
            Activity::create([
                'warehouse_id' => $item->warehouse_id,
                'item_id' => $item->id,
                'title' => 'Barang masuk',
                'item_name' => $item->name,
                'category' => $item->category,
                'label' => $item->status,
            ]);

            return $item->load('histories');
        });
    }

    /**
     * Update existing inventory item.
     */
    public function update(int $id, array $data): Item
    {
        $item = Item::findOrFail($id);

        if (isset($data['serial']) && $data['serial'] !== $item->serial) {
            if (Item::where('serial', $data['serial'])->where('id', '!=', $id)->exists()) {
                throw ValidationException::withMessages([
                    'serial' => ['Kode barang ini sudah digunakan pada barang lain.'],
                ]);
            }
        }

        $oldStatus = $item->status;
        $item->update($data);

        if (isset($data['status']) && $data['status'] !== $oldStatus) {
            ItemHistory::create([
                'item_id' => $item->id,
                'title' => 'Status diubah',
                'detail' => "Status diubah dari '{$oldStatus}' menjadi '{$data['status']}' · " . now()->isoFormat('D MMM YYYY'),
            ]);
        }

        return $item->fresh(['client', 'histories']);
    }

    /**
     * Delete an item.
     */
    public function delete(int $id): bool
    {
        $item = Item::findOrFail($id);
        return (bool) $item->delete();
    }

    /**
     * Add stock to an existing item (Restock).
     */
    public function addStock(int $id, int $quantity, ?string $source = null, ?string $notes = null): Item
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => ['Jumlah penambahan stok minimal 1 unit.'],
            ]);
        }

        $item = Item::findOrFail($id);

        return DB::transaction(function () use ($item, $quantity, $source, $notes) {
            $oldStock = $item->stock;
            $newStock = $oldStock + $quantity;
            $item->update(['stock' => $newStock]);

            $sourceLabel = $source ?: 'Penerimaan gudang';
            $dateLabel = now()->isoFormat('D MMM YYYY');

            ItemHistory::create([
                'item_id' => $item->id,
                'title' => 'Penambahan stok',
                'detail' => "+{$quantity} unit (dari {$oldStock} menjadi {$newStock}) · {$sourceLabel}" . ($notes ? " ({$notes})" : '') . " · {$dateLabel}",
            ]);

            Activity::create([
                'warehouse_id' => $item->warehouse_id,
                'item_id' => $item->id,
                'title' => 'Penambahan stok',
                'item_name' => $item->name,
                'category' => $item->category,
                'label' => "+{$quantity} unit",
            ]);

            return $item->fresh(['client', 'histories']);
        });
    }

    /**
     * Dispatch item (Barang Keluar / Dipinjam) with exit date.
     */
    public function dispatchItem(int $id, array $data): Item
    {
        $item = Item::findOrFail($id);
        $status = $data['status'] ?? 'Keluar'; // Dipinjam or Keluar
        $exitDate = $data['exit_date'] ?? now()->isoFormat('D MMM YYYY');
        $clientId = !empty($data['client_id']) ? (int) $data['client_id'] : null;
        $notes = $data['notes'] ?? '';

        return DB::transaction(function () use ($item, $status, $exitDate, $clientId, $notes) {
            $item->update([
                'status' => $status,
                'exit_date' => $exitDate,
                'client_id' => $clientId,
            ]);

            $actionTitle = $status === 'Dipinjam' ? 'Barang dipinjam' : 'Barang keluar';
            $clientName = $item->fresh()->client?->name;
            $detail = $status === 'Dipinjam'
                ? "Dipinjamkan" . ($clientName ? " kepada {$clientName}" : '') . " · Keluar: {$exitDate}" . ($notes ? " ({$notes})" : '')
                : "Barang keluar dari gudang · Tanggal keluar: {$exitDate}" . ($notes ? " ({$notes})" : '');

            ItemHistory::create([
                'item_id' => $item->id,
                'title' => $actionTitle,
                'detail' => $detail,
            ]);

            Activity::create([
                'warehouse_id' => $item->warehouse_id,
                'item_id' => $item->id,
                'title' => $actionTitle,
                'item_name' => $item->name,
                'category' => $item->category,
                'label' => $status,
            ]);

            return $item->fresh(['client', 'histories']);
        });
    }

    /**
     * Handle Damaged Goods & Repairs (Solusi Penanganan Barang Rusak).
     * Actions: 'report' (laporkan rusak), 'repair' (kirim servis), 'restore' (pulihkan), 'write_off' (afkir/hapus stok).
     */
    public function handleDamage(int $id, string $action, ?string $notes = null): Item
    {
        $item = Item::findOrFail($id);

        return DB::transaction(function () use ($item, $action, $notes) {
            $today = now()->isoFormat('D MMM YYYY');

            switch ($action) {
                case 'report':
                    $item->update(['status' => 'Rusak']);
                    $title = 'Laporan barang rusak';
                    $detail = "⚠️ Barang dilaporkan rusak: " . ($notes ?: 'Kendala fisik / kerusakan unit') . " · {$today}";
                    $label = 'Rusak';
                    break;

                case 'repair':
                    $item->update(['status' => 'Dalam perbaikan']);
                    $title = 'Pengajuan servis';
                    $detail = "🛠 Barang dikirim untuk perbaikan / servis: " . ($notes ?: 'Proses reparasi vendor') . " · {$today}";
                    $label = 'Dalam perbaikan';
                    break;

                case 'restore':
                    $item->update(['status' => 'Di Gudang']);
                    $title = 'Pemulihan barang';
                    $detail = "✅ Selesai perbaikan. Kondisi kembali normal dan siap di gudang · {$today}";
                    $label = 'Di Gudang';
                    break;

                case 'write_off':
                    $newStock = max(0, $item->stock - 1);
                    $newStatus = $newStock === 0 ? 'Keluar' : $item->status;
                    $item->update([
                        'stock' => $newStock,
                        'status' => $newStatus,
                    ]);
                    $title = 'Afkir / Write-Off barang rusak';
                    $detail = "🗑 Barang rusak permanen dihapus dari inventaris aktif (Write-Off)" . ($notes ? ": {$notes}" : '') . " · {$today}";
                    $label = 'Afkir';
                    break;

                default:
                    throw new \InvalidArgumentException("Aksi kondisi tidak dikenali: {$action}");
            }

            ItemHistory::create([
                'item_id' => $item->id,
                'title' => $title,
                'detail' => $detail,
            ]);

            Activity::create([
                'warehouse_id' => $item->warehouse_id,
                'item_id' => $item->id,
                'title' => $title,
                'item_name' => $item->name,
                'category' => $item->category,
                'label' => $label,
            ]);

            return $item->fresh(['client', 'histories']);
        });
    }

    /**
     * Export inventory to CSV format.
     */
    public function exportCsv(array $filters = []): string
    {
        $items = $this->getAll($filters);

        $headers = ['Item barang', 'Kategori', 'Merk / Type', 'Stok', 'Tanggal masuk', 'Tanggal keluar', 'Status'];
        $rows = [$headers];

        foreach ($items as $item) {
            $rows[] = [
                $item->name,
                $item->category,
                $item->serial,
                (string) $item->stock,
                $item->date,
                $item->exit_date ?? '—',
                $item->status,
            ];
        }

        $fp = fopen('php://temp', 'r+');
        fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
        foreach ($rows as $row) {
            fputcsv($fp, $row);
        }
        rewind($fp);
        $csv = stream_get_contents($fp);
        fclose($fp);

        return $csv ?: '';
    }

    /**
     * Get categories list and item count per category.
     */
    public function getCategoriesWithCount(?int $warehouseId = null): array
    {
        $standardCategories = ['Elektronik', 'Furniture', 'Aksesoris', 'Peralatan', 'ATK', 'Lainnya'];
        $query = Item::query();

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $counts = $query->select('category', DB::raw('count(*) as total'))
            ->groupBy('category')
            ->pluck('total', 'category')
            ->toArray();

        $result = [];
        foreach ($standardCategories as $category) {
            $result[] = [
                'name' => $category,
                'count' => $counts[$category] ?? 0,
            ];
        }

        return $result;
    }

    /**
     * Build reusable Eloquent query for filtering items.
     */
    protected function buildQuery(array $filters): Builder
    {
        $query = Item::with(['client', 'histories'])->orderBy('id', 'desc');

        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        if (! empty($filters['search'])) {
            $search = strtolower(trim($filters['search']));
            $query->where(function (Builder $q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(serial) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(source) LIKE ?', ["%{$search}%"]);
            });
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['client_id'])) {
            if ($filters['client_id'] === 'null' || $filters['client_id'] === null) {
                $query->whereNull('client_id');
            } else {
                $query->where('client_id', $filters['client_id']);
            }
        }

        return $query;
    }
}
