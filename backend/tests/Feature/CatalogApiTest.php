<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockLog;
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

    public function test_admin_can_soft_delete_product_used_in_transaction(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $category = Category::create(['name' => 'Minuman']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Air Mineral',
            'sku' => 'PRD-001',
            'image' => 'image/prd-001.jpg',
            'purchase_price' => 2500,
            'selling_price' => 4000,
            'stock' => 10,
        ]);

        $this->postJson('/api/transactions', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertCreated();

        $this->deleteJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Produk berhasil dihapus.');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('transaction_items', ['product_id' => $product->id]);

        $this->getJson('/api/transactions')
            ->assertOk()
            ->assertJsonPath('data.0.items.0.product.name', 'Air Mineral');
    }

    public function test_admin_can_soft_delete_product_and_keep_stock_logs(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $category = Category::create(['name' => 'Minuman']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Air Mineral',
            'sku' => 'PRD-002',
            'image' => 'image/prd-002.jpg',
            'purchase_price' => 2500,
            'selling_price' => 4000,
            'stock' => 10,
        ]);
        $log = StockLog::create([
            'product_id' => $product->id,
            'user_id' => null,
            'type' => 'in',
            'quantity' => 10,
            'balance_after' => 10,
            'note' => 'Stok awal produk baru',
        ]);

        $this->deleteJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Produk berhasil dihapus.');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('stock_logs', ['id' => $log->id]);

        $this->getJson('/api/stock-logs')
            ->assertOk()
            ->assertJsonPath('data.0.product.name', 'Air Mineral');
    }

    public function test_admin_cannot_delete_category_that_has_soft_deleted_product(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $category = Category::create(['name' => 'Minuman']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Air Mineral',
            'sku' => 'PRD-003',
            'image' => 'image/prd-003.jpg',
            'purchase_price' => 2500,
            'selling_price' => 4000,
            'stock' => 10,
        ]);
        $product->delete();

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
