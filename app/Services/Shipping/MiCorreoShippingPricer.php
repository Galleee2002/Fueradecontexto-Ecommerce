<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingPricer;
use App\Exceptions\MiCorreoException;
use App\Models\ProductVariant;
use App\Services\MiCorreo\MiCorreoClient;

/**
 * Cotiza con MiCorreo. Solo se usa con SHIPPING_DRIVER=micorreo.
 * Peso = suma de weight_grams × cantidad; paquete = la prenda de mayor superficie, largo 1 cm (propuesta).
 */
class MiCorreoShippingPricer implements ShippingPricer
{
    public function __construct(private MiCorreoClient $client) {}

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function price(string $postalCode, string $method, array $items): int
    {
        $variants = ProductVariant::query()
            ->with('product')
            ->whereIn('id', array_column($items, 'variant_id'))
            ->get()
            ->keyBy('id');

        $weight = 0;
        $width = 1;
        $height = 1;
        $bestArea = 0;

        foreach ($items as $item) {
            $product = $variants->get($item['variant_id'])?->product;

            if ($product === null || ! $product->weight_grams || ! $product->width_cm || ! $product->height_cm) {
                throw new MiCorreoException;
            }

            $weight += $product->weight_grams * (int) $item['quantity'];

            if ($product->width_cm * $product->height_cm > $bestArea) {
                $bestArea = $product->width_cm * $product->height_cm;
                $width = $product->width_cm;
                $height = $product->height_cm;
            }
        }

        $type = $method === 'sucursal' ? 'S' : 'D';
        $response = $this->client->rates($postalCode, $type, $weight, $height, $width, 1);

        foreach ($response['rates'] ?? [] as $rate) {
            if (($rate['deliveredType'] ?? $type) === $type && is_numeric($rate['price'] ?? null)) {
                return (int) ceil((float) $rate['price']);
            }
        }

        throw new MiCorreoException;
    }
}
