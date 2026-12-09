<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    /**
     * Tamaño de página de los listados del admin (10 a 50, 15 por defecto).
     */
    protected function perPage(Request $request): int
    {
        $perPage = $request->integer('per_page', 15);

        if ($perPage < 10 || $perPage > 50) {
            throw ValidationException::withMessages([
                'per_page' => 'El valor de per_page debe estar entre 10 y 50.',
            ]);
        }

        return $perPage;
    }
}
