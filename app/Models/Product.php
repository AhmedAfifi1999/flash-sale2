<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price',
        'initial_stock',
        'current_stock',
        'is_flash_sale',
        'flash_sale_starts_at',
        'flash_sale_ends_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_flash_sale' => 'boolean',
        'flash_sale_starts_at' => 'datetime',
        'flash_sale_ends_at' => 'datetime',
    ];

    // العلاقات
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    // Helper Methods
    public function isFlashSaleActive(): bool
    {
        if (!$this->is_flash_sale) {
            return false;
        }

        $now = now();
        return $now->between($this->flash_sale_starts_at, $this->flash_sale_ends_at);
    }

    public function hasStock(int $quantity = 1): bool
    {
        return $this->current_stock >= $quantity;
    }

    public function scopeFlashSale($query)
    {
        return $query->where('is_flash_sale', true)
                    ->where('flash_sale_starts_at', '<=', now())
                    ->where('flash_sale_ends_at', '>=', now());
    }
}
