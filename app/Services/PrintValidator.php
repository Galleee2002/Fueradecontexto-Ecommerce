<?php

namespace App\Services;

use App\Enums\PrintZone;
use App\Models\DesignImage;
use App\Models\PrintSize;
use App\Models\ProductType;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Valida las estampas de un ítem contra las reglas del tipo de prenda.
 * Las reglas salen de la base (product_types, print_sizes); no hay precios ni tamaños fijos acá.
 * Lo llama el checkout (B6).
 */
class PrintValidator
{
    /**
     * @param  array<int, array<string, mixed>>  $prints  Cada una con zone, print_size_code, design_image_id y placement opcional.
     */
    public function make(ProductType $type, array $prints): Validator
    {
        // placement vacío se guarda como nulo.
        $prints = array_map(function ($print) {
            if (is_array($print) && array_key_exists('placement', $print) && is_string($print['placement'])) {
                $placement = trim($print['placement']);
                $print['placement'] = $placement === '' ? null : $placement;
            }

            return $print;
        }, array_values($prints));

        $validator = ValidatorFacade::make(['prints' => $prints], [
            'prints' => ['array'],
            'prints.*' => ['array'],
            'prints.*.zone' => ['required', Rule::enum(PrintZone::class)],
            'prints.*.print_size_code' => ['required', 'string', Rule::exists('print_sizes', 'code')],
            'prints.*.design_image_id' => [
                'required',
                'uuid',
                // La imagen debe existir y no estar vencida (expires_at nulo = ya pertenece a un pedido).
                Rule::exists('design_images', 'id')->where(
                    fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now())
                ),
            ],
            'prints.*.placement' => ['nullable', 'string', 'max:120', 'not_regex:/[<>]/'],
        ], $this->messages());

        $validator->after(function (Validator $validator) use ($type, $prints) {
            // Si la forma ya falla, las reglas de negocio no tienen datos confiables.
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->checkBusinessRules($validator, $type, $prints);
        });

        return $validator;
    }

    /**
     * @param  array<int, array<string, mixed>>  $prints
     */
    private function checkBusinessRules(Validator $validator, ProductType $type, array $prints): void
    {
        if ($prints === []) {
            return;
        }

        if (! $type->customizable) {
            $validator->errors()->add('prints', 'Esta prenda no se puede personalizar.');

            return;
        }

        if (! $type->allows_multiple_prints && count($prints) > 1) {
            $validator->errors()->add('prints', 'Esta prenda admite una sola estampa.');
        }

        // Una carga por tipo de dato, sin N+1.
        $sizes = PrintSize::whereIn('code', array_column($prints, 'print_size_code'))->get()->keyBy('code');
        $images = DesignImage::whereIn('id', array_column($prints, 'design_image_id'))->get()->keyBy('id');
        $dpi = (int) config('configurador.min_dpi');
        $zonasUsadas = [];

        foreach ($prints as $i => $print) {
            $zone = PrintZone::from($print['zone']);
            $size = $sizes[$print['print_size_code']];
            $image = $images[$print['design_image_id']];

            if (isset($zonasUsadas[$zone->value])) {
                $validator->errors()->add("prints.$i.zone", 'No se puede repetir la ubicación en la misma prenda.');
            }
            $zonasUsadas[$zone->value] = true;

            if (! $size->{'allowed_'.$zone->side()}) {
                $validator->errors()->add("prints.$i.print_size_code", 'Ese tamaño de estampa no está permitido en esa ubicación.');

                continue;
            }

            // Resolución mínima, sin importar la orientación de la imagen.
            $minimos = $size->minPixels($dpi);
            sort($minimos);
            $reales = [$image->width_px, $image->height_px];
            sort($reales);

            if ($reales[0] < $minimos[0] || $reales[1] < $minimos[1]) {
                $validator->errors()->add(
                    "prints.$i.design_image_id",
                    "La imagen es muy chica para ese tamaño. Necesita al menos {$minimos[0]}×{$minimos[1]} px."
                );
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'prints.array' => 'Las estampas tienen un formato inválido.',
            'prints.*.array' => 'La estampa tiene un formato inválido.',
            'prints.*.zone.required' => 'Elegí la ubicación de la estampa.',
            'prints.*.zone.enum' => 'La ubicación elegida no es válida.',
            'prints.*.print_size_code.required' => 'Elegí el tamaño de la estampa.',
            'prints.*.print_size_code.exists' => 'El tamaño elegido no es válido.',
            'prints.*.design_image_id.required' => 'Subí la imagen de la estampa.',
            'prints.*.design_image_id.uuid' => 'La imagen de la estampa no es válida.',
            'prints.*.design_image_id.exists' => 'La imagen no existe o venció. Subila de nuevo.',
            'prints.*.placement.max' => 'La descripción de la ubicación admite hasta 120 caracteres.',
            'prints.*.placement.not_regex' => 'La descripción de la ubicación no puede incluir los símbolos < o >.',
            'prints.*.placement.string' => 'La descripción de la ubicación no es válida.',
        ];
    }
}
