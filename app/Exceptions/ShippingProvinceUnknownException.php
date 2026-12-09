<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * No se pudo determinar la provincia del destino (CP numérico y sin provincia informada).
 */
class ShippingProvinceUnknownException extends RuntimeException
{
    public function __construct(string $message = 'No pudimos determinar la provincia para buscar sucursales. Indicá la provincia.')
    {
        parent::__construct($message);
    }
}
