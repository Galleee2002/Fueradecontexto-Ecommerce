<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingPricer;
use App\Data\ShippingOption;
use App\Support\ProvinciasCorreo;
use RuntimeException;

/**
 * Placeholder hasta B5. Si lo llaman, el umbral de envío gratis no alcanzó y aún no hay proveedor.
 */
class UnavailableShippingPricer implements ShippingPricer
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return list<ShippingOption>
     */
    public function quote(string $postalCode, array $items, ?ProvinciasCorreo $province = null): array
    {
        throw new RuntimeException('La cotización de envío todavía no está disponible.');
    }
}
