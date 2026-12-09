<?php

namespace App\Services\Shipping;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\MiCorreo\MiCorreoClient;
use RuntimeException;

/**
 * Importa un pedido pagado como envío en MiCorreo (POST /shipping/import).
 */
class ShipmentImporter
{
    public function __construct(
        private MiCorreoClient $client,
        private ShippingPackageBuilder $packages,
    ) {}

    /**
     * @return array<int|string, mixed>
     */
    public function import(Order $order): array
    {
        $order->loadMissing('items');

        $package = $this->packages->build(
            $order->items->map(fn ($item) => [
                'variant_id' => $item->product_variant_id,
                'quantity' => $item->quantity,
            ])->all(),
        );

        $shipping = [
            'deliveryType' => $order->shipping_method === 'sucursal' ? 'S' : 'D',
            'weight' => $package['weight'],
            'height' => $package['height'],
            'length' => $package['length'],
            'width' => $package['width'],
            'declaredValue' => $this->declaredValue($order),
        ];

        if ($order->shipping_method === 'sucursal') {
            $shipping['agency'] = $order->branch_id;
        } else {
            $shipping['address'] = array_filter([
                'streetName' => $order->street,
                'streetNumber' => $order->street_number,
                'apartment' => $order->apartment,
                'floor' => $order->floor,
                'city' => $order->city,
                'provinceCode' => $order->province,
                'postalCode' => $order->postal_code,
            ], fn ($value) => $value !== null && $value !== '');
        }

        return $this->client->importShipment([
            'extOrderId' => $order->public_token,
            'orderNumber' => (string) $order->id,
            'recipient' => [
                'name' => $order->customerName(),
                'email' => $order->email,
                'phone' => $order->phone,
            ],
            'shipping' => $shipping,
        ]);
    }

    private function declaredValue(Order $order): int
    {
        return match (config('services.micorreo.declared_value_mode')) {
            'order' => (int) $order->subtotal,
            'garment' => $this->garmentValue($order),
            default => throw new RuntimeException('MICORREO_DECLARED_VALUE_MODE debe ser "order" o "garment".'),
        };
    }

    /**
     * Suma el precio base actual de cada prenda por cantidad, sin recargos de estampa.
     */
    private function garmentValue(Order $order): int
    {
        $variants = ProductVariant::query()
            ->with('product.productType')
            ->whereIn('id', $order->items->pluck('product_variant_id'))
            ->get()
            ->keyBy('id');

        return (int) $order->items->sum(
            fn ($item) => $variants->get($item->product_variant_id)->product->productType->base_price * $item->quantity,
        );
    }
}
