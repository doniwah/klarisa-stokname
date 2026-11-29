<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    /**
     * Get all invoices with client information.
     */
    public function getAll(array $filters = []): Collection
    {
        $query = Invoice::with('client')->orderBy('id', 'desc');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['client_id'])) {
            $query->where('client_id', $filters['client_id']);
        }

        return $query->get();
    }

    /**
     * Get single invoice.
     */
    public function getById(int $id): ?Invoice
    {
        return Invoice::with('client')->find($id);
    }

    /**
     * Create a new invoice.
     */
    public function create(array $data): Invoice
    {
        $clientId = $data['client_id'] ?? null;
        if (! $clientId || ! Client::where('id', $clientId)->exists()) {
            throw ValidationException::withMessages([
                'client_id' => ['Client tidak valid atau belum dipilih.'],
            ]);
        }

        return DB::transaction(function () use ($data, $clientId) {
            $invoiceNumber = $data['invoice_number'] ?? $this->generateInvoiceNumber();

            // Calculate total from lines if given, or from total field
            $lines = $data['lines'] ?? [];
            $total = 0;

            if (! empty($lines)) {
                foreach ($lines as $line) {
                    $qty = (int) ($line['quantity'] ?? 1);
                    $price = (float) ($line['price'] ?? 0);
                    $total += $qty * $price;
                }
            } else {
                $total = (float) ($data['total'] ?? 0);
            }

            return Invoice::create([
                'invoice_number' => $invoiceNumber,
                'client_id' => $clientId,
                'total' => $total,
                'status' => $data['status'] ?? 'Belum dibayar',
                'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? now()->addDays(14)->toDateString(),
                'lines' => $lines,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    /**
     * Mark an invoice as paid.
     */
    public function markAsPaid(int $id): Invoice
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->update(['status' => 'Lunas']);

        return $invoice->fresh('client');
    }

    /**
     * Generate sequential invoice number (e.g. INV-2026-0002).
     */
    public function generateInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $lastInvoice = Invoice::where('invoice_number', 'LIKE', "INV-{$year}-%")
            ->orderBy('id', 'desc')
            ->first();

        if ($lastInvoice) {
            $parts = explode('-', $lastInvoice->invoice_number);
            $seq = intval(end($parts)) + 1;
        } else {
            $seq = 1;
        }

        return sprintf('INV-%s-%04d', $year, $seq);
    }
}
