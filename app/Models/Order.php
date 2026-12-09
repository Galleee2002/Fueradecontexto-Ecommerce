<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /**
     * Campos de sistema (token, montos, estado, MP) se setean con forceFill.
     *
     * @var list<string>
     */
    protected $fillable = [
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
        'floor',
        'notes',
        'branch_id',
        'branch_name',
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
