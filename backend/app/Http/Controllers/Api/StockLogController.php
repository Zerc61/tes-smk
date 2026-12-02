<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'type' => ['nullable', 'in:in,out'],
        ]);

        $query = StockLog::with(['product:id,name,sku,image', 'user:id,name,role'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! empty($validated['product_id'])) {
            $query->where('product_id', $validated['product_id']);
        }

        if (! empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }
}
