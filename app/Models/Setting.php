<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Lee un setting como entero. Falla si la clave no existe o el valor no es numérico.
     */
    public static function integer(string $key): int
    {
        $row = static::query()->where('key', $key)->first();

        if ($row === null) {
            throw new RuntimeException("Falta el setting «{$key}».");
        }

        if (! is_numeric($row->value)) {
            throw new RuntimeException("El setting «{$key}» no es un entero válido.");
        }

        return (int) $row->value;
    }
}
