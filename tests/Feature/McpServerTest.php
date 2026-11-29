<?php

namespace Tests\Feature;

use App\Mcp\Servers\StockroomServer;
use App\Mcp\Tools\CreateInvoiceTool;
use App\Mcp\Tools\GetInventorySummaryTool;
use App\Mcp\Tools\ListClientsTool;
use App\Mcp\Tools\RecordIncomingItemTool;
use App\Mcp\Tools\RecordStocktakeTool;
use App\Mcp\Tools\SearchInventoryTool;
use App\Models\Client;
use App\Models\Item;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Mcp\Request as McpRequest;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_get_inventory_summary_tool(): void
    {
        $tool = app(GetInventorySummaryTool::class);
        $request = new McpRequest([]);
        $response = $tool->handle($request);

        $this->assertNotEmpty($response);
        $data = json_decode((string) $response->content(), true);
        $this->assertArrayHasKey('summary', $data);
        $this->assertArrayHasKey('status_chart', $data);
        $this->assertGreaterThan(0, $data['summary']['total_units']);
    }

    public function test_search_inventory_tool(): void
    {
        $tool = app(SearchInventoryTool::class);
        $request = new McpRequest(['search' => 'MacBook']);
        $response = $tool->handle($request);

        $data = json_decode((string) $response->content(), true);
        $this->assertGreaterThanOrEqual(1, $data['total_found']);
        $this->assertStringContainsString('MacBook', $data['items'][0]['name']);
    }

    public function test_record_incoming_item_tool(): void
    {
        $tool = app(RecordIncomingItemTool::class);
        $request = new McpRequest([
            'name' => 'iPad Pro 13" M4',
            'serial' => 'TAB-2026-999',
            'category' => 'Elektronik',
            'source' => 'Pembelian',
            'stock' => 5,
        ]);
        $response = $tool->handle($request);

        $data = json_decode((string) $response->content(), true);
        $this->assertTrue($data['success']);
        $this->assertDatabaseHas('items', ['serial' => 'TAB-2026-999']);
    }

    public function test_record_stocktake_tool(): void
    {
        $item = Item::first();
        $tool = app(RecordStocktakeTool::class);
        $request = new McpRequest([
            'item_id' => $item->id,
            'physical_stock' => $item->stock,
            'notes' => 'Pemeriksaan rutin aman',
        ]);
        $response = $tool->handle($request);

        $data = json_decode((string) $response->content(), true);
        $this->assertTrue($data['success']);
        $this->assertEquals(0, $data['record']['difference']);
    }

    public function test_list_clients_tool(): void
    {
        $tool = app(ListClientsTool::class);
        $request = new McpRequest([]);
        $response = $tool->handle($request);

        $data = json_decode((string) $response->content(), true);
        $this->assertGreaterThanOrEqual(3, $data['total']);
    }

    public function test_create_invoice_tool(): void
    {
        $client = Client::first();
        $tool = app(CreateInvoiceTool::class);
        $request = new McpRequest([
            'client_id' => $client->id,
            'total' => 15000000,
            'notes' => 'Tagihan sewa bulanan',
        ]);
        $response = $tool->handle($request);

        $data = json_decode((string) $response->content(), true);
        $this->assertTrue($data['success']);
        $this->assertDatabaseHas('invoices', ['client_id' => $client->id]);
    }
}
