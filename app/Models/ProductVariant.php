<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    /** Talles permitidos. Única cubre gorra y cubrecalzado del seeder. */
    public const SIZES = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'Única'];

    protected $fillable = ['product_id', 'size', 'color', 'stock'];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'stock' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isInStock(): bool
    {
        return $this->stock > 0;
    }

    public function isReferencedByOrders(): bool
    {
        return OrderItem::query()->where('product_variant_id', $this->id)->exists();
    }
}
