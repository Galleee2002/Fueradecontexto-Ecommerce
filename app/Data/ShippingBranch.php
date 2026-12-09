<?php

namespace App\Data;

final readonly class ShippingBranch
{
    public function __construct(
        public string $id,
        public string $name,
        public string $address,
        public ?float $latitude = null,
        public ?float $longitude = null,
    ) {}

    /**
     * @return array{id: string, name: string, address: string, latitude: float|null, longitude: float|null}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
