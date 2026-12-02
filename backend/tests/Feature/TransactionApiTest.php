<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransactionApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_kasir_can_create_multi_item_transaction_and_stock_is_reduced(): void
    {
        $category = Category::create(['name' => 'Minuman']);
        $firstProduct = $this->createProduct($category->id, 'PRD-001', 4000, 10);
        $secondProduct = $this->createProduct($category->id, 'PRD-002', 8500, 5);
        $user = User::factory()->create(['role' => 'kasir']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/transactions', [
            'items' => [
                ['product_id' => $firstProduct->id, 'quantity' => 2],
                ['product_id' => $secondProduct->id, 'quantity' => 1],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Transaksi berhasil disimpan.')
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.subtotal', '8000.00')
            ->assertJsonPath('data.total_amount', '16500.00');

        $this->assertDatabaseHas('transactions', [
            'invoice_number' => $response->json('data.invoice_number'),
            'user_id' => $user->id,
            'total_amount' => 16500,
        ]);
        $this->assertDatabaseHas('transaction_items', [
            'product_id' => $firstProduct->id,
            'quantity' => 2,
            'subtotal' => 8000,
        ]);
        $this->assertDatabaseHas('products', ['id' => $firstProduct->id, 'stock' => 8]);
        $this->assertDatabaseHas('products', ['id' => $secondProduct->id, 'stock' => 4]);
    }

    public function test_repeated_product_id_is_merged_into_one_item(): void
    {
        $category = Category::create(['name' => 'Minuman']);
        $product = $this->createProduct($category->id, 'PRD-001', 4000, 10);
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']));

        $response = $this->postJson('/api/transactions', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.quantity', 5)
            ->assertJsonPath('data.total_amount', '20000.00');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 5]);
    }

    public function test_insufficient_stock_is_rejected_without_partial_writes(): void
    {
        $category = Category::create(['name' => 'Minuman']);
        $firstProduct = $this->createProduct($category->id, 'PRD-001', 4000, 2);
        $secondProduct = $this->createProduct($category->id, 'PRD-002', 8500, 1);
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']));

        $response = $this->postJson('/api/transactions', [
            'items' => [
                ['product_id' => $firstProduct->id, 'quantity' => 1],
                ['product_id' => $secondProduct->id, 'quantity' => 5],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('message', "Stok {$secondProduct->name} tidak cukup (tersedia: 1, diminta: 5).")
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_items', 0);
        $this->assertDatabaseHas('products', ['id' => $firstProduct->id, 'stock' => 2]);
        $this->assertDatabaseHas('products', ['id' => $secondProduct->id, 'stock' => 1]);
    }

    public function test_empty_items_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']));

        $this->postJson('/api/transactions', ['items' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');
    }

    public function test_kasir_receives_403_when_viewing_report(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']));

        $this->getJson('/api/transactions')
            ->assertForbidden()
            ->assertJsonPath('message', 'Akses ditolak. Role tidak memiliki izin.');
    }

    public function test_kasir_history_only_returns_own_transactions_with_items(): void
    {
        $category = Category::create(['name' => 'Minuman']);
        $product = $this->createProduct($category->id, 'PRD-001', 4000, 10);
        $kasir = User::factory()->create(['role' => 'kasir']);
        $otherKasir = User::factory()->create(['role' => 'kasir']);

        $ownTransaction = Transaction::create([
            'invoice_number' => 'INV-MINE',
            'user_id' => $kasir->id,
            'total_amount' => 8000,
        ]);
        $ownTransaction->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 4000,
            'subtotal' => 8000,
        ]);

        Transaction::create([
            'invoice_number' => 'INV-OTHER',
            'user_id' => $otherKasir->id,
            'total_amount' => 4000,
        ]);

        Sanctum::actingAs($kasir);

        $response = $this->getJson('/api/transactions/history');

        $response->assertOk()
            ->assertJsonPath('summary.total_transactions', 1)
            ->assertJsonPath('summary.total_revenue', 8000)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.invoice_number', 'INV-MINE')
            ->assertJsonPath('data.0.items.0.product.name', $product->name);
    }

    public function test_report_filters_by_date_and_returns_summary(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $older = Transaction::create([
            'invoice_number' => 'INV-OLD',
            'user_id' => $user->id,
            'total_amount' => 10000,
        ]);
        $older->forceFill(['created_at' => '2026-01-10 10:00:00'])->save();

        $newer = Transaction::create([
            'invoice_number' => 'INV-NEW',
            'user_id' => $user->id,
            'total_amount' => 5000,
        ]);
        $newer->forceFill(['created_at' => '2026-02-10 10:00:00'])->save();

        $response = $this->getJson('/api/transactions?start_date=2026-02-01&end_date=2026-02-28');

        $response->assertOk()
            ->assertJsonPath('summary.total_transactions', 1)
            ->assertJsonPath('summary.total_revenue', 5000)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.invoice_number', 'INV-NEW')
            ->assertJsonPath('data.0.cashier.name', $user->name);
    }

    public function test_report_rejects_end_date_before_start_date(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->getJson('/api/transactions?start_date=2026-02-10&end_date=2026-02-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');
    }

    private function createProduct(int $categoryId, string $sku, float $sellingPrice, int $stock): Product
    {
        return Product::create([
            'category_id' => $categoryId,
            'name' => "Produk {$sku}",
            'sku' => $sku,
            'purchase_price' => $sellingPrice / 2,
            'selling_price' => $sellingPrice,
            'stock' => $stock,
        ]);
    }
}
