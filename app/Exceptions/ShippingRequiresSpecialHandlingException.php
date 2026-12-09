<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * El carrito no entra en un paquete estándar (alguna medida supera el máximo): requiere un envío especial.
 */
class ShippingRequiresSpecialHandlingException extends RuntimeException
{
    public function __construct(string $message = 'Tu carrito es demasiado grande para un envío estándar. Contactanos para coordinar el envío.')
    {
        parent::__construct($message);
    }
}
