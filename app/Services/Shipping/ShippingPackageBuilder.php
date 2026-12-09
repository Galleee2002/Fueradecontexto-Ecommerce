<?php

namespace App\Services\Shipping;

use App\Exceptions\MiCorreoException;
use App\Exceptions\ShippingDataMissingException;
use App\Models\ProductVariant;
use App\Services\Shipping\Packaging\PackagingStrategy;

/**
 * Arma el paquete único (peso y medidas) a partir de variantes y cantidades.
 * Lo usan la cotización y la importación de envíos.
 */
class ShippingPackageBuilder
{
    public function __construct(private PackagingStrategy $packaging) {}

    /**
     * @param  array<int, array{variant_id: int|string, quantity: int|string}>  $items
     * @return array{weight: int, height: int, width: int, length: int}
     *
     * @throws ShippingDataMissingException si algún producto no tiene peso o medidas
     */
    public function build(array $items): array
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

        return $this->packaging->pack($packable);
    }
}
