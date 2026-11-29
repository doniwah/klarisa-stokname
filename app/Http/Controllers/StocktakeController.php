<?php

namespace App\Http\Controllers;

use App\Services\StocktakeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StocktakeController extends Controller
{
    public function __construct(
        protected StocktakeService $stocktakeService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $warehouseId = $request->query('warehouse_id');

        return response()->json([
            'success' => true,
            'data' => [
                'history' => $this->stocktakeService->getRecentHistory($warehouseId),
                'summary' => $this->stocktakeService->getProgressSummary($warehouseId),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_id' => 'required|integer|exists:items,id',
            'physical_stock' => 'required|integer|min:0',
            'notes' => 'nullable|string|max:500',
            'photo' => 'nullable|string',
            'adjust_stock' => 'nullable|boolean',
        ]);

        $record = $this->stocktakeService->record($validated);

        return response()->json([
            'success' => true,
            'message' => 'Hasil stock opname berhasil disimpan.',
            'data' => $record,
        ], 201);
    }
}
