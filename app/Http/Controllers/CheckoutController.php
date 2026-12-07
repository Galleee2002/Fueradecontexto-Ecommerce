<?php

namespace App\Http\Controllers;

use App\Exceptions\MercadoPagoNotConfiguredException;
use App\Exceptions\MercadoPagoPreferenceException;
use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function store(CheckoutRequest $request, CheckoutService $checkout): JsonResponse
    {
        try {
            $result = $checkout->checkout($request->validated());
        } catch (MercadoPagoNotConfiguredException) {
            return response()->json([
                'message' => 'El pago no está disponible por ahora. Intentá de nuevo más tarde.',
            ], 503);
        } catch (MercadoPagoPreferenceException) {
            return response()->json([
                'message' => 'No pudimos iniciar el pago. Intentá de nuevo en unos minutos.',
            ], 502);
        }

        return response()->json($result, 201);
    }

    public function retry(string $publicToken, CheckoutService $checkout): JsonResponse
    {
        $order = Order::query()->where('public_token', $publicToken)->firstOrFail();

        try {
            $result = $checkout->retry($order);
        } catch (MercadoPagoNotConfiguredException) {
            return response()->json([
                'message' => 'El pago no está disponible por ahora. Intentá de nuevo más tarde.',
            ], 503);
        } catch (MercadoPagoPreferenceException) {
            return response()->json([
                'message' => 'No pudimos iniciar el pago. Intentá de nuevo en unos minutos.',
            ], 502);
        }

        return response()->json($result, 201);
    }

    public function approved(Request $request): Response
    {
        return $this->returnPage($request, 'Checkout/Approved');
    }

    public function pending(Request $request): Response
    {
        return $this->returnPage($request, 'Checkout/Pending');
    }

    public function error(Request $request): Response
    {
        return $this->returnPage($request, 'Checkout/Error');
    }

    private function returnPage(Request $request, string $page): Response
    {
        $token = (string) $request->query('token', '');
        $order = Order::query()->where('public_token', $token)->firstOrFail();

        return Inertia::render($page, [
            'order' => [
                'publicToken' => $order->public_token,
                'status' => $order->status->value,
                'needsReview' => $order->needs_review,
                'total' => $order->total,
                'email' => $order->email,
            ],
        ]);
    }
}
