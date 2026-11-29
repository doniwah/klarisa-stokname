<?php

namespace App\Mcp\Tools;

use App\Services\StocktakeService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Mencatat hasil pemeriksaan fisik stok (Stock Opname), menghitung selisih (discrepancy), serta memperbarui riwayat barang.')]
class RecordStocktakeTool extends Tool
{
    public function __construct(
        protected StocktakeService $stocktakeService
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'item_id' => $schema->integer()->description('ID barang yang diperiksa secara fisik'),
            'physical_stock' => $schema->integer()->description('Jumlah fisik aktual yang ditemukan di gudang'),
            'notes' => $schema->string()->nullable()->description('Catatan kondisi fisik atau alasan selisih'),
            'adjust_stock' => $schema->boolean()->nullable()->description('Apakah ingin menyesuaikan stok sistem secara langsung dengan stok fisik (default: false)'),
        ];
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'item_id' => 'required|integer',
            'physical_stock' => 'required|integer|min:0',
        ]);

        $record = $this->stocktakeService->record([
            'item_id' => (int) $request->get('item_id'),
            'physical_stock' => (int) $request->get('physical_stock'),
            'notes' => $request->get('notes'),
            'adjust_stock' => (bool) $request->get('adjust_stock', false),
        ]);

        $summary = $this->stocktakeService->getProgressSummary();

        return Response::text(json_encode([
            'success' => true,
            'message' => 'Hasil stock opname berhasil dicatat.',
            'record' => [
                'item_name' => $record->item->name,
                'system_stock' => $record->system_stock,
                'physical_stock' => $record->physical_stock,
                'difference' => $record->difference,
                'status' => $record->difference === 0 ? 'Sesuai' : ($record->difference > 0 ? 'Stok Lebih' : 'Stok Kurang'),
                'notes' => $record->notes,
            ],
            'session_progress' => $summary,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
