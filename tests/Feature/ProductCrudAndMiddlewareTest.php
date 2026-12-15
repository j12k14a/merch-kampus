<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ProductCrudAndMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_product_crud_routes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $product = Product::firstOrFail();

        $this->get('/admin/products')->assertRedirect('/login');
        $this->get('/admin/products/create')->assertRedirect('/login');
        $this->post('/admin/products', [])->assertRedirect('/login');
        $this->get("/admin/products/{$product->id}/edit")->assertRedirect('/login');
        $this->put("/admin/products/{$product->id}", [])->assertRedirect('/login');
        $this->delete("/admin/products/{$product->id}")->assertRedirect('/login');
    }

    public function test_admin_and_staf_can_open_create_form_and_store_product(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staf = User::where('email', 'staf@merch.test')->firstOrFail();

        $this->actingAs($staf)
            ->get('/admin/products/create')
            ->assertOk()
            ->assertSee('Tambah produk');

        $response = $this->actingAs($staf)->post('/admin/products', [
            'name' => 'Pin Enamel Kampus',
            'category' => 'Aksesoris',
            'price' => 15000,
            'stock' => 30,
            'description' => 'Pin logam dengan warna resmi kampus.',
            'is_featured' => '1',
        ]);

        $response->assertRedirect('/admin/products')
            ->assertSessionHas('success', 'Produk berhasil ditambahkan.');

        $this->assertDatabaseHas('products', [
            'name' => 'Pin Enamel Kampus',
            'slug' => 'pin-enamel-kampus',
            'category' => 'Aksesoris',
            'price' => 15000,
            'stock' => 30,
            'is_featured' => 1,
        ]);
    }

    public function test_validation_returns_indonesian_messages_for_required_unique_and_min(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@merch.test')->firstOrFail();
        $existing = Product::firstOrFail();

        // Required check
        $this->actingAs($admin)
            ->post('/admin/products', [])
            ->assertSessionHasErrors([
                'name' => 'Nama produk wajib diisi.',
                'category' => 'Kategori wajib diisi.',
                'price' => 'Harga wajib diisi.',
                'stock' => 'Stok wajib diisi.',
            ]);

        // Unique and min check
        $this->actingAs($admin)
            ->post('/admin/products', [
                'name' => $existing->name,
                'category' => 'Aksesoris',
                'price' => -100,
                'stock' => -1,
            ])
            ->assertSessionHasErrors([
                'name' => 'Nama produk sudah digunakan.',
                'price' => 'Harga minimal 0.',
                'stock' => 'Stok minimal 0.',
            ]);
    }

    public function test_admin_and_staf_can_edit_and_update_product_ignoring_self_unique_name(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staf = User::where('email', 'staf@merch.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($staf)
            ->get("/admin/products/{$product->id}/edit")
            ->assertOk()
            ->assertSee('Ubah produk')
            ->assertSee($product->name);

        $response = $this->actingAs($staf)->put("/admin/products/{$product->id}", [
            'name' => $product->name,
            'category' => $product->category,
            'price' => 99000,
            'stock' => 45,
            'description' => 'Deskripsi diperbarui.',
        ]);

        $response->assertRedirect('/admin/products')
            ->assertSessionHas('success', 'Produk berhasil diperbarui.');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => $product->name,
            'price' => 99000,
            'stock' => 45,
            'is_featured' => 0,
        ]);
    }

    public function test_staf_cannot_see_delete_button_and_gets_403_on_destroy(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staf = User::where('email', 'staf@merch.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($staf)
            ->get('/admin/products')
            ->assertOk()
            ->assertDontSee('data-bs-target="#deleteModal"', false);

        $this->actingAs($staf)
            ->delete("/admin/products/{$product->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_admin_can_see_delete_button_and_destroy_product(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@merch.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/products')
            ->assertOk()
            ->assertSee('data-bs-target="#deleteModal"', false);

        $response = $this->actingAs($admin)
            ->delete("/admin/products/{$product->id}");

        $response->assertRedirect('/admin/products')
            ->assertSessionHas('success', "Produk {$product->name} berhasil dihapus.");

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_catat_aktivitas_middleware_logs_user_email_and_path(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@merch.test')->firstOrFail();

        Log::spy();

        $this->actingAs($admin)
            ->get('/admin/products/create')
            ->assertOk();

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn (string $message) => str_contains($message, 'admin@merch.test')
                && str_contains($message, '/admin/products/create'));
    }
}
