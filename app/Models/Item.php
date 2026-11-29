<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'client_id',
        'name',
        'serial',
        'category',
        'source',
        'date',
        'exit_date',
        'status',
        'icon',
        'stock',
        'photo',
    ];

    protected $appends = [
        'type',
    ];

    public function getTypeAttribute(): ?string
    {
        return $this->serial;
    }

    public function setTypeAttribute(?string $value): void
    {
        $this->attributes['serial'] = $value;
    }

    protected $casts = [
        'stock' => 'integer',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ItemHistory::class)->latest();
    }

    public function stocktakes(): HasMany
    {
        return $this->hasMany(Stocktake::class)->latest();
    }
}
