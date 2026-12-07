<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class MercadoPagoPreferenceException extends RuntimeException
{
    public function __construct(string $message = 'No se pudo crear la preferencia de pago.', ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
