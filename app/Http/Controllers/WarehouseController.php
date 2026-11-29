<?php

namespace App\Http\Controllers;

use App\Services\WarehouseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function __construct(
        protected WarehouseService $warehouseService
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->warehouseService->getAll(),
        ]);
    }

    public function show(string|int $id): JsonResponse
    {
        $warehouse = $this->warehouseService->find($id);

        if (! $warehouse) {
            return response()->json(['success' => false, 'message' => 'Gudang tidak ditemukan.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $warehouse,
        ]);
    }

    public function setActive(string|int $id): JsonResponse
    {
        $warehouse = $this->warehouseService->setActive($id);

        return response()->json([
            'success' => true,
            'message' => "Workspace berhasil dialihkan ke {$warehouse->name}.",
            'data' => $warehouse,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'location' => 'required|string|max:150',
            'slug' => 'nullable|string|max:50',
        ]);

        $warehouse = $this->warehouseService->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Gudang berhasil ditambahkan.',
            'data' => $warehouse,
        ], 201);
    }
}
