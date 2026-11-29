<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\StocktakeController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Auth
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/me', [AuthController::class, 'me'])->middleware('auth:sanctum');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
});

// Dashboard
Route::get('/dashboard', [DashboardController::class, 'stats']);

// Warehouses
Route::prefix('warehouses')->group(function () {
    Route::get('/', [WarehouseController::class, 'index']);
    Route::get('/{id}', [WarehouseController::class, 'show']);
    Route::post('/{id}/set-active', [WarehouseController::class, 'setActive']);
    Route::post('/', [WarehouseController::class, 'store']);
});

// Inventory
Route::prefix('items')->group(function () {
    Route::get('/', [InventoryController::class, 'index']);
    Route::post('/', [InventoryController::class, 'store'])->middleware('role:Administrator');
    Route::get('/categories', [InventoryController::class, 'categories']);
    Route::get('/export/csv', [InventoryController::class, 'export']);
    Route::get('/{id}', [InventoryController::class, 'show']);
    Route::put('/{id}', [InventoryController::class, 'update'])->middleware('role:Administrator');
    Route::delete('/{id}', [InventoryController::class, 'destroy'])->middleware('role:Administrator');
    Route::post('/{id}/restock', [InventoryController::class, 'restock'])->middleware('role:Administrator');
    Route::post('/{id}/dispatch', [InventoryController::class, 'dispatch'])->middleware('role:Administrator');
    Route::post('/{id}/condition', [InventoryController::class, 'condition'])->middleware('role:Administrator');
});

// Clients
Route::prefix('clients')->group(function () {
    Route::get('/', [ClientController::class, 'index']);
    Route::post('/', [ClientController::class, 'store'])->middleware('role:Administrator');
    Route::get('/{id}', [ClientController::class, 'show']);
    Route::put('/{id}', [ClientController::class, 'update'])->middleware('role:Administrator');
    Route::delete('/{id}', [ClientController::class, 'destroy'])->middleware('role:Administrator');
});

// Invoices (Khusus Administrator)
Route::prefix('invoices')->middleware('role:Administrator')->group(function () {
    Route::get('/', [InvoiceController::class, 'index']);
    Route::post('/', [InvoiceController::class, 'store']);
    Route::get('/{id}', [InvoiceController::class, 'show']);
    Route::post('/{id}/pay', [InvoiceController::class, 'markPaid']);
});

// Stock Opname
Route::prefix('stocktake')->group(function () {
    Route::get('/', [StocktakeController::class, 'index']);
    Route::post('/', [StocktakeController::class, 'store'])->middleware('role:Administrator');
});
