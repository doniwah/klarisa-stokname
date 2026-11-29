<?php

namespace App\Services;

use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class WarehouseService
{
    /**
     * Get all warehouses.
     */
    public function getAll(): Collection
    {
        return Warehouse::orderBy('id', 'asc')->get();
    }

    /**
     * Get warehouse by slug or ID.
     */
    public function find(string|int $identifier): ?Warehouse
    {
        if (is_numeric($identifier)) {
            return Warehouse::find($identifier);
        }

        return Warehouse::where('slug', $identifier)->first();
    }

    /**
     * Get currently active warehouse or fallback to the first one.
     */
    public function getActive(): Warehouse
    {
        return Warehouse::where('is_active', true)->first()
            ?? Warehouse::firstOrCreate(
                ['slug' => 'jakarta'],
                ['name' => 'Gudang Utama', 'location' => 'Surabaya, Jawa Timur', 'is_active' => true]
            );
    }

    /**
     * Set a warehouse as active and others as inactive.
     */
    public function setActive(string|int $identifier): Warehouse
    {
        $warehouse = $this->find($identifier);

        if (! $warehouse) {
            throw new \InvalidArgumentException("Gudang [{$identifier}] tidak ditemukan.");
        }

        Warehouse::query()->update(['is_active' => false]);
        $warehouse->update(['is_active' => true]);

        return $warehouse->fresh();
    }

    /**
     * Create a new warehouse.
     */
    public function create(array $data): Warehouse
    {
        $slug = Str::slug($data['slug'] ?? $data['name']);

        return Warehouse::create([
            'slug' => $slug,
            'name' => trim($data['name']),
            'location' => trim($data['location']),
            'is_active' => $data['is_active'] ?? false,
        ]);
    }
}
