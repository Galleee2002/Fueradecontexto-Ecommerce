<?php

namespace App\Services;

use App\Events\VariantBackInStock;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function set(ProductVariant $variant, int $stock): void
    {
        DB::transaction(function () use ($variant, $stock): void {
            $previous = $variant->stock;
            $variant->update(['stock' => $stock]);

            if ($previous === 0 && $stock > 0) {
                $variantId = $variant->id;
                DB::afterCommit(fn () => VariantBackInStock::dispatch($variantId));
            }
        });
    }

    /**
     * Descuenta el stock del pedido bajo lock. Si alguna línea no alcanza, no descuenta nada.
     */
    public function tryDecrementForOrder(Order $order): bool
    {
        $order->loadMissing('items');

        // Una misma variante puede repetirse en varias líneas (p. ej. con estampas distintas).
        $quantities = $order->items
            ->groupBy('product_variant_id')
            ->map(fn ($items) => (int) $items->sum('quantity'));

        $variants = ProductVariant::query()
            ->whereIn('id', $quantities->keys()->all())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($quantities as $variantId => $quantity) {
            $variant = $variants->get($variantId);

            if ($variant === null || $variant->stock < $quantity) {
                return false;
            }
        }

        foreach ($quantities as $variantId => $quantity) {
            $variants->get($variantId)->decrement('stock', $quantity);
        }

        return true;
    }
}
