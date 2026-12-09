<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = $request->integer('per_page', 15);

        if ($perPage < 10 || $perPage > 50) {
            throw ValidationException::withMessages([
                'per_page' => 'El valor de per_page debe estar entre 10 y 50.',
            ]);
        }

        $products = Product::query()
            ->with('productType')
            ->withSum('variants as stock_total', 'stock')
            ->orderBy('name')
            ->paginate($perPage)
            ->through(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'typeName' => $product->productType->name,
                'active' => $product->active,
                'stockTotal' => (int) ($product->stock_total ?? 0),
            ]);

        return Inertia::render('Admin/Products/Index', [
            'products' => $products,
            'perPage' => $perPage,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Products/Form', [
            'product' => null,
            'variants' => [],
            'productTypes' => $this->productTypesPayload(),
            'sizes' => ProductVariant::SIZES,
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = Product::query()->create($request->validated());

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Producto creado.');
    }

    public function edit(Product $product): Response
    {
        $product->load(['variants' => fn ($q) => $q->orderBy('size')->orderBy('color')]);

        return Inertia::render('Admin/Products/Form', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'active' => $product->active,
                'productTypeId' => $product->product_type_id,
                'weightGrams' => $product->weight_grams,
                'widthCm' => $product->width_cm,
                'heightCm' => $product->height_cm,
                'lengthCm' => $product->length_cm,
            ],
            'variants' => $product->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'size' => $variant->size,
                'color' => $variant->color,
                'stock' => $variant->stock,
            ])->values()->all(),
            'productTypes' => $this->productTypesPayload(),
            'sizes' => ProductVariant::SIZES,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Producto actualizado.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->isReferencedByOrders()) {
            $product->update(['active' => false]);

            return redirect()
                ->route('admin.products.index')
                ->with('desactivado', 'El producto tiene pedidos asociados y se desactivó.');
        }

        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Producto eliminado.');
    }

    /**
     * @return list<array{id: int, code: string, name: string}>
     */
    private function productTypesPayload(): array
    {
        return ProductType::query()
            ->orderBy('id')
            ->get(['id', 'code', 'name'])
            ->map(fn (ProductType $type) => [
                'id' => $type->id,
                'code' => $type->code,
                'name' => $type->name,
            ])
            ->values()
            ->all();
    }
}
