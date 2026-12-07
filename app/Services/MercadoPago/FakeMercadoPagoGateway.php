<?php

namespace App\Services\MercadoPago;

use App\Contracts\MercadoPagoGateway;
use App\Data\MercadoPagoPayment;
use App\Models\Order;
use Throwable;

/**
 * Gateway de prueba. No sale a la red. Los feature tests lo bindean en el container.
 */
class FakeMercadoPagoGateway implements MercadoPagoGateway
{
    public string $checkoutUrl = 'https://www.mercadopago.com.ar/checkout/v1/redirect?pref_id=fake';

    public ?Throwable $createError = null;

    public ?MercadoPagoPayment $payment = null;

    /** @var array<string, MercadoPagoPayment> */
    public array $paymentsById = [];

    public function createPreference(Order $order): string
    {
        if ($this->createError !== null) {
            throw $this->createError;
        }

        return $this->checkoutUrl.'&external_reference='.$order->public_token;
    }

    public function fetchPayment(string $id): MercadoPagoPayment
    {
        if (isset($this->paymentsById[$id])) {
            return $this->paymentsById[$id];
        }

        if ($this->payment !== null) {
            return $this->payment;
        }

        return new MercadoPagoPayment(
            id: $id,
            status: 'approved',
            transactionAmount: 0,
            externalReference: null,
        );
    }
}
