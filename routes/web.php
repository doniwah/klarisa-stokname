<?php

use App\Http\Controllers\InventoryController;
use App\Http\Controllers\WebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebController::class, 'index'])->name('home');
Route::get('/export/inventory', [InventoryController::class, 'export'])->name('inventory.export');
