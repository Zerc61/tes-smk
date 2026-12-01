<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeders_can_run_twice_without_duplicate_records(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('categories', 3);
        $this->assertDatabaseCount('products', 5);
    }

    public function test_kasir_receives_403_when_creating_category(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']));

        $response = $this->postJson('/api/categories', ['name' => 'Minuman']);

        $response->assertForbidden()
            ->assertJsonPath('message', 'Akses ditolak. Role tidak memiliki izin.');

        $this->assertDatabaseCount('categories', 0);
    }

    public function test_admin_can_create_category_and_returns_201(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $response = $this->postJson('/api/categories', ['name' => 'Minuman']);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Minuman')
            ->assertJsonPath('message', 'Kategori berhasil ditambahkan.');

        $this->assertDatabaseHas('categories', ['name' => 'Minuman']);
    }

    public function test_admin_can_update_category(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $category = Category::create(['name' => 'Minuman']);

        $response = $this->putJson("/api/categories/{$category->id}", ['name' => 'Minuman Dingin']);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Minuman Dingin');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Minuman Dingin']);
    }

    public function test_admin_cannot_delete_category_that_still_has_products(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $category = Category::create(['name' => 'Minuman']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Air Mineral',
            'sku' => 'PRD-001',
            'purchase_price' => 2500,
            'selling_price' => 4000,
            'stock' => 10,
        ]);

        $response = $this->deleteJson("/api/categories/{$category->id}");

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'Kategori tidak dapat dihapus karena masih memiliki produk.');

        $this->assertModelExists($category);
    }

    public function test_admin_can_create_product_and_returns_201(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $category = Category::create(['name' => 'Minuman']);

        $response = $this->post('/api/products', [
            'category_id' => $category->id,
            'name' => 'Air Mineral',
            'sku' => 'PRD-001',
            'image' => UploadedFile::fake()->image('produk.jpg'),
            'purchase_price' => 2500,
            'selling_price' => 4000,
            'stock' => 10,
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.sku', 'PRD-001')
            ->assertJsonPath('data.category.name', 'Minuman');

        $this->assertDatabaseHas('products', ['sku' => 'PRD-001', 'stock' => 10]);

        $image = Product::where('sku', 'PRD-001')->value('image');
        $this->assertStringStartsWith('storage/products/', $image);
        Storage::disk('public')->assertExists(substr($image, strlen('storage/')));
    }

    public function test_admin_cannot_create_product_without_image(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $category = Category::create(['name' => 'Minuman']);

        $response = $this->postJson('/api/products', [
            'category_id' => $category->id,
            'name' => 'Air Mineral',
            'sku' => 'PRD-001',
            'purchase_price' => 2500,
            'selling_price' => 4000,
            'stock' => 10,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['image' => 'Foto produk wajib diunggah.']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_kasir_can_list_products_without_purchase_price(): void
    {
        $category = Category::create(['name' => 'Minuman']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Air Mineral',
            'sku' => 'PRD-001',
            'purchase_price' => 2500,
            'selling_price' => 4000,
            'stock' => 10,
        ]);
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']));

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonPath('data.0.sku', $product->sku)
            ->assertJsonPath('data.0.selling_price', '4000.00')
            ->assertJsonMissingPath('data.0.purchase_price');
    }
}
