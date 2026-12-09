<?php

namespace App\Http\Requests;

use App\Support\ProvinciasCorreo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Carrito, cliente y envío del checkout. Los montos nunca vienen del cliente: si aparecen, 422.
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

            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', 'confirmed'],
            'email_confirmation' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],

            'shipping' => ['required', 'array'],
            'shipping.postal_code' => ['required', 'string', 'max:8', 'regex:/^[A-Za-z0-9]+$/'],
            'shipping.method' => ['required', 'string', Rule::in(['domicilio', 'sucursal'])],
            'shipping.province' => ['nullable', Rule::enum(ProvinciasCorreo::class)],
            'shipping.city' => ['nullable', 'string', 'max:80'],
            'shipping.street' => ['nullable', 'string', 'max:120'],
            'shipping.street_number' => ['nullable', 'string', 'max:20'],
            'shipping.apartment' => ['nullable', 'string', 'max:40'],
            'shipping.floor' => ['nullable', 'string', 'max:40'],
            'shipping.notes' => ['nullable', 'string', 'max:500'],
            'shipping.branch_id' => ['nullable', 'string', 'max:80'],
            'shipping.branch_name' => ['nullable', 'string', 'max:160'],

            'accepted_policies' => ['accepted'],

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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $method = $this->input('shipping.method');

            if ($method === 'domicilio') {
                foreach (['province', 'city', 'street', 'street_number'] as $field) {
                    $value = $this->input("shipping.$field");
                    if (! is_string($value) || trim($value) === '') {
                        $validator->errors()->add("shipping.$field", 'Completá este dato para el envío a domicilio.');
                    }
                }
            }

            if ($method === 'sucursal') {
                foreach (['branch_id', 'branch_name'] as $field) {
                    $value = $this->input("shipping.$field");
                    if (! is_string($value) || trim($value) === '') {
                        $validator->errors()->add("shipping.$field", 'Elegí una sucursal.');
                    }
                }
            }
        });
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
            'first_name.required' => 'Indicá tu nombre.',
            'last_name.required' => 'Indicá tu apellido.',
            'email.required' => 'Indicá tu email.',
            'email.email' => 'El email no es válido.',
            'email.confirmed' => 'Los emails no coinciden.',
            'email_confirmation.required' => 'Confirmá tu email.',
            'phone.required' => 'Indicá tu teléfono.',
            'shipping.required' => 'Completá los datos de envío.',
            'shipping.postal_code.required' => 'Indicá el código postal.',
            'shipping.postal_code.regex' => 'El código postal no es válido.',
            'shipping.method.required' => 'Elegí el método de envío.',
            'shipping.method.in' => 'El método de envío no es válido.',
            'shipping.province.enum' => 'Elegí una provincia de la lista.',
            'accepted_policies.accepted' => 'Tenés que aceptar las políticas de envíos y devoluciones.',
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
