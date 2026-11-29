<?php

namespace App\Mcp\Tools;

use App\Services\InventoryService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Mencari data barang di inventory gudang berdasarkan kata kunci (nama, serial, sumber), kategori, atau status ketersediaan.')]
class SearchInventoryTool extends Tool
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->nullable()->description('Kata kunci pencarian (nama barang, serial number, atau sumber barang)'),
            'category' => $schema->string()->nullable()->description('Kategori barang (Elektronik, Furniture, Aksesoris, Peralatan, ATK, Lainnya)'),
            'status' => $schema->string()->nullable()->description('Status barang (Tersedia, Perlu diperiksa, Dalam perbaikan, Dipinjam)'),
            'warehouse_id' => $schema->integer()->nullable()->description('ID gudang spesifik (opsional)'),
        ];
    }

    public function handle(Request $request): Response
    {
        $filters = array_filter([
            'search' => $request->get('search'),
            'category' => $request->get('category'),
            'status' => $request->get('status'),
            'warehouse_id' => $request->get('warehouse_id'),
        ], fn ($value) => ! is_null($value) && $value !== '');

        $items = $this->inventoryService->getAll($filters);

        $results = $items->map(fn ($item) => [
            'id' => $item->id,
            'name' => $item->name,
            'serial' => $item->serial,
            'category' => $item->category,
            'source' => $item->source,
            'status' => $item->status,
            'stock' => $item->stock,
            'date' => $item->date,
            'client' => $item->client ? $item->client->name : null,
        ]);

        return Response::text(json_encode([
            'total_found' => $results->count(),
            'items' => $results->values(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
