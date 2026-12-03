<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'product_type_id', 'name', 'description', 'active',
        'weight_grams', 'width_cm', 'height_cm',
    ];

    protected function casts(): array
    {
        return [
            'product_type_id' => 'integer',
            'active' => 'boolean',
            'weight_grams' => 'integer',
            'width_cm' => 'integer',
            'height_cm' => 'integer',
        ];
    }

    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * Productos sin ninguna variante con stock.
     */
    public function scopeWithoutStock(Builder $query): void
    {
        $query->whereDoesntHave('variants', fn (Builder $q) => $q->where('stock', '>', 0));
    }
}
