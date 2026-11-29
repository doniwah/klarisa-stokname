<?php

namespace App\Mcp\Tools;

use App\Services\InvoiceService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Membuat invoice baru untuk penagihan peminjaman atau penyewaan barang kepada client.')]
class CreateInvoiceTool extends Tool
{
    public function __construct(
        protected InvoiceService $invoiceService
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'client_id' => $schema->integer()->description('ID client yang ditagih'),
            'total' => $schema->number()->nullable()->description('Total nominal invoice (jika tidak merinci item per baris)'),
            'notes' => $schema->string()->nullable()->description('Catatan tagihan'),
            'due_date' => $schema->string()->nullable()->description('Tanggal jatuh tempo (YYYY-MM-DD, default: 14 hari dari sekarang)'),
        ];
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'client_id' => 'required|integer',
        ]);

        $invoice = $this->invoiceService->create([
            'client_id' => (int) $request->get('client_id'),
            'total' => (float) $request->get('total', 0),
            'notes' => $request->get('notes'),
            'due_date' => $request->get('due_date', now()->addDays(14)->toDateString()),
            'issue_date' => now()->toDateString(),
        ]);

        return Response::text(json_encode([
            'success' => true,
            'message' => "Invoice {$invoice->invoice_number} berhasil dibuat.",
            'invoice' => [
                'id' => $invoice->id,
                'number' => $invoice->invoice_number,
                'client' => $invoice->client ? $invoice->client->name : null,
                'total' => (float) $invoice->total,
                'status' => $invoice->status,
                'due_date' => $invoice->due_date?->format('Y-m-d'),
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
