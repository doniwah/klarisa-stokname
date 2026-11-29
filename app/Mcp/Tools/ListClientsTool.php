<?php

namespace App\Mcp\Tools;

use App\Services\ClientService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Menampilkan daftar client terdaftar, kontak, alamat, unit barang yang dipinjam, serta riwayat invoice.')]
class ListClientsTool extends Tool
{
    public function __construct(
        protected ClientService $clientService
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->nullable()->description('Pencarian nama atau kontak client (opsional)'),
        ];
    }

    public function handle(Request $request): Response
    {
        $clients = $this->clientService->getAll([
            'search' => $request->get('search'),
        ]);

        $data = $clients->map(fn ($client) => [
            'id' => $client->id,
            'name' => $client->name,
            'email' => $client->email,
            'phone' => $client->phone,
            'address' => $client->address,
            'borrowed_units' => $client->items->sum('stock'),
            'total_invoices' => $client->invoices->count(),
        ]);

        return Response::text(json_encode([
            'total' => $data->count(),
            'clients' => $data->values(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
