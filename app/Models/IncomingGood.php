<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncomingGood extends Model
{
    protected $fillable = [
        'transaction_code',
        'supplier_id',
        'warehouse_id',
        'rack_id',
        'date',
        'user_id',
        'description',
        'status',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function rack(): BelongsTo
    {
        return $this->belongsTo(Rack::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(
            IncomingDetail::class,
            'incoming_id'
        );
    }

    public function getTotalValueAttribute(): float
    {
        return $this->details->sum(
            fn($detail) => $detail->quantity * $detail->price
        );
    }
}
