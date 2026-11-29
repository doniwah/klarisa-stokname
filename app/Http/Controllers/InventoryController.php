<?php

namespace App\Http\Controllers;

use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $items = $this->inventoryService->getAll($request->all());

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $item = $this->inventoryService->getById($id);

        if (! $item) {
            return response()->json(['success' => false, 'message' => 'Barang tidak ditemukan.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $item,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (!$request->has('serial') && $request->has('type')) {
            $request->merge(['serial' => $request->input('type')]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'serial' => 'required|string|max:100',
            'category' => 'nullable|string|max:100',
            'source' => 'required|string|max:100',
            'date' => 'nullable|string|max:50',
            'exit_date' => 'nullable|string|max:50',
            'status' => 'nullable|string|in:Di Gudang,Tersedia,Perlu diperiksa,Dalam perbaikan,Dipinjam,Keluar,Rusak',
            'stock' => 'nullable|integer|min:0',
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            'photo' => 'nullable|string',
        ]);

        $validated['category'] = $validated['category'] ?? 'Umum';
        $validated['status'] = $validated['status'] ?? 'Di Gudang';

        $item = $this->inventoryService->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Barang berhasil dicatat ke gudang.',
            'data' => $item,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if (!$request->has('serial') && $request->has('type')) {
            $request->merge(['serial' => $request->input('type')]);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:150',
            'serial' => 'sometimes|string|max:100',
            'category' => 'sometimes|string|max:100',
            'source' => 'sometimes|string|max:100',
            'date' => 'nullable|string|max:50',
            'exit_date' => 'nullable|string|max:50',
            'status' => 'sometimes|string|in:Di Gudang,Tersedia,Perlu diperiksa,Dalam perbaikan,Dipinjam,Keluar,Rusak',
            'stock' => 'sometimes|integer|min:0',
            'client_id' => 'nullable|integer|exists:clients,id',
        ]);

        $item = $this->inventoryService->update($id, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Data barang berhasil diperbarui.',
            'data' => $item,
        ]);
    }

    public function dispatch(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|string|in:Dipinjam,Keluar',
            'exit_date' => 'required|string|max:50',
            'client_id' => 'nullable|integer|exists:clients,id',
            'notes' => 'nullable|string|max:255',
        ]);

        $item = $this->inventoryService->dispatchItem($id, $validated);

        return response()->json([
            'success' => true,
            'message' => "Pengeluaran barang {$item->name} ({$validated['status']}) berhasil dicatat.",
            'data' => $item,
        ]);
    }

    public function condition(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|string|in:report,repair,restore,write_off',
            'notes' => 'nullable|string|max:255',
        ]);

        $item = $this->inventoryService->handleDamage($id, $validated['action'], $validated['notes'] ?? null);

        $actionMessages = [
            'report' => "Laporan kerusakan barang {$item->name} berhasil dicatat.",
            'repair' => "Barang {$item->name} berhasil didaftarkan ke proses perbaikan.",
            'restore' => "Barang {$item->name} telah dipulihkan dan kembali ke gudang.",
            'write_off' => "Barang {$item->name} berhasil dihapus dari inventaris aktif (Write-Off).",
        ];

        return response()->json([
            'success' => true,
            'message' => $actionMessages[$validated['action']] ?? 'Status barang diperbarui.',
            'data' => $item,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->inventoryService->delete($id);

        return response()->json([
            'success' => true,
            'message' => 'Barang berhasil dihapus.',
        ]);
    }

    public function restock(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'source' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:255',
        ]);

        $item = $this->inventoryService->addStock(
            $id,
            (int) $validated['quantity'],
            $validated['source'] ?? null,
            $validated['notes'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => "Stok {$item->name} berhasil ditambahkan sebanyak {$validated['quantity']} unit.",
            'data' => $item,
        ]);
    }

    public function categories(Request $request): JsonResponse
    {
        $categories = $this->inventoryService->getCategoriesWithCount($request->query('warehouse_id'));

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    public function export(Request $request): Response
    {
        $csv = $this->inventoryService->exportCsv($request->all());

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="inventory-stockroom.csv"',
        ]);
    }
}
