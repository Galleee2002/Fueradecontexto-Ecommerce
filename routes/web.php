<?php

use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\VariantController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DesignImageController;
use App\Http\Controllers\MercadoPagoWebhookController;
use App\Http\Controllers\StockAlertController;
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

Route::post('/avisos-stock', [StockAlertController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('stock-alerts.store');

Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('checkout.store');
Route::post('/checkout/{public_token}/reintentar', [CheckoutController::class, 'retry'])
    ->middleware('throttle:10,1')
    ->name('checkout.retry');
Route::get('/checkout/aprobado', [CheckoutController::class, 'approved'])->name('checkout.approved');
Route::get('/checkout/pendiente', [CheckoutController::class, 'pending'])->name('checkout.pending');
Route::get('/checkout/error', [CheckoutController::class, 'error'])->name('checkout.error');

Route::post('/webhooks/mercadopago', MercadoPagoWebhookController::class)
    ->name('webhooks.mercadopago');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::middleware('admin')->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', fn () => redirect()->route('admin.products.index'))->name('home');

        Route::resource('productos', ProductController::class)
            ->except(['show'])
            ->parameters(['productos' => 'product'])
            ->names('products');

        Route::scopeBindings()->group(function () {
            Route::post('productos/{product}/variantes', [VariantController::class, 'store'])
                ->name('variants.store');
            Route::put('productos/{product}/variantes/{variant}', [VariantController::class, 'update'])
                ->name('variants.update');
            Route::delete('productos/{product}/variantes/{variant}', [VariantController::class, 'destroy'])
                ->name('variants.destroy');
            Route::patch('productos/{product}/variantes/{variant}/stock', [VariantController::class, 'updateStock'])
                ->name('variants.stock');
        });

        Route::get('pedidos', [OrderController::class, 'index'])->name('orders.index');
        Route::get('pedidos/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('pedidos/{order}/estado', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::patch('pedidos/{order}/nota', [OrderController::class, 'updateNote'])->name('orders.note');

        Route::get('ajustes', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('ajustes', [SettingsController::class, 'update'])->name('settings.update');
    });
});
