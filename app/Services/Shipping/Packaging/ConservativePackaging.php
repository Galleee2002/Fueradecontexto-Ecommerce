<?php

namespace App\Services\Shipping\Packaging;

use App\Exceptions\ShippingRequiresSpecialHandlingException;
use InvalidArgumentException;

/**
 * Regla conservadora: peso = suma; ancho y alto = máximos; largo (grosor) = suma, porque las prendas se apilan.
 * Si alguna medida supera MAX_CM o el peso supera MAX_WEIGHT_GRAMS lanza una excepción: nunca recorta.
 */
class ConservativePackaging implements PackagingStrategy
{
    public const MAX_CM = 150;

    public const MAX_WEIGHT_GRAMS = 25000;

    public function pack(array $items): array
    {
        if ($items === []) {
            throw new InvalidArgumentException('No hay ítems para armar el paquete.');
        }

        $weight = 0;
        $width = 0;
        $height = 0;
        $length = 0;

        foreach ($items as $item) {
            $quantity = $item['quantity'];

            $weight += $item['weight_grams'] * $quantity;
            $width = max($width, $item['width_cm']);
            $height = max($height, $item['height_cm']);
            $length += $item['length_cm'] * $quantity;
        }

        if (max($width, $height, $length) > self::MAX_CM) {
            throw new ShippingRequiresSpecialHandlingException;
        }

        if ($weight > self::MAX_WEIGHT_GRAMS) {
            throw new ShippingRequiresSpecialHandlingException(
                'Tu carrito supera el peso máximo para un envío estándar. Contactanos para coordinar el envío.',
            );
        }

        return ['weight' => $weight, 'height' => $height, 'width' => $width, 'length' => $length];
    }
}
