<?php

namespace App\Exceptions;

use RuntimeException;

class MercadoPagoNotConfiguredException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Mercado Pago no está configurado.');
    }
}
