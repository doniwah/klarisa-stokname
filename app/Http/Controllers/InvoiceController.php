<?php

namespace App\Http\Controllers;

use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function __construct(
        protected InvoiceService $invoiceService
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->invoiceService->getAll($request->all()),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $invoice = $this->invoiceService->getById($id);

        if (! $invoice) {
            return response()->json(['success' => false, 'message' => 'Invoice tidak ditemukan.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $invoice,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => 'required|integer|exists:clients,id',
            'issue_date' => 'required|date',
            'due_date' => 'required|date',
            'lines' => 'required|array|min:1',
            'lines.*.itemId' => 'required|integer|exists:items,id',
            'lines.*.name' => 'required|string',
            'lines.*.quantity' => 'required|integer|min:1',
            'lines.*.price' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $invoice = $this->invoiceService->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Invoice berhasil dibuat.',
            'data' => $invoice,
        ], 201);
    }

    public function markPaid(int $id): JsonResponse
    {
        $invoice = $this->invoiceService->markAsPaid($id);

        return response()->json([
            'success' => true,
            'message' => 'Invoice berhasil ditandai Lunas.',
            'data' => $invoice,
        ]);
    }
}
