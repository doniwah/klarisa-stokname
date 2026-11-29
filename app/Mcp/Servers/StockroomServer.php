<?php

namespace App\Mcp\Servers;

use App\Mcp\Prompts\WarehouseAuditPrompt;
use App\Mcp\Resources\InventoryResource;
use App\Mcp\Tools\CreateInvoiceTool;
use App\Mcp\Tools\GetInventorySummaryTool;
use App\Mcp\Tools\ListClientsTool;
use App\Mcp\Tools\RecordIncomingItemTool;
use App\Mcp\Tools\RecordStocktakeTool;
use App\Mcp\Tools\SearchInventoryTool;
use App\Mcp\Tools\UpdateItemStatusTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Stockroom MCP Server')]
#[Version('1.0.0')]
#[Instructions('Server Model Context Protocol (MCP) untuk sistem Stockroom Inventory & Gudang. Menyediakan akses alat audit, pencatatan barang masuk, pemeriksaan stok fisik (stock opname), manajemen client, dan pembuatan invoice yang seluruhnya terintegrasi melalui Service Layer.')]
class StockroomServer extends Server
{
    /**
     * The tools registered with this MCP server.
     */
    protected array $tools = [
        GetInventorySummaryTool::class,
        SearchInventoryTool::class,
        RecordIncomingItemTool::class,
        UpdateItemStatusTool::class,
        RecordStocktakeTool::class,
        ListClientsTool::class,
        CreateInvoiceTool::class,
    ];

    /**
     * The resources exposed by this MCP server.
     */
    protected array $resources = [
        InventoryResource::class,
    ];

    /**
     * The prompts available on this MCP server.
     */
    protected array $prompts = [
        WarehouseAuditPrompt::class,
    ];
}
