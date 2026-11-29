<?php

use App\Mcp\Servers\StockroomServer;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| AI / MCP Routes
|--------------------------------------------------------------------------
|
| Model Context Protocol (MCP) endpoints for AI clients (Cursor, Claude,
| ChatGPT, Anthropic MCP clients) to interact with Stockroom Services.
|
*/

Mcp::web('/mcp/stockroom', StockroomServer::class);
