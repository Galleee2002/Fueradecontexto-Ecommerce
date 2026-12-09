<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Falla al hablar con MiCorreo. El mensaje es apto para mostrar: nunca lleva el body crudo de la API.
 */
class MiCorreoException extends RuntimeException
{
    public function __construct(string $message = 'No pudimos calcular el envío. Intentá de nuevo en unos minutos.', ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
