<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutgoingDetail extends Model
{
    protected $fillable = [
        'outgoing_id',
        'product_id',
        'warehouse_id',
        'rack_id',
        'quantity',
        'sell_price',
        'notes',
    ];

    public function outgoing(): BelongsTo
    {
        return $this->belongsTo(
            OutgoingGood::class,
            'outgoing_id'
        );
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function rack(): BelongsTo
    {
        return $this->belongsTo(Rack::class);
    }
}
