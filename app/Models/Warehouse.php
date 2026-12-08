<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = [
        'code',
        'name',
        'address',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function racks(): HasMany
    {
        return $this->hasMany(Rack::class);
    }

    public function stockLocations(): HasMany
    {
        return $this->hasMany(StockLocation::class);
    }

    public function incomingGoods(): HasMany
    {
        return $this->hasMany(IncomingGood::class);
    }

    public function totalStock(): int
    {
        return $this->stockLocations()->sum('quantity');
    }

    public function totalProducts(): int
    {
        return $this->stockLocations()->where('quantity', '>', 0)->distinct('product_id')->count('product_id');
    }
}

