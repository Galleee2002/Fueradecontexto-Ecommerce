<?php

namespace App\Services\MiCorreo;

use App\Exceptions\MiCorreoException;
use App\Support\ProvinciasCorreo;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/**
 * Cliente de la API MiCorreo (/token, /rates, /agencies, /shipping/import y /shipping/tracking).
 * Las credenciales viven en config/services.php (env). Nunca se loguean ni se devuelven.
 */
class MiCorreoClient
{
    private const RATES_TTL = 600;

    private const AGENCIES_TTL = 86400;

    private const MAX_RETRIES = 2;

    /**
     * @return array<string, mixed>
     */
    public function rates(
        string $postalCodeDestination,
        string $deliveredType,
        int $weightGrams,
        int $heightCm,
        int $widthCm,
        int $lengthCm,
    ): array {
        if (! in_array($deliveredType, ['D', 'S'], true)
            || $weightGrams < 1 || $weightGrams > 25000
            || min($heightCm, $widthCm, $lengthCm) < 1
            || max($heightCm, $widthCm, $lengthCm) > 150) {
            throw new MiCorreoException('Las medidas del paquete no son válidas para cotizar el envío.');
        }

        $customerId = (string) config('services.micorreo.customer_id');
        $origin = (string) config('services.micorreo.origin_postal_code');

        // El customerId va hasheado para que no quede legible en la tabla de caché.
        $key = implode(':', [
            'micorreo:rates', $origin, $postalCodeDestination, $deliveredType,
            $weightGrams, $heightCm, $widthCm, $lengthCm, substr(sha1($customerId), 0, 12),
        ]);

        return Cache::remember($key, self::RATES_TTL, fn () => $this->request('post', '/rates', [
            'customerId' => $customerId,
            'postalCodeOrigin' => $origin,
            'postalCodeDestination' => $postalCodeDestination,
            'deliveredType' => $deliveredType,
            'dimensions' => [
                'weight' => $weightGrams,
                'height' => $heightCm,
                'width' => $widthCm,
                'length' => $lengthCm,
            ],
        ]));
    }

    /**
     * @return array<int|string, mixed>
     */
    public function agencies(ProvinciasCorreo $province, string $services = 'package_reception'): array
    {
        $customerId = (string) config('services.micorreo.customer_id');
        $key = implode(':', ['micorreo:agencies', substr(sha1($customerId), 0, 12), $province->value, $services]);

        return Cache::remember($key, self::AGENCIES_TTL, fn () => $this->request('get', '/agencies', [
            'customerId' => $customerId,
            'provinceCode' => $province->value,
            'services' => $services,
        ]));
    }

    /**
     * Importa un envío en MiCorreo. No se cachea ni se reintenta ante duplicados.
     *
     * @param  array<string, mixed>  $data
     * @return array<int|string, mixed>
     */
    public function importShipment(array $data): array
    {
        return $this->request('post', '/shipping/import', [
            'customerId' => (string) config('services.micorreo.customer_id'),
            ...$data,
        ]);
    }

    /**
     * @return array<int|string, mixed>
     */
    public function tracking(string $shippingId): array
    {
        return $this->request('get-json', '/shipping/tracking', ['shippingId' => $shippingId]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int|string, mixed>
     */
    private function request(string $method, string $path, array $data): array
    {
        $unauthorizedRetried = false;
        $attempt = 0;

        while (true) {
            $http = $this->http()->withToken($this->token());

            try {
                $response = match ($method) {
                    'get' => $http->get($path, $data),
                    // Confirmar con Correo: el manual lo documenta como GET con cuerpo.
                    'get-json' => $http->withBody(json_encode($data), 'application/json')->send('GET', $path),
                    default => $http->post($path, $data),
                };
            } catch (ConnectionException $e) {
                throw new MiCorreoException(previous: $e);
            }

            $status = $response->status();

            if ($status === 401 && ! $unauthorizedRetried) {
                Cache::forget($this->tokenKey());
                $unauthorizedRetried = true;

                continue;
            }

            if (($status === 429 || $status >= 500) && $attempt < self::MAX_RETRIES) {
                Sleep::usleep(200_000 * (2 ** $attempt));
                $attempt++;

                continue;
            }

            if ($response->failed()) {
                throw $this->exceptionFor($response);
            }

            return $response->json() ?? [];
        }
    }

    private function token(): string
    {
        $key = $this->tokenKey();

        if (is_string($token = Cache::get($key)) && $token !== '') {
            return $token;
        }

        try {
            return Cache::lock($key.':lock', 10)->block(6, function () use ($key): string {
                // Otro proceso pudo renovarlo mientras esperábamos el lock.
                if (is_string($token = Cache::get($key)) && $token !== '') {
                    return $token;
                }

                $token = $this->fetchToken();
                Cache::put($key, $token, (int) config('services.micorreo.token_cache_ttl'));

                return $token;
            });
        } catch (LockTimeoutException $e) {
            throw new MiCorreoException(previous: $e);
        }
    }

    private function fetchToken(): string
    {
        try {
            $response = $this->http()
                ->withBasicAuth((string) config('services.micorreo.user'), (string) config('services.micorreo.password'))
                ->post('/token');
        } catch (ConnectionException $e) {
            throw new MiCorreoException(previous: $e);
        }

        $token = $response->successful() ? $response->json('token') : null;

        if (! is_string($token) || $token === '') {
            throw new MiCorreoException('No pudimos autenticarnos con Correo Argentino. Intentá de nuevo en unos minutos.');
        }

        return $token;
    }

    private function tokenKey(): string
    {
        return 'micorreo:token:'.sha1(config('services.micorreo.base_url').'|'.config('services.micorreo.user'));
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl((string) config('services.micorreo.base_url'))
            ->timeout((int) config('services.micorreo.timeout'))
            ->acceptJson();
    }

    private function exceptionFor(Response $response): MiCorreoException
    {
        $message = $response->json('message');

        if (is_string($message) && str_contains(mb_strtolower($message), 'ya fue importada')) {
            return new MiCorreoException('Este pedido ya fue importado en Correo Argentino.');
        }

        return match (true) {
            $response->status() === 402 => new MiCorreoException('Correo Argentino no pudo cotizar este envío. Revisá el código postal.'),
            $response->status() === 429 => new MiCorreoException('Correo Argentino está recibiendo demasiadas consultas. Intentá de nuevo en unos minutos.'),
            $response->serverError() => new MiCorreoException('Correo Argentino no está disponible en este momento. Intentá de nuevo en unos minutos.'),
            default => new MiCorreoException,
        };
    }
}
