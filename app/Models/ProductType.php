<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductType extends Model
{
    protected $fillable = [
        'code', 'name', 'base_price', 'customizable', 'allows_multiple_prints', 'print_flat_surcharge',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'integer',
            'customizable' => 'boolean',
            'allows_multiple_prints' => 'boolean',
            'print_flat_surcharge' => 'integer',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
