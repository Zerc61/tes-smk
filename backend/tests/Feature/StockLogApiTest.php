<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class StockLogApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_401_when_no_token_is_provided(): void
    {
        $this->getJson('/api/stock-logs')->assertUnauthorized();
    }

    public function test_kasir_receives_403_when_viewing_stock_logs(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']));

        $this->getJson('/api/stock-logs')
            ->assertForbidden()
            ->assertJsonPath('message', 'Akses ditolak. Role tidak memiliki izin.');
    }

    public function test_transaction_creates_out_log_with_balance_after_and_invoice_note(): void
    {
        $category = Category::create(['name' => 'Minuman']);
        $product = $this->createProduct($category->id, 'PRD-001', 4000, 10);
        $user = User::factory()->create(['role' => 'kasir']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/transactions', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('stock_logs', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'out',
            'quantity' => 3,
            'balance_after' => 7,
            'note' => "Penjualan {$response->json('data.invoice_number')}",
        ]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 7]);
    }

    public function test_product_creation_logs_initial_stock(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'Minuman']);
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $response = $this->post('/api/products', [
            'category_id' => $category->id,
            'name' => 'Air Mineral',
            'sku' => 'PRD-001',
            'image' => UploadedFile::fake()->image('produk.jpg'),
            'purchase_price' => 2500,
            'selling_price' => 4000,
            'stock' => 12,
        ], ['Accept' => 'application/json']);

        $response->assertCreated();

        $this->assertDatabaseHas('stock_logs', [
            'product_id' => $response->json('data.id'),
            'user_id' => $user->id,
            'type' => 'in',
            'quantity' => 12,
            'balance_after' => 12,
            'note' => 'Stok awal produk baru',
        ]);
    }

    public function test_product_creation_without_stock_does_not_create_log(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'Minuman']);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->post('/api/products', [
            'category_id' => $category->id,
            'name' => 'Air Mineral',
            'sku' => 'PRD-001',
            'image' => UploadedFile::fake()->image('produk.jpg'),
            'purchase_price' => 2500,
            'selling_price' => 4000,
            'stock' => 0,
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertDatabaseCount('stock_logs', 0);
    }

    #[TestWith([15, 'in', 5, 15])]
    #[TestWith([8, 'out', 2, 8])]
    public function test_stock_adjustment_logs_direction_and_difference(
        int $newStock,
        string $expectedType,
        int $expectedQuantity,
        int $expectedBalance
    ): void {
        $category = Category::create(['name' => 'Minuman']);
        $product = $this->createProduct($category->id, 'PRD-001', 4000, 10);
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $response = $this->putJson("/api/products/{$product->id}", [
            'category_id' => $category->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'purchase_price' => 2500,
            'selling_price' => 4000,
            'stock' => $newStock,
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('stock_logs', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => $expectedType,
            'quantity' => $expectedQuantity,
            'balance_after' => $expectedBalance,
            'note' => 'Penyesuaian stok manual oleh Admin',
        ]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => $newStock]);
    }

    public function test_unchanged_stock_does_not_create_log(): void
    {
        $category = Category::create(['name' => 'Minuman']);
        $product = $this->createProduct($category->id, 'PRD-001', 4000, 10);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->putJson("/api/products/{$product->id}", [
            'category_id' => $category->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'purchase_price' => 2500,
            'selling_price' => 4000,
            'stock' => 10,
        ])->assertOk();

        $this->assertDatabaseCount('stock_logs', 0);
    }

    public function test_index_filters_logs_by_product_and_type(): void
    {
        $category = Category::create(['name' => 'Minuman']);
        $firstProduct = $this->createProduct($category->id, 'PRD-001', 4000, 10);
        $secondProduct = $this->createProduct($category->id, 'PRD-002', 8500, 10);
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        StockLog::create([
            'product_id' => $firstProduct->id,
            'user_id' => $user->id,
            'type' => 'out',
            'quantity' => 2,
            'balance_after' => 8,
            'note' => 'Penjualan INV-001',
        ]);
        StockLog::create([
            'product_id' => $secondProduct->id,
            'user_id' => $user->id,
            'type' => 'in',
            'quantity' => 5,
            'balance_after' => 15,
            'note' => 'Stok awal produk baru',
        ]);

        $response = $this->getJson('/api/stock-logs?product_id='.$firstProduct->id.'&type=out');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.product.sku', $firstProduct->sku)
            ->assertJsonPath('data.0.product.image', $firstProduct->image)
            ->assertJsonPath('data.0.user.name', $user->name)
            ->assertJsonPath('data.0.type', 'out')
            ->assertJsonPath('data.0.balance_after', 8);
    }

    public function test_rejects_invalid_type_filter_with_422(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->getJson('/api/stock-logs?type=sideways')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type')
            ->assertJsonPath('errors.type.0', 'The selected type is invalid.');
    }

    private function createProduct(int $categoryId, string $sku, float $sellingPrice, int $stock): Product
    {
        return Product::create([
            'category_id' => $categoryId,
            'name' => "Produk {$sku}",
            'sku' => $sku,
            'image' => 'image/prd-001.jpg',
            'purchase_price' => $sellingPrice / 2,
            'selling_price' => $sellingPrice,
            'stock' => $stock,
        ]);
    }
}
