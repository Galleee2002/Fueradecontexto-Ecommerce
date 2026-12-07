<?php

namespace App\Contracts;

/**
 * Cotiza el costo de un método de envío. B5 lo implementa con Correo Argentino.
 */
interface ShippingPricer
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function price(string $postalCode, string $method, array $items): int;
}
