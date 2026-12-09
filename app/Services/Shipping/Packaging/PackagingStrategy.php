<?php

namespace App\Services\Shipping\Packaging;

/**
 * Convierte los ítems del carrito en un único paquete para cotizar. Cambiar la regla no toca el cliente de MiCorreo.
 */
interface PackagingStrategy
{
    /**
     * @param  list<array{weight_grams: int, width_cm: int, height_cm: int, length_cm: int, quantity: int}>  $items
     * @return array{weight: int, height: int, width: int, length: int}
     *
     * @throws \App\Exceptions\ShippingRequiresSpecialHandlingException si el paquete supera el máximo
     * @throws \InvalidArgumentException si no hay ítems
     */
    public function pack(array $items): array;
}
