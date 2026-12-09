<?php

namespace Tests\Feature;

use App\Exceptions\MiCorreoException;
use App\Models\ProductVariant;
use App\Services\MiCorreo\MiCorreoClient;
use App\Services\Shipping\MiCorreoShippingPricer;
use App\Support\ProvinciasCorreo;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class MiCorreoClientTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://micorreo.test/v1';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.micorreo.base_url' => self::BASE,
            'services.micorreo.user' => 'usuario-ficticio',
            'services.micorreo.password' => 'clave-ficticia',
            'services.micorreo.customer_id' => '0000000000',
            'services.micorreo.origin_postal_code' => '1416',
            'services.micorreo.token_cache_ttl' => 7200,
        ]);
        Cache::flush();
        Sleep::fake();
    }

    private function rates(): array
    {
        return app(MiCorreoClient::class)->rates('5000', 'D', 150, 20, 15, 1);
    }

    private function llamadas(string $path): int
    {
        return Http::recorded(fn (Request $r) => str_ends_with($r->url(), $path))->count();
    }

    public function test_token_se_pide_una_vez_y_se_reutiliza(): void
    {
        Http::fake([
            '*/token' => Http::response(['token' => 'tk-1', 'expires' => '2099-01-01 00:00:00']),
            '*/rates' => Http::response(['rates' => []]),
        ]);

        $client = app(MiCorreoClient::class);
        $client->rates('5000', 'D', 150, 20, 15, 1);
        $client->rates('5000', 'S', 150, 20, 15, 1);

        $this->assertSame(1, $this->llamadas('/token'));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/rates') && $r->hasHeader('Authorization', 'Bearer tk-1'));
    }

    public function test_un_401_invalida_el_token_y_reintenta_una_sola_vez(): void
    {
        Http::fake([
            '*/token' => Http::sequence()
                ->push(['token' => 'viejo'])
                ->push(['token' => 'nuevo']),
            '*/rates' => Http::sequence()
                ->push([], 401)
                ->push(['rates' => [['price' => 10]]]),
        ]);

        $this->assertSame(['rates' => [['price' => 10]]], $this->rates());
        $this->assertSame(2, $this->llamadas('/token'));
        $this->assertSame(2, $this->llamadas('/rates'));
    }

    public function test_un_401_persistente_lanza_excepcion_tras_un_solo_reintento(): void
    {
        Http::fake([
            '*/token' => Http::response(['token' => 'tk']),
            '*/rates' => Http::response([], 401),
        ]);

        $this->expectException(MiCorreoException::class);

        try {
            $this->rates();
        } finally {
            $this->assertSame(2, $this->llamadas('/rates'));
        }
    }

    public function test_un_429_reintenta_con_backoff_y_si_sigue_lanza_excepcion(): void
    {
        Http::fake([
            '*/token' => Http::response(['token' => 'tk']),
            '*/rates' => Http::response(['detalle' => 'SECRETO-INTERNO'], 429),
        ]);

        try {
            $this->rates();
            $this->fail('Debió lanzar MiCorreoException.');
        } catch (MiCorreoException $e) {
            $this->assertStringNotContainsString('SECRETO-INTERNO', $e->getMessage());
        }

        $this->assertSame(3, $this->llamadas('/rates'));
        Sleep::assertSleptTimes(2);
    }

    public function test_un_5xx_se_recupera_si_el_reintento_responde(): void
    {
        Http::fake([
            '*/token' => Http::response(['token' => 'tk']),
            '*/rates' => Http::sequence()->push([], 503)->push(['rates' => []]),
        ]);

        $this->assertSame(['rates' => []], $this->rates());
    }

    public function test_rates_y_agencies_usan_cache(): void
    {
        Http::fake([
            '*/token' => Http::response(['token' => 'tk']),
            '*/rates' => Http::response(['rates' => [['price' => 5]]]),
            '*/agencies*' => Http::response([['code' => 'A1', 'name' => 'Sucursal']]),
        ]);

        $client = app(MiCorreoClient::class);
        $client->rates('5000', 'D', 150, 20, 15, 1);
        $client->rates('5000', 'D', 150, 20, 15, 1);
        $client->agencies(ProvinciasCorreo::Cordoba);
        $client->agencies(ProvinciasCorreo::Cordoba);

        $this->assertSame(1, $this->llamadas('/rates'));
        $this->assertSame(1, Http::recorded(fn (Request $r) => str_contains($r->url(), '/agencies'))->count());
    }

    public function test_no_cachea_respuestas_con_error(): void
    {
        Http::fake([
            '*/token' => Http::response(['token' => 'tk']),
            '*/rates' => Http::sequence()->push([], 402)->push(['rates' => []]),
        ]);

        try {
            $this->rates();
            $this->fail('Debió lanzar MiCorreoException.');
        } catch (MiCorreoException) {
        }

        $this->assertSame(['rates' => []], $this->rates());
    }

    public function test_falla_de_token_no_se_cachea_y_no_expone_el_body(): void
    {
        Http::fake(['*/token' => Http::response(['error' => 'CREDENCIAL-RECHAZADA'], 401)]);

        try {
            $this->rates();
            $this->fail('Debió lanzar MiCorreoException.');
        } catch (MiCorreoException $e) {
            $this->assertStringNotContainsString('CREDENCIAL', $e->getMessage());
            $this->assertStringNotContainsString('clave-ficticia', $e->getMessage());
        }

        $this->assertNull(Cache::get('micorreo:token:'.sha1(self::BASE.'|usuario-ficticio')));
    }

    public function test_timeout_o_error_de_conexion_lanza_excepcion_propia(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: timeout'));

        try {
            $this->rates();
            $this->fail('Debió lanzar MiCorreoException.');
        } catch (MiCorreoException $e) {
            $this->assertStringNotContainsString('cURL', $e->getMessage());
        }
    }

    public function test_rechaza_medidas_fuera_de_rango_sin_llamar_a_la_api(): void
    {
        Http::fake();

        $this->expectException(MiCorreoException::class);

        try {
            app(MiCorreoClient::class)->rates('5000', 'D', 30000, 20, 15, 1);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_el_pricer_devuelve_domicilio_y_sucursal_con_sus_precios(): void
    {
        $this->seed(CatalogSeeder::class);
        $variant = ProductVariant::query()->with('product')->firstOrFail();
        $variant->product->forceFill(['weight_grams' => 30, 'width_cm' => 15, 'height_cm' => 20, 'length_cm' => 3])->save();

        Http::fake([
            '*/token' => Http::response(['token' => 'tk']),
            '*/agencies*' => Http::response([[
                'code' => 'S1', 'name' => 'Sucursal Uno', 'status' => 'ACTIVE', 'services' => ['packageReception' => true],
            ]]),
            '*/rates' => Http::response(['rates' => [
                ['deliveredType' => 'D', 'price' => 7000.4, 'deliveryTimeMin' => '3', 'deliveryTimeMax' => '6'],
                ['deliveredType' => 'S', 'price' => 5000, 'deliveryTimeMin' => '2', 'deliveryTimeMax' => '5'],
            ]]),
        ]);

        $options = app(MiCorreoShippingPricer::class)
            ->quote('5000', [['variant_id' => $variant->id, 'quantity' => 2]], ProvinciasCorreo::Cordoba);

        $this->assertSame(['domicilio', 'sucursal'], array_map(fn ($o) => $o->method, $options));
        $this->assertSame(7001, $options[0]->price);
        $this->assertSame(5000, $options[1]->price);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/rates')
            && $r['dimensions']['weight'] === 60
            && $r['deliveredType'] === 'S');
    }
}
