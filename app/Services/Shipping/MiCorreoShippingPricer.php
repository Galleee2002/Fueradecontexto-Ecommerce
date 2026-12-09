<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingPricer;
use App\Data\ShippingBranch;
use App\Data\ShippingOption;
use App\Exceptions\MiCorreoException;
use App\Exceptions\ShippingDataMissingException;
use App\Exceptions\ShippingProvinceUnknownException;
use App\Services\MiCorreo\MiCorreoClient;
use App\Support\ProvinciasCorreo;

/**
 * Cotiza con MiCorreo. Solo se usa con SHIPPING_DRIVER=micorreo.
 * El paquete lo arma ShippingPackageBuilder (PackagingStrategy activa).
 */
class MiCorreoShippingPricer implements ShippingPricer
{
    public function __construct(
        private MiCorreoClient $client,
        private ShippingPackageBuilder $packages,
        private BranchLocator $locator,
    ) {}

    /**
     * Domicilio siempre; sucursal solo si hay sucursales disponibles.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return list<ShippingOption>
     *
     * @throws ShippingDataMissingException si algún producto no tiene peso o medidas
     * @throws MiCorreoException
     */
    public function quote(string $postalCode, array $items, ?ProvinciasCorreo $province = null): array
    {
        $package = $this->packages->build($items);

        $options = [$this->option('domicilio', 'D', $postalCode, $package)];

        try {
            $branches = $this->locator->branches($this->locator->provinceFor($postalCode, $province));
        } catch (ShippingProvinceUnknownException) {
            $branches = [];
        }

        if ($branches !== []) {
            $options[] = $this->option('sucursal', 'S', $postalCode, $package, $branches);
        }

        return $options;
    }

    /**
     * @param  array{weight: int, height: int, width: int, length: int}  $package
     * @param  list<ShippingBranch>  $branches
     */
    private function option(string $method, string $type, string $postalCode, array $package, array $branches = []): ShippingOption
    {
        $response = $this->client->rates(
            $postalCode, $type, $package['weight'], $package['height'], $package['width'], $package['length'],
        );

        foreach ($response['rates'] ?? [] as $rate) {
            if (($rate['deliveredType'] ?? $type) !== $type || ! is_numeric($rate['price'] ?? null)) {
                continue;
            }

            if (! is_numeric($rate['deliveryTimeMin'] ?? null) || ! is_numeric($rate['deliveryTimeMax'] ?? null)) {
                throw new MiCorreoException('Correo Argentino no informó el plazo de entrega de este envío.');
            }

            return new ShippingOption(
                $method,
                (int) ceil((float) $rate['price']),
                (int) $rate['deliveryTimeMin'],
                (int) $rate['deliveryTimeMax'],
                $branches,
            );
        }

        throw new MiCorreoException;
    }
}
