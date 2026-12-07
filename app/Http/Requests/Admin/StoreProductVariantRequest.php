<?php

namespace App\Http\Requests\Admin;

use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductVariantRequest extends FormRequest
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
        $product = $this->route('product');

        return [
            'size' => [
                'required',
                'string',
                Rule::in(ProductVariant::SIZES),
                Rule::unique('product_variants', 'size')
                    ->where('product_id', $product->id)
                    ->where('color', $this->input('color')),
            ],
            'color' => ['required', 'string', 'max:40'],
            'stock' => ['required', 'integer', 'min:0'],
        ];
    }
}
