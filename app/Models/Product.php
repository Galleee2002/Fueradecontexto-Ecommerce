<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

class Product extends Model
{
    protected $fillable = [
        'product_type_id', 'name', 'description', 'active',
        'weight_grams', 'width_cm', 'height_cm', 'length_cm',
    ];

    protected function casts(): array
    {
        return [
            'product_type_id' => 'integer',
            'active' => 'boolean',
            'weight_grams' => 'integer',
            'width_cm' => 'integer',
            'height_cm' => 'integer',
            'length_cm' => 'integer',
        ];
    }

    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * Ancho en cm para la vista previa: columna real o valor provisorio por tipo.
     */
    public function resolvedWidthCm(): int
    {
        if ($this->width_cm !== null) {
            return $this->width_cm;
        }

        $typeCode = $this->productType->code;
        $widths = config('configurador.provisional_garment_width_cm', []);

        if (! is_array($widths) || ! array_key_exists($typeCode, $widths)) {
            throw new RuntimeException("No hay ancho provisorio para el tipo «{$typeCode}».");
        }

        return (int) $widths[$typeCode];
    }

    /**
     * Productos sin ninguna variante con stock.
     */
    public function scopeWithoutStock(Builder $query): void
    {
        $query->whereDoesntHave('variants', fn (Builder $q) => $q->where('stock', '>', 0));
    }

    /**
     * Solo productos activos en el catálogo público.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /**
     * True si alguna variante aparece en un pedido.
     */
    public function isReferencedByOrders(): bool
    {
        return OrderItem::query()
            ->whereIn('product_variant_id', $this->variants()->select('id'))
            ->exists();
    }
}
