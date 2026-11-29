<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Item;
use App\Models\ItemHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ClientService
{
    /**
     * Get all clients with related item and invoice counts.
     */
    public function getAll(array $filters = []): Collection
    {
        $query = Client::with(['items', 'invoices'])->orderBy('id', 'asc');

        if (! empty($filters['search'])) {
            $search = strtolower(trim($filters['search']));
            $query->where(function (Builder $q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(email) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(phone) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(address) LIKE ?', ["%{$search}%"]);
            });
        }

        return $query->get();
    }

    /**
     * Get single client with items and invoices.
     */
    public function getById(int $id): ?Client
    {
        return Client::with(['items', 'invoices'])->find($id);
    }

    /**
     * Create or update client along with assigned items.
     */
    public function createOrUpdate(array $data, ?int $id = null): Client
    {
        return DB::transaction(function () use ($data, $id) {
            $client = $id ? Client::findOrFail($id) : new Client();

            $client->fill([
                'name' => trim($data['name']),
                'email' => isset($data['email']) ? trim($data['email']) : null,
                'phone' => isset($data['phone']) ? trim($data['phone']) : null,
                'address' => isset($data['address']) ? trim($data['address']) : null,
                'status' => $data['status'] ?? ($client->status ?: 'Aktif'),
            ]);
            $client->save();

            // Handle assigned items if provided
            if (isset($data['item_ids']) && is_array($data['item_ids'])) {
                $itemIds = array_map('intval', $data['item_ids']);
                $this->assignItems($client->id, $itemIds);
            }

            return $client->fresh(['items', 'invoices']);
        });
    }

    /**
     * Assign items to a client.
     */
    public function assignItems(int $clientId, array $itemIds): void
    {
        $client = Client::findOrFail($clientId);

        // Clear previous items not in current list
        $unassigned = Item::where('client_id', $client->id)
            ->whereNotIn('id', $itemIds)
            ->get();

        foreach ($unassigned as $item) {
            $item->update([
                'client_id' => null,
                'status' => 'Tersedia',
            ]);
            ItemHistory::create([
                'item_id' => $item->id,
                'title' => 'Pengembalian barang',
                'detail' => "Dikembalikan dari {$client->name} · " . now()->isoFormat('D MMM YYYY'),
            ]);
        }

        // Assign selected items
        $assigned = Item::whereIn('id', $itemIds)->get();
        foreach ($assigned as $item) {
            if ($item->client_id !== $client->id) {
                $item->update([
                    'client_id' => $client->id,
                    'status' => 'Dipinjam',
                ]);
                ItemHistory::create([
                    'item_id' => $item->id,
                    'title' => 'Dipinjam',
                    'detail' => "Digunakan oleh {$client->name} · " . now()->isoFormat('D MMM YYYY'),
                ]);
            }
        }
    }

    /**
     * Delete client.
     */
    public function delete(int $id): bool
    {
        $client = Client::findOrFail($id);
        // Reset item relations
        Item::where('client_id', $client->id)->update([
            'client_id' => null,
            'status' => 'Tersedia',
        ]);
        return (bool) $client->delete();
    }
}
