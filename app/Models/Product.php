<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'supplier_id', 'code', 'name', 'unit',
        'stock', 'minimum_stock', 'location', 'price',
        'image', 'description', 'is_active'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function incomingDetails(): HasMany
    {
        return $this->hasMany(IncomingDetail::class);
    }

    public function outgoingDetails(): HasMany
    {
        return $this->hasMany(OutgoingDetail::class);
    }

    public function stockOpnameDetails(): HasMany
    {
        return $this->hasMany(StockOpnameDetail::class);
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(Mutation::class);
    }

    public function getStatusAttribute(): string
    {
        if ($this->stock <= 0) {
            return 'habis';
        } elseif ($this->stock <= $this->minimum_stock) {
            return 'menipis';
        }
        return 'aman';
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'habis' => '🔴 Stok Habis',
            'menipis' => '🟡 Stok Menipis',
            default => '🟢 Aman',
        };
    }
}
