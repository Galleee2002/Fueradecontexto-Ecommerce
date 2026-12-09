<?php

namespace App\Data;

/**
 * Una opción de envío cotizada. En domicilio `branches` va vacía.
 */
final readonly class ShippingOption
{
    /**
     * @param  'domicilio'|'sucursal'  $method
     * @param  list<ShippingBranch>  $branches
     */
    public function __construct(
        public string $method,
        public int $price,
        public int $minDays,
        public int $maxDays,
        public array $branches = [],
    ) {}

    /**
     * @return array{method: string, price: int, min_days: int, max_days: int, branches: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'method' => $this->method,
            'price' => $this->price,
            'min_days' => $this->minDays,
            'max_days' => $this->maxDays,
            'branches' => array_map(fn (ShippingBranch $b) => $b->toArray(), $this->branches),
        ];
    }
}
