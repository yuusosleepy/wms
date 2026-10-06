<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncomingDetail extends Model
{
    protected $fillable = [
        'incoming_id', 'product_id', 'quantity', 'price', 'notes'
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    public function incoming(): BelongsTo
    {
        return $this->belongsTo(IncomingGood::class, 'incoming_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getSubtotalAttribute(): float
    {
        return $this->quantity * $this->price;
    }
}
