<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'public_token',
        'status',
        'subtotal',
        'shipping_cost',
        'total',
        'first_name',
        'last_name',
        'email',
        'phone',
        'shipping_method',
        'postal_code',
        'province',
        'city',
        'street',
        'street_number',
        'apartment',
        'notes',
        'branch_id',
        'branch_name',
        'mp_payment_id',
        'needs_review',
        'internal_note',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'integer',
            'shipping_cost' => 'integer',
            'total' => 'integer',
            'needs_review' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customerName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
