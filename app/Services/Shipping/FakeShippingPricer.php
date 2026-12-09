<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingPricer;
use App\Data\ShippingBranch;
use App\Data\ShippingOption;
use App\Support\ProvinciasCorreo;

/**
 * Tarifa fija hasta B5. Solo se usa con SHIPPING_DRIVER=fake.
 */
class FakeShippingPricer implements ShippingPricer
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return list<ShippingOption>
     */
    public function quote(string $postalCode, array $items, ?ProvinciasCorreo $province = null): array
    {
        $price = (int) config('services.shipping.fake_price');

        return [
            new ShippingOption('domicilio', $price, 4, 7),
            new ShippingOption('sucursal', $price, 4, 7, [
                new ShippingBranch('S1', 'Sucursal Centro', 'Av. Falsa 123'),
            ]),
        ];
    }
}
