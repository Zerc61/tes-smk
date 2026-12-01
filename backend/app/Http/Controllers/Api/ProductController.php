<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with('category')->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        $products = $query->get();

        if ($request->user()?->role !== 'admin') {
            $products->each(fn (Product $product) => $product->makeHidden('purchase_price'));
        }

        return response()->json([
            'data' => $products,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:60', 'unique:products,sku'],
            'image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
        ], $this->imageMessages());

        $imagePath = $this->storeProductImage($request);
        unset($validated['image']);
        $validated['image'] = $imagePath;

        $product = DB::transaction(function () use ($validated, $request) {
            $product = Product::create($validated);

            if ((int) $product->stock > 0) {
                StockLog::create([
                    'product_id' => $product->id,
                    'user_id' => $request->user()?->id,
                    'type' => 'in',
                    'quantity' => (int) $product->stock,
                    'balance_after' => (int) $product->stock,
                    'note' => 'Stok awal produk baru',
                ]);
            }

            return $product;
        })->load('category');

        return response()->json([
            'message' => 'Produk berhasil ditambahkan.',
            'data' => $product,
        ], 201);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:60', 'unique:products,sku,'.$product->id],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
        ], $this->imageMessages());

        if (blank($product->image) && ! $request->hasFile('image')) {
            throw ValidationException::withMessages([
                'image' => 'Foto produk wajib diunggah.',
            ]);
        }

        $imagePath = $this->storeProductImage($request);
        unset($validated['image']);

        if ($imagePath) {
            $validated['image'] = $imagePath;
        }

        $product = DB::transaction(function () use ($validated, $product, $request) {
            $oldStock = (int) $product->stock;

            $product->update($validated);

            $newStock = (int) $product->stock;

            if ($newStock !== $oldStock) {
                StockLog::create([
                    'product_id' => $product->id,
                    'user_id' => $request->user()?->id,
                    'type' => $newStock > $oldStock ? 'in' : 'out',
                    'quantity' => abs($newStock - $oldStock),
                    'balance_after' => $newStock,
                    'note' => 'Penyesuaian stok manual oleh Admin',
                ]);
            }

            return $product;
        });

        $product->load('category');

        return response()->json([
            'message' => 'Produk berhasil diperbarui.',
            'data' => $product,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function imageMessages(): array
    {
        return [
            'image.required' => 'Foto produk wajib diunggah.',
            'image.image' => 'Berkas foto produk harus berupa gambar.',
            'image.mimes' => 'Foto produk harus berformat JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran foto produk maksimal 2 MB.',
        ];
    }

    private function storeProductImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        return 'storage/'.$request->file('image')->store('products', 'public');
    }

    public function destroy(Product $product): JsonResponse
    {
        if ($product->transactionItems()->exists()) {
            return response()->json([
                'message' => 'Produk tidak dapat dihapus karena sudah pernah dipakai di transaksi.',
            ], 422);
        }

        $product->delete();

        return response()->json([
            'message' => 'Produk berhasil dihapus.',
        ]);
    }
}
