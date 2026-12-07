<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductVariantRequest;
use App\Http\Requests\Admin\UpdateProductVariantRequest;
use App\Http\Requests\Admin\UpdateVariantStockRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class VariantController extends Controller
{
    public function store(StoreProductVariantRequest $request, Product $product): RedirectResponse
    {
        $product->variants()->create($request->validated());

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Variante creada.');
    }

    public function update(
        UpdateProductVariantRequest $request,
        Product $product,
        ProductVariant $variant,
    ): RedirectResponse {
        $variant->update($request->validated());

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Variante actualizada.');
    }

    public function destroy(Product $product, ProductVariant $variant): RedirectResponse
    {
        if ($this->variantIsReferencedByOrders($variant)) {
            throw ValidationException::withMessages([
                'variant' => 'La variante tiene pedidos asociados y no se puede borrar.',
            ]);
        }

        $variant->delete();

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Variante eliminada.');
    }

    public function updateStock(
        UpdateVariantStockRequest $request,
        Product $product,
        ProductVariant $variant,
        StockService $stock,
    ): RedirectResponse {
        $stock->set($variant, (int) $request->validated('stock'));

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Stock actualizado.');
    }

    private function variantIsReferencedByOrders(ProductVariant $variant): bool
    {
        if (! Schema::hasTable('order_items')) {
            return false;
        }

        return DB::table('order_items')
            ->where('product_variant_id', $variant->id)
            ->exists();
    }
}
