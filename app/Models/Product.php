<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'supplier_id',
        'code',
        'name',
        'unit',
        'stock',
        'minimum_stock',
        'location',
        'price',
        'sell_price',
        'image',
        'description',
        'is_active',
    ];

    protected $casts = [
        'price'      => 'decimal:2',
        'sell_price' => 'decimal:2',
        'is_active'  => 'boolean',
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

    public function stockLocations(): HasMany
    {
        return $this->hasMany(StockLocation::class);
    }

    public function returnDetails(): HasMany
    {
        return $this->hasMany(ProductReturnDetail::class);
    }

    /**
     * Total stok di semua gudang & rak.
     */
    public function totalStock(): int
    {
        if ($this->relationLoaded('stockLocations')) {
            return (int) $this->stockLocations->sum('quantity');
        }

        return (int) $this->stockLocations()->sum('quantity');
    }

    /**
     * Stok di lokasi tertentu (warehouse + rack).
     */
    public function stockAt(int $warehouseId, int $rackId): int
    {
        return (int) $this->stockLocations()
            ->where('warehouse_id', $warehouseId)
            ->where('rack_id', $rackId)
            ->value('quantity') ?? 0;
    }

    public function getStatusAttribute(): string
    {
        $total = $this->totalStock();

        if ($total <= 0) {
            return 'habis';
        }

        if ($total <= $this->minimum_stock) {
            return 'menipis';
        }

        return 'aman';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'habis'   => '🔴 Stok Habis',
            'menipis' => '🟡 Stok Menipis',
            default   => '🟢 Aman',
        };
    }
}
