<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_variant_id',
        'name',
        'size',
        'color',
        'unit_price',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'product_variant_id' => 'integer',
            'unit_price' => 'integer',
            'quantity' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function prints(): HasMany
    {
        return $this->hasMany(OrderItemPrint::class);
    }
}
