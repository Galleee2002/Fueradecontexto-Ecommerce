<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderStatusTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderNoteRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderStatusService;
use App\Support\ProvinciasCorreo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = $request->integer('per_page', 15);

        if ($perPage < 10 || $perPage > 50) {
            throw ValidationException::withMessages([
                'per_page' => 'El valor de per_page debe estar entre 10 y 50.',
            ]);
        }

        $orders = Order::query()
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->through(fn (Order $order) => [
                'id' => $order->id,
                'publicToken' => $order->public_token,
                'status' => $order->status->value,
                'statusLabel' => $order->status->label(),
                'customerName' => $order->customerName(),
                'email' => $order->email,
                'total' => $order->total,
                'createdAt' => $order->created_at?->toIso8601String(),
                'needsReview' => $order->needs_review,
            ]);

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'perPage' => $perPage,
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load([
            'items.prints.printSize',
            'items.prints.designImage',
        ]);

        return Inertia::render('Admin/Orders/Show', [
            'order' => [
                'id' => $order->id,
                'publicToken' => $order->public_token,
                'status' => $order->status->value,
                'statusLabel' => $order->status->label(),
                'subtotal' => $order->subtotal,
                'shippingCost' => $order->shipping_cost,
                'total' => $order->total,
                'firstName' => $order->first_name,
                'lastName' => $order->last_name,
                'email' => $order->email,
                'phone' => $order->phone,
                'shippingMethod' => $order->shipping_method,
                'postalCode' => $order->postal_code,
                'province' => $order->province,
                'provinceName' => $order->province !== null
                    ? (ProvinciasCorreo::tryFrom($order->province)?->label() ?? $order->province)
                    : null,
                'city' => $order->city,
                'street' => $order->street,
                'streetNumber' => $order->street_number,
                'apartment' => $order->apartment,
                'notes' => $order->notes,
                'branchId' => $order->branch_id,
                'branchName' => $order->branch_name,
                'mpPaymentId' => $order->mp_payment_id,
                'needsReview' => $order->needs_review,
                'internalNote' => $order->internal_note,
                'createdAt' => $order->created_at?->toIso8601String(),
                'allowedTransitions' => array_map(
                    fn (OrderStatus $status) => [
                        'status' => $status->value,
                        'label' => $status->label(),
                    ],
                    $order->status->adminAllowedTransitions(),
                ),
                'items' => $order->items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'size' => $item->size,
                    'color' => $item->color,
                    'unitPrice' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'prints' => $item->prints->map(function ($print) {
                        $image = $print->designImage;

                        return [
                            'id' => $print->id,
                            'zone' => $print->zone->value,
                            'side' => $print->side,
                            'placement' => $print->placement,
                            'printSizeCode' => $print->printSize?->code,
                            'designImageId' => $print->design_image_id,
                            'url' => $image->url(),
                            'widthPx' => $image->width_px,
                            'heightPx' => $image->height_px,
                        ];
                    }),
                ]),
            ],
        ]);
    }

    public function updateStatus(
        UpdateOrderStatusRequest $request,
        Order $order,
        OrderStatusService $statuses,
    ): RedirectResponse {
        $to = OrderStatus::from($request->validated('status'));

        if (! in_array($to, $order->status->adminAllowedTransitions(), true)) {
            throw ValidationException::withMessages([
                'status' => 'Esa transición no está permitida desde el panel.',
            ]);
        }

        try {
            $statuses->transition($order, $to);
        } catch (InvalidOrderStatusTransition $e) {
            throw ValidationException::withMessages([
                'status' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Estado actualizado.');
    }

    public function updateNote(UpdateOrderNoteRequest $request, Order $order): RedirectResponse
    {
        $order->update([
            'internal_note' => $request->validated('internal_note'),
        ]);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Nota guardada.');
    }
}
