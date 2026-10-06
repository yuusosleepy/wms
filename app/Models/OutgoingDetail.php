<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutgoingDetail extends Model
{
    protected $fillable = [
        'outgoing_id', 'product_id', 'quantity', 'notes'
    ];

    public function outgoing(): BelongsTo
    {
        return $this->belongsTo(OutgoingGood::class, 'outgoing_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
