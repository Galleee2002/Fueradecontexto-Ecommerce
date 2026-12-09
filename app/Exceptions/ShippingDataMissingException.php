<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Un producto del carrito no tiene peso o medidas cargadas, así que no se puede cotizar el envío.
 */
class ShippingDataMissingException extends RuntimeException
{
    /**
     * @param  list<string>  $productNames
     */
    public static function forProducts(array $productNames): self
    {
        $names = implode(', ', array_unique($productNames));

        return new self("No podemos cotizar el envío: faltan el peso o las medidas de {$names}.");
    }
}
