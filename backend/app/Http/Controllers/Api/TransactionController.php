<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockLog;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $query = Transaction::with(['cashier:id,name,email,role', 'items.product:id,name,sku,image'])
            ->orderByDesc('created_at');

        if (! empty($validated['start_date'])) {
            $query->whereDate('created_at', '>=', $validated['start_date']);
        }

        if (! empty($validated['end_date'])) {
            $query->whereDate('created_at', '<=', $validated['end_date']);
        }

        $transactions = $query->get();

        return response()->json([
            'summary' => [
                'total_transactions' => $transactions->count(),
                'total_revenue' => (float) $transactions->sum('total_amount'),
            ],
            'data' => $transactions,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $transactions = Transaction::with(['cashier:id,name,email,role', 'items.product:id,name,sku,image'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        return response()->json([
            'summary' => [
                'total_transactions' => $transactions->count(),
                'total_revenue' => (float) $transactions->sum('total_amount'),
            ],
            'data' => $transactions,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $mergedQuantities = [];
        foreach ($validated['items'] as $item) {
            $productId = (int) $item['product_id'];
            $quantity = (int) $item['quantity'];
            $mergedQuantities[$productId] = ($mergedQuantities[$productId] ?? 0) + $quantity;
        }

        try {
            $transaction = DB::transaction(function () use ($mergedQuantities, $request) {
                $products = Product::whereIn('id', array_keys($mergedQuantities))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $preparedItems = [];
                $totalAmount = 0;

                foreach ($mergedQuantities as $productId => $quantity) {
                    $product = $products->get($productId);

                    if (! $product) {
                        throw ValidationException::withMessages([
                            'items' => ["Produk dengan ID {$productId} tidak ditemukan."],
                        ]);
                    }

                    if ($quantity > $product->stock) {
                        throw ValidationException::withMessages([
                            'items' => [
                                "Stok {$product->name} tidak cukup (tersedia: {$product->stock}, diminta: {$quantity}).",
                            ],
                        ]);
                    }

                    $unitPrice = (float) $product->selling_price;
                    $subtotal = $unitPrice * $quantity;
                    $totalAmount += $subtotal;

                    $preparedItems[] = [
                        'product' => $product,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'subtotal' => $subtotal,
                    ];
                }

                $invoiceNumber = 'INV-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));

                $trx = Transaction::create([
                    'invoice_number' => $invoiceNumber,
                    'user_id' => $request->user()->id,
                    'total_amount' => $totalAmount,
                ]);

                foreach ($preparedItems as $row) {
                    $trx->items()->create([
                        'product_id' => $row['product']->id,
                        'quantity' => $row['quantity'],
                        'unit_price' => $row['unit_price'],
                        'subtotal' => $row['subtotal'],
                    ]);

                    $newStock = (int) $row['product']->stock - $row['quantity'];

                    $row['product']->update(['stock' => $newStock]);

                    StockLog::create([
                        'product_id' => $row['product']->id,
                        'user_id' => $request->user()->id,
                        'type' => 'out',
                        'quantity' => $row['quantity'],
                        'balance_after' => $newStock,
                        'note' => "Penjualan {$invoiceNumber}",
                    ]);
                }

                return $trx->load(['cashier:id,name,email,role', 'items.product:id,name,sku,image']);
            });

            return response()->json([
                'message' => 'Transaksi berhasil disimpan.',
                'data' => $transaction,
            ], 201);
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => collect($exception->errors())->flatten()->first() ?? 'Transaksi ditolak.',
                'errors' => $exception->errors(),
            ], 422);
        }
    }
}
