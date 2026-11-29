<?php

namespace App\Http\Controllers;

use App\Services\ClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function __construct(
        protected ClientService $clientService
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->clientService->getAll($request->all()),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $client = $this->clientService->getById($id);

        if (! $client) {
            return response()->json(['success' => false, 'message' => 'Client tidak ditemukan.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $client,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'nullable|email|max:120',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'item_ids' => 'nullable|array',
            'item_ids.*' => 'integer|exists:items,id',
        ]);

        $client = $this->clientService->createOrUpdate($validated);

        return response()->json([
            'success' => true,
            'message' => 'Client berhasil ditambahkan.',
            'data' => $client,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'nullable|email|max:120',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'item_ids' => 'nullable|array',
            'item_ids.*' => 'integer|exists:items,id',
        ]);

        $client = $this->clientService->createOrUpdate($validated, $id);

        return response()->json([
            'success' => true,
            'message' => 'Data client berhasil diperbarui.',
            'data' => $client,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->clientService->delete($id);

        return response()->json([
            'success' => true,
            'message' => 'Client berhasil dihapus.',
        ]);
    }
}
