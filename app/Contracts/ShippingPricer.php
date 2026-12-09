<?php

namespace App\Contracts;

use App\Data\ShippingOption;
use App\Support\ProvinciasCorreo;

/**
 * Cotiza las opciones de envío disponibles. B5 lo implementa con Correo Argentino.
 */
interface ShippingPricer
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return list<ShippingOption>
     */
    public function quote(string $postalCode, array $items, ?ProvinciasCorreo $province = null): array;
}
