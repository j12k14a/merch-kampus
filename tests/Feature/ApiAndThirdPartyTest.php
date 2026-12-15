<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApiAndThirdPartyTest extends TestCase
{
    use RefreshDatabase;

    public function test_pesan_page_renders_provinces_and_kota_endpoint_returns_regencies(): void
    {
        Http::fake([
            'https://emsifa.github.io/api-wilayah-indonesia/api/provinces.json' => Http::response([
                ['id' => '11', 'name' => 'ACEH'],
                ['id' => '31', 'name' => 'DKI JAKARTA'],
            ], 200),
            'https://emsifa.github.io/api-wilayah-indonesia/api/regencies/11.json' => Http::response([
                ['id' => '1101', 'province_id' => '11', 'name' => 'KABUPATEN SIMEULUE'],
            ], 200),
        ]);

        $this->get('/pesan')
            ->assertOk()
            ->assertSee('Form Pesanan Souvenir')
            ->assertSee('DKI JAKARTA');

        $this->getJson('/pesan/kota/11')
            ->assertOk()
            ->assertJsonFragment(['id' => '1101', 'name' => 'KABUPATEN SIMEULUE']);

        $this->getJson('/pesan/kota/invalid')
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_pesan_and_home_do_not_crash_when_external_apis_fail_or_disconnect(): void
    {
        $this->seed(DatabaseSeeder::class);

        Http::fake(function () {
            throw new ConnectionException('Network unreachable');
        });

        $this->get('/pesan')
            ->assertOk()
            ->assertSee('Form Pesanan Souvenir');

        $this->getJson('/pesan/kota/11')
            ->assertOk()
            ->assertExactJson([]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Merch Kampus')
            ->assertDontSee('Cuaca Jakarta saat ini:');
    }

    public function test_landing_page_displays_weather_banner_when_open_meteo_succeeds(): void
    {
        $this->seed(DatabaseSeeder::class);

        Http::fake([
            'https://api.open-meteo.com/v1/forecast*' => Http::response([
                'current' => [
                    'temperature_2m' => 30.5,
                    'wind_speed_10m' => 8.4,
                ],
            ], 200),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Cuaca Jakarta saat ini: 30.5');
    }

    public function test_api_products_index_show_and_search(): void
    {
        $this->seed(DatabaseSeeder::class);
        $product = Product::where('name', 'Kaos Kampus Navy')->firstOrFail();

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'price', 'stock', 'description'],
                ],
            ]);

        $this->getJson('/api/products?search=kaos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Kaos Kampus Navy');

        $this->getJson('/api/products?search=tidakada')
            ->assertOk()
            ->assertExactJson(['data' => []]);

        $this->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.name', 'Kaos Kampus Navy');

        $this->getJson('/api/products/9999')
            ->assertNotFound();
    }

    public function test_api_products_store_validation_update_and_destroy(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Body A (201)
        $createResponse = $this->postJson('/api/products', [
            'name' => 'Tumbler Paramadina',
            'price' => 95000,
            'stock' => 25,
            'description' => 'Tumbler 500 ml',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'Tumbler Paramadina')
            ->assertJsonPath('data.price', 95000)
            ->assertJsonPath('data.stock', 25);

        $createdId = $createResponse->json('data.id');

        $this->assertDatabaseHas('products', [
            'id' => $createdId,
            'name' => 'Tumbler Paramadina',
            'slug' => 'tumbler-paramadina',
        ]);

        // Duplicate name creates unique slug cleanly without SQL error
        $duplicateResponse = $this->postJson('/api/products', [
            'name' => 'Tumbler Paramadina',
            'price' => 95000,
            'stock' => 25,
        ]);

        $duplicateResponse->assertCreated();
        $this->assertDatabaseHas('products', [
            'id' => $duplicateResponse->json('data.id'),
            'slug' => 'tumbler-paramadina-2',
        ]);

        // Body B (422)
        $this->postJson('/api/products', [
            'name' => '',
            'price' => 'abc',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price', 'stock']);

        // Body C (200)
        $this->putJson("/api/products/{$createdId}", [
            'price' => 90000,
        ])
            ->assertOk()
            ->assertJsonPath('data.price', 90000)
            ->assertJsonPath('data.name', 'Tumbler Paramadina');

        // Delete (204)
        $this->deleteJson("/api/products/{$createdId}")
            ->assertNoContent();

        $this->assertDatabaseMissing('products', ['id' => $createdId]);
    }
}
