<?php

namespace App\Http\Controllers;

use App\Services\MercadoPago\PaymentWebhookService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use MercadoPago\Exceptions\InvalidWebhookSignatureException;
use MercadoPago\Webhook\WebhookSignatureValidator;

class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentWebhookService $payments): Response
    {
        $secret = (string) config('services.mercadopago.webhook_secret');

        if ($secret === '') {
            return response('Webhook no configurado.', 503);
        }

        $dataId = $this->dataId($request);

        try {
            WebhookSignatureValidator::validate(
                $request->header('x-signature'),
                $request->header('x-request-id'),
                $dataId,
                $secret,
            );
        } catch (InvalidWebhookSignatureException) {
            return response('Firma inválida.', 401);
        }

        if ($dataId !== null && $dataId !== '') {
            $type = (string) ($request->input('type') ?? $request->input('topic') ?? 'payment');

            if (str_contains(strtolower($type), 'payment')) {
                try {
                    $payments->handlePaymentId($dataId);
                } catch (\Throwable $e) {
                    // Sin el mensaje ni la traza: pueden traer datos del pagador.
                    Log::error('Webhook de Mercado Pago falló.', [
                        'payment_id' => $dataId,
                        'exception' => $e::class,
                        'at' => basename($e->getFile()).':'.$e->getLine(),
                    ]);

                    return response('Error al procesar el pago.', 500);
                }
            }
        }

        return response('ok', 200);
    }

    private function dataId(Request $request): ?string
    {
        $fromQuery = $request->query('data.id');
        if (is_string($fromQuery) && $fromQuery !== '') {
            return $fromQuery;
        }

        $fromInput = $request->input('data.id');
        if (is_string($fromInput) && $fromInput !== '') {
            return $fromInput;
        }

        $nested = $request->input('data');
        if (is_array($nested) && isset($nested['id']) && is_scalar($nested['id'])) {
            return (string) $nested['id'];
        }

        return null;
    }
}
