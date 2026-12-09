<?php

namespace App\Services;

use App\Contracts\MercadoPagoGateway;
use App\Enums\OrderStatus;
use App\Enums\PrintZone;
use App\Exceptions\MercadoPagoNotConfiguredException;
use App\Exceptions\MercadoPagoPreferenceException;
use App\Models\DesignImage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemPrint;
use App\Models\PrintSize;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private PricingService $pricing,
        private OrderStatusService $orderStatuses,
        private MercadoPagoGateway $mercadoPago,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{checkout_url: string, public_token: string}
     */
    public function checkout(array $payload): array
    {
        $this->assertMercadoPagoConfigured();

        $items = array_values($payload['items']);
        $shippingInput = $payload['shipping'];
        $quote = $this->pricing->quote($items, [
            'postal_code' => $shippingInput['postal_code'],
            'method' => $shippingInput['method'],
            'province' => $shippingInput['province'] ?? null,
            'branch_id' => $shippingInput['branch_id'] ?? null,
        ]);

        $order = $this->createPendingOrder($payload, $items, $quote);

        return $this->createPreferenceOrCancel($order);
    }

    /**
     * @return array{checkout_url: string, public_token: string}
     */
    public function retry(Order $order): array
    {
        $this->assertMercadoPagoConfigured();

        if ($order->status !== OrderStatus::PendingPayment) {
            throw ValidationException::withMessages([
                'token' => 'Este pedido ya no admite un nuevo intento de pago.',
            ]);
        }

        return $this->createPreferenceOrCancel($order, cancelOnFailure: false);
    }

    /**
     * @return array{checkout_url: string, public_token: string}
     */
    private function createPreferenceOrCancel(Order $order, bool $cancelOnFailure = true): array
    {
        try {
            $checkoutUrl = $this->mercadoPago->createPreference($order);
        } catch (MercadoPagoNotConfiguredException $e) {
            throw $e;
        } catch (MercadoPagoPreferenceException $e) {
            if ($cancelOnFailure && $order->status === OrderStatus::PendingPayment) {
                $this->orderStatuses->transition($order, OrderStatus::Cancelled);
            }

            throw $e;
        } catch (\Throwable $e) {
            if ($cancelOnFailure && $order->status === OrderStatus::PendingPayment) {
                $this->orderStatuses->transition($order, OrderStatus::Cancelled);
            }

            throw new MercadoPagoPreferenceException(previous: $e);
        }

        return [
            'checkout_url' => $checkoutUrl,
            'public_token' => $order->public_token,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, array<string, mixed>>  $items
     * @param  array{
     *     subtotal: int,
     *     shipping_cost: int,
     *     total: int,
     *     items: list<array{variant_id: int, quantity: int, unit_price: int, line_total: int}>
     * }  $quote
     */
    private function createPendingOrder(array $payload, array $items, array $quote): Order
    {
        return DB::transaction(function () use ($payload, $items, $quote) {
            $shipping = $payload['shipping'];
            $method = $shipping['method'];

            $order = new Order;
            $order->forceFill([
                'public_token' => (string) Str::uuid(),
                'status' => OrderStatus::PendingPayment,
                'subtotal' => $quote['subtotal'],
                'shipping_cost' => $quote['shipping_cost'],
                'total' => $quote['total'],
                'first_name' => $payload['first_name'],
                'last_name' => $payload['last_name'],
                'email' => strtolower($payload['email']),
                'phone' => $payload['phone'],
                'shipping_method' => $method,
                'postal_code' => $shipping['postal_code'],
                'province' => $method === 'domicilio' ? ($shipping['province'] ?? null) : null,
                'city' => $method === 'domicilio' ? ($shipping['city'] ?? null) : null,
                'street' => $method === 'domicilio' ? ($shipping['street'] ?? null) : null,
                'street_number' => $method === 'domicilio' ? ($shipping['street_number'] ?? null) : null,
                'apartment' => $method === 'domicilio' ? ($shipping['apartment'] ?? null) : null,
                'floor' => $method === 'domicilio' ? ($shipping['floor'] ?? null) : null,
                'notes' => $method === 'domicilio' ? ($shipping['notes'] ?? null) : null,
                'branch_id' => $method === 'sucursal' ? ($shipping['branch_id'] ?? null) : null,
                'branch_name' => $method === 'sucursal' ? ($shipping['branch_name'] ?? null) : null,
                'needs_review' => false,
            ]);
            $order->save();

            $variants = ProductVariant::query()
                ->with('product')
                ->whereIn('id', array_column($quote['items'], 'variant_id'))
                ->get()
                ->keyBy('id');

            $printSizeCodes = [];
            foreach ($items as $item) {
                foreach ($item['prints'] ?? [] as $print) {
                    $printSizeCodes[] = $print['print_size_code'];
                }
            }
            $printSizes = PrintSize::query()
                ->whereIn('code', array_values(array_unique($printSizeCodes)))
                ->get()
                ->keyBy('code');

            $imageIds = [];
            foreach ($items as $item) {
                foreach ($item['prints'] ?? [] as $print) {
                    $imageIds[] = $print['design_image_id'];
                }
            }
            $imageIds = array_values(array_unique($imageIds));

            if ($imageIds !== []) {
                $images = DesignImage::query()
                    ->whereIn('id', $imageIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($imageIds as $imageId) {
                    $image = $images->get($imageId);
                    if (
                        $image === null
                        || $image->expires_at === null
                        || $image->expires_at->isPast()
                    ) {
                        throw ValidationException::withMessages([
                            'items' => 'Una de las imágenes de estampa ya no está disponible.',
                        ]);
                    }
                }

                DesignImage::query()
                    ->whereIn('id', $imageIds)
                    ->update(['expires_at' => null]);
            }

            foreach (array_values($items) as $index => $item) {
                $priced = $quote['items'][$index];
                $variant = $variants->get($priced['variant_id']);

                $orderItem = OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_variant_id' => $variant->id,
                    'name' => $variant->product->name,
                    'size' => $variant->size,
                    'color' => $variant->color,
                    'unit_price' => $priced['unit_price'],
                    'quantity' => $priced['quantity'],
                ]);

                foreach (array_values($item['prints'] ?? []) as $print) {
                    $zone = PrintZone::from($print['zone']);
                    $size = $printSizes->get($print['print_size_code']);

                    OrderItemPrint::query()->create([
                        'order_item_id' => $orderItem->id,
                        'print_size_id' => $size->id,
                        'design_image_id' => $print['design_image_id'],
                        'zone' => $zone,
                        'side' => $zone->side(),
                        'placement' => $print['placement'] ?? null,
                    ]);
                }
            }

            return $order->fresh(['items']);
        });
    }

    private function assertMercadoPagoConfigured(): void
    {
        if ((string) config('services.mercadopago.access_token') === '') {
            throw new MercadoPagoNotConfiguredException;
        }
    }
}
