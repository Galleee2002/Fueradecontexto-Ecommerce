<?php

namespace App\Services\MercadoPago;

use App\Contracts\MercadoPagoGateway;
use App\Data\MercadoPagoPayment;
use App\Exceptions\MercadoPagoNotConfiguredException;
use App\Exceptions\MercadoPagoPreferenceException;
use App\Models\Order;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\MercadoPagoConfig;
use Throwable;

class SdkMercadoPagoGateway implements MercadoPagoGateway
{
    public function createPreference(Order $order): string
    {
        $this->configure();

        $order->loadMissing('items');

        $items = [];
        foreach ($order->items as $item) {
            $items[] = [
                'id' => (string) $item->product_variant_id,
                'title' => $item->name.' '.$item->size.' '.$item->color,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'currency_id' => 'ARS',
            ];
        }

        if ($order->shipping_cost > 0) {
            $items[] = [
                'id' => 'shipping',
                'title' => 'Envío',
                'quantity' => 1,
                'unit_price' => $order->shipping_cost,
                'currency_id' => 'ARS',
            ];
        }

        $token = $order->public_token;
        $request = [
            'external_reference' => $token,
            'notification_url' => url('/webhooks/mercadopago'),
            'auto_return' => 'approved',
            'back_urls' => [
                'success' => route('checkout.approved', ['token' => $token]),
                'pending' => route('checkout.pending', ['token' => $token]),
                'failure' => route('checkout.error', ['token' => $token]),
            ],
            'items' => $items,
            'payer' => [
                'name' => $order->first_name,
                'surname' => $order->last_name,
                'email' => $order->email,
            ],
        ];

        try {
            $preference = (new PreferenceClient)->create($request);
        } catch (MPApiException $e) {
            throw new MercadoPagoPreferenceException('Mercado Pago rechazó la preferencia.', $e);
        } catch (Throwable $e) {
            throw new MercadoPagoPreferenceException(previous: $e);
        }

        $url = $preference->init_point ?: $preference->sandbox_init_point;

        if (! is_string($url) || $url === '') {
            throw new MercadoPagoPreferenceException('Mercado Pago no devolvió URL de checkout.');
        }

        return $url;
    }

    public function fetchPayment(string $id): MercadoPagoPayment
    {
        $this->configure();

        try {
            $payment = (new PaymentClient)->get((int) $id);
        } catch (MPApiException $e) {
            throw new MercadoPagoPreferenceException('No se pudo consultar el pago en Mercado Pago.', $e);
        } catch (Throwable $e) {
            throw new MercadoPagoPreferenceException('No se pudo consultar el pago en Mercado Pago.', $e);
        }

        $amount = $payment->transaction_amount ?? 0;

        return new MercadoPagoPayment(
            id: (string) $payment->id,
            status: (string) ($payment->status ?? ''),
            transactionAmount: (int) round((float) $amount),
            externalReference: isset($payment->external_reference)
                ? (string) $payment->external_reference
                : null,
        );
    }

    private function configure(): void
    {
        $token = (string) config('services.mercadopago.access_token');

        if ($token === '') {
            throw new MercadoPagoNotConfiguredException;
        }

        MercadoPagoConfig::setAccessToken($token);
    }
}
