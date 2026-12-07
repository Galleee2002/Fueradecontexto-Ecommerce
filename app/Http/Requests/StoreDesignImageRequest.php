<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDesignImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        // La subida es pública: el cliente arma el diseño antes de registrarse.
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:png', 'max:'.config('configurador.max_file_kb')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Subí una imagen.',
            'file.file' => 'El archivo no se pudo subir.',
            'file.uploaded' => 'El archivo no se pudo subir. Probá con uno más liviano.',
            'file.mimes' => 'La imagen debe ser un PNG.',
            'file.max' => 'La imagen pesa demasiado. Máximo '.(int) (config('configurador.max_file_kb') / 1024).' MB.',
        ];
    }
}
