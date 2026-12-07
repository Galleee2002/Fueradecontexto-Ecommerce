<?php

namespace App\Models;

use App\Enums\PrintZone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemPrint extends Model
{
    protected $fillable = [
        'order_item_id',
        'print_size_id',
        'design_image_id',
        'zone',
        'side',
        'placement',
    ];

    protected function casts(): array
    {
        return [
            'order_item_id' => 'integer',
            'print_size_id' => 'integer',
            'zone' => PrintZone::class,
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function printSize(): BelongsTo
    {
        return $this->belongsTo(PrintSize::class);
    }

    public function designImage(): BelongsTo
    {
        return $this->belongsTo(DesignImage::class);
    }
}
