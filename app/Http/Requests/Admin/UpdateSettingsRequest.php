<?php

namespace App\Http\Requests\Admin;

use App\Models\PrintSize;
use App\Models\ProductType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'shipping_free_from' => ['required', 'integer', 'min:0', 'max:10000000'],
            'product_types' => ['required', 'array'],
            'product_types.*.id' => ['required', 'integer', 'distinct', 'exists:product_types,id'],
            'product_types.*.base_price' => ['required', 'integer', 'min:0', 'max:10000000'],
            'print_sizes' => ['required', 'array'],
            'print_sizes.*.id' => ['required', 'integer', 'distinct', 'exists:print_sizes,id'],
            'print_sizes.*.surcharge' => ['required', 'integer', 'min:0', 'max:10000000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $typeCount = ProductType::query()->count();
            $sizeCount = PrintSize::query()->count();
            $types = $this->input('product_types', []);
            $sizes = $this->input('print_sizes', []);

            if (! is_array($types) || count($types) !== $typeCount) {
                $validator->errors()->add(
                    'product_types',
                    'Hay que enviar todos los tipos de producto existentes.',
                );
            }

            if (! is_array($sizes) || count($sizes) !== $sizeCount) {
                $validator->errors()->add(
                    'print_sizes',
                    'Hay que enviar todos los tamaños de estampa existentes.',
                );
            }
        });
    }
}
