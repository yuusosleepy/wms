<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OutgoingGood extends Model
{
    protected $fillable = [
        'transaction_code',
        'date',
        'customer_id',
        'destination',
        'receiver',
        'user_id',
        'description',
        'status',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(
            OutgoingDetail::class,
            'outgoing_id'
        );
    }
}
