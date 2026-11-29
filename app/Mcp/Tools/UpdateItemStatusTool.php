<?php

namespace App\Mcp\Tools;

use App\Services\InventoryService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Memperbarui status atau kuantitas barang inventory tertentu di gudang.')]
class UpdateItemStatusTool extends Tool
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'item_id' => $schema->integer()->description('ID unik barang pada inventory'),
            'status' => $schema->string()->nullable()->description('Status baru: Tersedia, Perlu diperiksa, Dalam perbaikan, Dipinjam'),
            'stock' => $schema->integer()->nullable()->description('Kuantitas stok baru'),
        ];
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'item_id' => 'required|integer',
        ]);

        $itemId = (int) $request->get('item_id');
        $updates = [];

        if ($request->has('status')) {
            $updates['status'] = $request->get('status');
        }
        if ($request->has('stock')) {
            $updates['stock'] = (int) $request->get('stock');
        }

        $item = $this->inventoryService->update($itemId, $updates);

        return Response::text(json_encode([
            'success' => true,
            'message' => "Barang #{$item->id} ({$item->name}) berhasil diperbarui.",
            'item' => $item,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
