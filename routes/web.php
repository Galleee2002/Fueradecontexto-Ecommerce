<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DesignImageController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Home');
});

Route::get('/catalogo', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalogo/{product}', [CatalogController::class, 'show'])->name('catalog.show');

Route::post('/diseños/imagenes', [DesignImageController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('design-images.store');
