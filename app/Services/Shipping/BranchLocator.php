<?php

namespace App\Services\Shipping;

use App\Data\ShippingBranch;
use App\Exceptions\ShippingProvinceUnknownException;
use App\Services\MiCorreo\MiCorreoClient;
use App\Support\ProvinciasCorreo;

/**
 * Busca sucursales de Correo Argentino habilitadas para recibir paquetes.
 */
class BranchLocator
{
    public function __construct(private MiCorreoClient $client) {}

    /**
     * Con CPA (ej. B1636ABC) la provincia sale de la primera letra; si no, se usa el fallback.
     *
     * @throws ShippingProvinceUnknownException
     */
    public function provinceFor(string $postalCode, ?ProvinciasCorreo $fallback): ProvinciasCorreo
    {
        if (preg_match('/^[A-Z]\d{4}[A-Z]{3}$/i', $postalCode) === 1) {
            $province = ProvinciasCorreo::tryFrom(strtoupper($postalCode[0]));

            if ($province !== null) {
                return $province;
            }
        }

        return $fallback ?? throw new ShippingProvinceUnknownException;
    }

    /**
     * @return list<ShippingBranch>
     */
    public function branches(ProvinciasCorreo $province): array
    {
        $branches = [];

        foreach ($this->client->agencies($province, 'package_reception') as $agency) {
            if (! is_array($agency)
                || ($agency['status'] ?? null) !== 'ACTIVE'
                || ($agency['services']['packageReception'] ?? null) !== true
                || ! is_string($agency['code'] ?? null)) {
                continue;
            }

            $location = $agency['location'] ?? [];
            $addressData = $location['address'] ?? $agency['address'] ?? [];
            $coords = $location['coordinates'] ?? $agency['coordinates'] ?? [];
            $latitude = $location['latitude'] ?? $coords['latitude'] ?? null;
            $longitude = $location['longitude'] ?? $coords['longitude'] ?? null;

            $street = trim(($addressData['streetName'] ?? '').' '.($addressData['streetNumber'] ?? ''));
            $parts = array_filter(
                [$street, $addressData['locality'] ?? null, $addressData['city'] ?? null],
                fn ($part) => is_string($part) && trim($part) !== '',
            );

            $branches[] = new ShippingBranch(
                id: $agency['code'],
                name: (string) ($agency['name'] ?? $agency['code']),
                address: implode(', ', $parts),
                latitude: is_numeric($latitude) ? (float) $latitude : null,
                longitude: is_numeric($longitude) ? (float) $longitude : null,
            );
        }

        return $branches;
    }
}
