<?php

namespace App\Mcp\Tools;

use App\Services\InventoryService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Mencatat penerimaan barang baru ke dalam gudang (Barang Masuk) melalui Service Layer.')]
class RecordIncomingItemTool extends Tool
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('Nama barang (contoh: ThinkPad T14 Gen 4)'),
            'serial' => $schema->string()->description('Nomor serial unik barang'),
            'category' => $schema->string()->description('Kategori barang: Elektronik, Furniture, Aksesoris, Peralatan, ATK, Lainnya'),
            'source' => $schema->string()->description('Sumber pengadaan barang (Pembelian, Vendor, Hibah, Transfer)'),
            'status' => $schema->string()->nullable()->description('Status awal barang (default: Tersedia; pilihan: Tersedia, Perlu diperiksa, Dalam perbaikan)'),
            'stock' => $schema->integer()->nullable()->description('Jumlah unit barang (default: 1)'),
            'warehouse_id' => $schema->integer()->nullable()->description('ID gudang penerima (default: 1)'),
        ];
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'serial' => 'required|string|max:100',
            'category' => 'required|string',
            'source' => 'required|string',
        ]);

        $data = [
            'name' => $request->get('name'),
            'serial' => $request->get('serial'),
            'category' => $request->get('category'),
            'source' => $request->get('source'),
            'status' => $request->get('status', 'Tersedia'),
            'stock' => (int) $request->get('stock', 1),
            'warehouse_id' => $request->get('warehouse_id', 1),
        ];

        $item = $this->inventoryService->create($data);

        return Response::text(json_encode([
            'success' => true,
            'message' => "Barang {$item->name} ({$item->serial}) berhasil dicatat ke gudang.",
            'item' => $item,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
