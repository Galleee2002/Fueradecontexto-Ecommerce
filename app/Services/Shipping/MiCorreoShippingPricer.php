<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingPricer;
use App\Exceptions\MiCorreoException;
use App\Exceptions\ShippingDataMissingException;
use App\Models\ProductVariant;
use App\Services\MiCorreo\MiCorreoClient;
use App\Services\Shipping\Packaging\PackagingStrategy;

/**
 * Cotiza con MiCorreo. Solo se usa con SHIPPING_DRIVER=micorreo.
 * El paquete lo arma la PackagingStrategy activa (config services.shipping.packaging).
 */
class MiCorreoShippingPricer implements ShippingPricer
{
    public function __construct(
        private MiCorreoClient $client,
        private PackagingStrategy $packaging,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $items
     *
     * @throws ShippingDataMissingException si algún producto no tiene peso o medidas
     */
    public function price(string $postalCode, string $method, array $items): int
    {
        $variants = ProductVariant::query()
            ->with('product')
            ->whereIn('id', array_column($items, 'variant_id'))
            ->get()
            ->keyBy('id');

        $packable = [];
        $missing = [];

        foreach ($items as $item) {
            $product = $variants->get($item['variant_id'])?->product;

            if ($product === null) {
                throw new MiCorreoException;
            }

            if (! $product->weight_grams || ! $product->width_cm || ! $product->height_cm || ! $product->length_cm) {
                $missing[] = $product->name;

                continue;
            }

            $packable[] = [
                'weight_grams' => $product->weight_grams,
                'width_cm' => $product->width_cm,
                'height_cm' => $product->height_cm,
                'length_cm' => $product->length_cm,
                'quantity' => (int) $item['quantity'],
            ];
        }

        if ($missing !== []) {
            throw ShippingDataMissingException::forProducts($missing);
        }

        $package = $this->packaging->pack($packable);

        $type = $method === 'sucursal' ? 'S' : 'D';
        $response = $this->client->rates(
            $postalCode, $type, $package['weight'], $package['height'], $package['width'], $package['length'],
        );

        foreach ($response['rates'] ?? [] as $rate) {
            if (($rate['deliveredType'] ?? $type) === $type && is_numeric($rate['price'] ?? null)) {
                return (int) ceil((float) $rate['price']);
            }
        }

        throw new MiCorreoException;
    }
}
