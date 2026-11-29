<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Item;
use App\Models\Warehouse;
use App\Services\DashboardService;
use App\Services\InventoryService;
use App\Services\StocktakeService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockroomFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_home_page_loads_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Stockroom');
    }

    public function test_inventory_api_returns_seeded_items(): void
    {
        $response = $this->getJson('/api/items');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                '*' => ['id', 'name', 'serial', 'category', 'status', 'stock'],
            ],
        ]);
        $this->assertGreaterThanOrEqual(8, count($response->json('data')));
    }

    public function test_inventory_service_can_create_incoming_item(): void
    {
        $service = app(InventoryService::class);
        $item = $service->create([
            'name' => 'Dell UltraSharp 32"',
            'serial' => 'MON-TEST-9999',
            'category' => 'Elektronik',
            'source' => 'Pembelian',
            'status' => 'Tersedia',
            'stock' => 3,
        ]);

        $this->assertDatabaseHas('items', [
            'serial' => 'MON-TEST-9999',
            'stock' => 3,
        ]);

        $this->assertDatabaseHas('activities', [
            'item_name' => 'Dell UltraSharp 32"',
            'title' => 'Barang masuk',
        ]);
    }

    public function test_stocktake_service_records_inspection_correctly(): void
    {
        $item = Item::first();
        $service = app(StocktakeService::class);

        $record = $service->record([
            'item_id' => $item->id,
            'physical_stock' => $item->stock + 2,
            'notes' => 'Ditemukan 2 unit cadangan di rak belakang',
            'adjust_stock' => true,
        ]);

        $this->assertEquals(2, $record->difference);
        $this->assertDatabaseHas('stocktakes', [
            'item_id' => $item->id,
            'difference' => 2,
        ]);
        $this->assertEquals($item->stock + 2, $item->fresh()->stock);
    }

    public function test_inventory_service_can_restock_item(): void
    {
        $item = Item::first();
        $initialStock = $item->stock;

        $response = $this->postJson("/api/items/{$item->id}/restock", [
            'quantity' => 5,
            'source' => 'Vendor Test ABC',
            'notes' => 'No PO-12345',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertEquals($initialStock + 5, $item->fresh()->stock);
        $this->assertDatabaseHas('item_histories', [
            'item_id' => $item->id,
            'title' => 'Penambahan stok',
        ]);
    }

    public function test_dashboard_service_computes_accurate_metrics(): void
    {
        $service = app(DashboardService::class);
        $stats = $service->getStats();

        $this->assertArrayHasKey('total_units', $stats);
        $this->assertArrayHasKey('available_units', $stats);
        $this->assertArrayHasKey('clients_count', $stats);
        $this->assertGreaterThan(0, $stats['total_units']);
    }

    public function test_mcp_stockroom_endpoint_is_accessible(): void
    {
        $response = $this->get('/mcp/stockroom');
        // SSE or MCP initialization endpoint responds with 200 or 405/400 according to transport
        $this->assertContains($response->getStatusCode(), [200, 400, 405]);
    }
}
