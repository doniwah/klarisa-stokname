<?php

namespace App\Mcp\Resources;

use App\Services\InventoryService;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

#[Name('Daftar Inventory Gudang Stockroom')]
#[Uri('stockroom://inventory')]
#[MimeType('application/json')]
#[Description('Menyediakan data lengkap katalog seluruh barang persediaan yang ada di gudang Stockroom secara real-time.')]
class InventoryResource extends Resource
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Handle the resource request.
     */
    public function handle(Request $request): Response
    {
        $items = $this->inventoryService->getAll();

        $data = $items->map(fn ($item) => [
            'id' => $item->id,
            'name' => $item->name,
            'serial' => $item->serial,
            'category' => $item->category,
            'source' => $item->source,
            'status' => $item->status,
            'stock' => $item->stock,
            'date_received' => $item->date,
            'assigned_client' => $item->client ? $item->client->name : null,
        ]);

        return Response::text(json_encode([
            'resource' => 'stockroom://inventory',
            'updated_at' => now()->toIso8601String(),
            'total_items' => $data->count(),
            'items' => $data->values(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
