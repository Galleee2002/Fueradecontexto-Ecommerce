<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintSize extends Model
{
    protected $fillable = ['code', 'surcharge', 'allowed_front', 'allowed_back', 'allowed_sleeve'];

    protected function casts(): array
    {
        return [
            'surcharge' => 'integer',
            'allowed_front' => 'boolean',
            'allowed_back' => 'boolean',
            'allowed_sleeve' => 'boolean',
        ];
    }
}
