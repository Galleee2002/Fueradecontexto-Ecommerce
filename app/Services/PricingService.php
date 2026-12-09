<?php

namespace App\Services;

use App\Contracts\ShippingPricer;
use App\Data\ShippingOption;
use App\Models\PrintSize;
use App\Models\ProductType;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Support\ProvinciasCorreo;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Fuente de verdad del precio. El request nunca aporta montos.
 */
class PricingService
{
    public function __construct(
        private PrintValidator $printValidator,
        private ShippingPricer $shippingPricer,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array{postal_code?: string, method?: string, province?: string, branch_id?: string}|null  $shipping
     * @return array{
     *     subtotal: int,
     *     shipping_cost: int,
     *     total: int,
     *     items: list<array{variant_id: int, quantity: int, unit_price: int, line_total: int}>
     * }
     */
    public function quote(array $items, ?array $shipping = null): array
    {
        $this->assertCartShape($items);

        $variantIds = array_column($items, 'variant_id');
        $variants = ProductVariant::query()
            ->with('product.productType')
            ->whereIn('id', $variantIds)
            ->whereHas('product', fn ($query) => $query->where('active', true))
            ->get()
            ->keyBy('id');

        $priced = [];
        $subtotal = 0;

        foreach (array_values($items) as $index => $item) {
            $variant = $variants->get($item['variant_id']);

            if ($variant === null) {
                throw ValidationException::withMessages([
                    "items.$index.variant_id" => 'La variante elegida no existe.',
                ]);
            }

            $type = $variant->product->productType;
            $prints = array_values($item['prints'] ?? []);

            $printValidator = $this->printValidator->make($type, $prints);

            if ($printValidator->fails()) {
                $messages = [];
                foreach ($printValidator->errors()->messages() as $key => $errors) {
                    $messages["items.$index.$key"] = $errors;
                }

                throw ValidationException::withMessages($messages);
            }

            $unitPrice = $type->base_price + $this->printSurcharge($type, $prints);
            $quantity = (int) $item['quantity'];
            $lineTotal = $unitPrice * $quantity;
            $subtotal += $lineTotal;

            $priced[] = [
                'variant_id' => (int) $item['variant_id'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }

        $shippingCost = $this->resolveShippingCost($subtotal, $items, $shipping);

        return [
            'subtotal' => $subtotal,
            'shipping_cost' => $shippingCost,
            'total' => $subtotal + $shippingCost,
            'items' => $priced,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function assertCartShape(array $items): void
    {
        $validator = ValidatorFacade::make(
            ['items' => $items],
            [
                'items' => ['required', 'array', 'min:1'],
                'items.*.variant_id' => ['required', 'integer', Rule::exists('product_variants', 'id')],
                'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
                'items.*.prints' => ['present', 'array'],
            ],
            [
                'items.required' => 'El carrito está vacío.',
                'items.min' => 'El carrito está vacío.',
                'items.*.variant_id.required' => 'Elegí una variante.',
                'items.*.variant_id.exists' => 'La variante elegida no existe.',
                'items.*.quantity.required' => 'Indicá la cantidad.',
                'items.*.quantity.min' => 'La cantidad mínima es 1.',
                'items.*.quantity.max' => 'La cantidad máxima es 20.',
                'items.*.prints.present' => 'Las estampas tienen un formato inválido.',
                'items.*.prints.array' => 'Las estampas tienen un formato inválido.',
            ],
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $prints
     */
    private function printSurcharge(ProductType $type, array $prints): int
    {
        if ($prints === []) {
            return 0;
        }

        // Gorras y similares: precio con/sin estampa fijo, sin sumar recargos por tamaño.
        if ($type->print_flat_surcharge !== null) {
            return (int) $type->print_flat_surcharge;
        }

        $codes = array_column($prints, 'print_size_code');
        $sizes = PrintSize::query()->whereIn('code', $codes)->get()->keyBy('code');

        $total = 0;
        foreach ($prints as $print) {
            $total += $sizes[$print['print_size_code']]->surcharge;
        }

        return $total;
    }

    /**
     * La sucursal elegida tiene que ser una de las cotizadas para el código postal.
     */
    private function assertBranchQuoted(ShippingOption $option, mixed $branchId): void
    {
        foreach ($option->branches as $branch) {
            if ($branch->id === $branchId) {
                return;
            }
        }

        throw ValidationException::withMessages([
            'shipping.branch_id' => 'Elegí una sucursal de la lista para tu código postal.',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array{postal_code?: string, method?: string, province?: string, branch_id?: string}|null  $shipping
     */
    private function resolveShippingCost(int $subtotal, array $items, ?array $shipping): int
    {
        $freeFrom = Setting::integer('shipping_free_from');

        // En sucursal se cotiza siempre (aunque el envío sea gratis) para validar la sucursal elegida.
        $esSucursal = ($shipping['method'] ?? null) === 'sucursal';

        if ($subtotal >= $freeFrom && ! $esSucursal) {
            return 0;
        }

        $validator = ValidatorFacade::make(
            ['shipping' => $shipping ?? []],
            [
                'shipping.postal_code' => ['required', 'string', 'max:8', 'regex:/^[A-Za-z0-9]+$/'],
                'shipping.method' => ['required', 'string', Rule::in(['domicilio', 'sucursal'])],
            ],
            [
                'shipping.postal_code.required' => 'Indicá el código postal para calcular el envío.',
                'shipping.postal_code.regex' => 'El código postal no es válido.',
                'shipping.method.required' => 'Elegí el método de envío.',
                'shipping.method.in' => 'El método de envío no es válido.',
            ],
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $options = $this->shippingPricer->quote(
            $shipping['postal_code'],
            $items,
            ProvinciasCorreo::tryFrom($shipping['province'] ?? ''),
        );

        foreach ($options as $option) {
            if ($option->method === $shipping['method']) {
                if ($esSucursal) {
                    $this->assertBranchQuoted($option, $shipping['branch_id'] ?? null);
                }

                return $subtotal >= $freeFrom ? 0 : $option->price;
            }
        }

        throw ValidationException::withMessages([
            'shipping.method' => 'Ese método de envío no está disponible para el código postal indicado.',
        ]);
    }
}
