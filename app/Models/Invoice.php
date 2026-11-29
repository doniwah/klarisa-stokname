<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'client_id',
        'total',
        'status',
        'issue_date',
        'due_date',
        'lines',
        'notes',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'issue_date' => 'date',
        'due_date' => 'date',
        'lines' => 'array',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
