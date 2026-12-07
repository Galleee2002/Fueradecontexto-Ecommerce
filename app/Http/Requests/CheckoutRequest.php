<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Reglas del carrito para el checkout. B6 agrega datos del cliente y el método de envío.
 * Los montos nunca vienen del cliente: si aparecen, 422.
 */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.variant_id' => ['required', 'integer', Rule::exists('product_variants', 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'items.*.prints' => ['present', 'array'],
            'items.*.prints.*.zone' => ['required', 'string'],
            'items.*.prints.*.print_size_code' => ['required', 'string'],
            'items.*.prints.*.design_image_id' => ['required', 'uuid'],
            'items.*.prints.*.placement' => ['nullable', 'string', 'max:120'],

            // El servidor calcula los montos. No se aceptan del cliente.
            'subtotal' => ['prohibited'],
            'total' => ['prohibited'],
            'shipping_cost' => ['prohibited'],
            'price' => ['prohibited'],
            'unit_price' => ['prohibited'],
            'items.*.subtotal' => ['prohibited'],
            'items.*.total' => ['prohibited'],
            'items.*.shipping_cost' => ['prohibited'],
            'items.*.price' => ['prohibited'],
            'items.*.unit_price' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'El carrito está vacío.',
            'items.min' => 'El carrito está vacío.',
            'items.max' => 'El carrito admite hasta 50 ítems.',
            'items.*.variant_id.required' => 'Elegí una variante.',
            'items.*.variant_id.exists' => 'La variante elegida no es válida.',
            'items.*.quantity.required' => 'Indicá la cantidad.',
            'items.*.quantity.min' => 'La cantidad mínima es 1.',
            'items.*.quantity.max' => 'La cantidad máxima es 20.',
            'items.*.prints.present' => 'Las estampas tienen un formato inválido.',
            'subtotal.prohibited' => 'El precio lo calcula el servidor.',
            'total.prohibited' => 'El precio lo calcula el servidor.',
            'shipping_cost.prohibited' => 'El precio lo calcula el servidor.',
            'price.prohibited' => 'El precio lo calcula el servidor.',
            'unit_price.prohibited' => 'El precio lo calcula el servidor.',
            'items.*.subtotal.prohibited' => 'El precio lo calcula el servidor.',
            'items.*.total.prohibited' => 'El precio lo calcula el servidor.',
            'items.*.shipping_cost.prohibited' => 'El precio lo calcula el servidor.',
            'items.*.price.prohibited' => 'El precio lo calcula el servidor.',
            'items.*.unit_price.prohibited' => 'El precio lo calcula el servidor.',
        ];
    }
}
