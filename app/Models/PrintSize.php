<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class PrintSize extends Model
{
    protected $fillable = ['code', 'surcharge', 'allowed_front', 'allowed_back', 'allowed_sleeve', 'width_cm', 'height_cm'];

    protected function casts(): array
    {
        return [
            'surcharge' => 'integer',
            'allowed_front' => 'boolean',
            'allowed_back' => 'boolean',
            'allowed_sleeve' => 'boolean',
            'width_cm' => 'integer',
            'height_cm' => 'integer',
        ];
    }

    /**
     * Píxeles mínimos [ancho, alto] para imprimir este tamaño a la densidad dada.
     * Falla cerrado: sin medidas no se puede validar la resolución.
     *
     * @return array{0: int, 1: int}
     */
    public function minPixels(int $dpi): array
    {
        if ($this->width_cm === null || $this->height_cm === null) {
            throw new RuntimeException("El tamaño de estampa {$this->code} no tiene medidas definidas.");
        }

        return [
            (int) round($this->width_cm / 2.54 * $dpi),
            (int) round($this->height_cm / 2.54 * $dpi),
        ];
    }
}
