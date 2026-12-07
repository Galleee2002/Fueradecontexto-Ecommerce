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

        $variantIds = $order->items->pluck('product_variant_id')->unique()->values()->all();

        $variants = ProductVariant::query()
            ->whereIn('id', $variantIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($order->items as $item) {
            $variant = $variants->get($item->product_variant_id);

            if ($variant === null || $variant->stock < $item->quantity) {
                return false;
            }
        }

        foreach ($order->items as $item) {
            $variant = $variants->get($item->product_variant_id);
            $variant->decrement('stock', $item->quantity);
            $variants[$item->product_variant_id] = $variant->fresh();
        }

        return true;
    }
}
