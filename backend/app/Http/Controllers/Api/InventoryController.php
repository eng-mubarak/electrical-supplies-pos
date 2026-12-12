<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(private InventoryService $inventoryService)
    {
    }

    /**
     * سجل حركة المخزون العام (مع فلترة حسب منتج معيّن)
     */
    public function transactions(Request $request)
    {
        $query = InventoryTransaction::with(['product:id,name,sku', 'user:id,name']);

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        $transactions = $query->latest()->paginate($request->get('per_page', 30));

        return response()->json($transactions);
    }

    /**
     * تقرير الجرد الحالي لكل المنتجات (الكمية × سعر الشراء = قيمة المخزون)
     */
    public function stockReport(Request $request)
    {
        $products = Product::with(['category', 'unit'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'category' => $product->category?->name,
                    'unit' => $product->unit->name_ar,
                    'quantity' => $product->quantity,
                    'min_quantity' => $product->min_quantity,
                    'is_low_stock' => $product->isLowStock(),
                    'purchase_price' => $product->purchase_price,
                    'stock_value' => round($product->quantity * $product->purchase_price, 2),
                ];
            });

        return response()->json([
            'products' => $products,
            'total_stock_value' => round($products->sum('stock_value'), 2),
            'low_stock_count' => $products->where('is_low_stock', true)->count(),
        ]);
    }

    /**
     * قائمة المنتجات منخفضة المخزون فقط (للتنبيهات)
     */
    public function lowStock()
    {
        $products = Product::with('unit')
            ->where('is_active', true)
            ->whereColumn('quantity', '<=', 'min_quantity')
            ->orderBy('quantity')
            ->get();

        return response()->json($products);
    }

    /**
     * تعديل جرد يدوي لمنتج (زيادة أو نقص الكمية لتصبح رقم محدد)
     */
    public function adjust(Request $request, Product $product)
    {
        $data = $request->validate([
            'quantity' => 'required|numeric|min:0',
            'note' => 'nullable|string|max:255',
        ]);

        $this->inventoryService->adjustTo(
            $product,
            $data['quantity'],
            $request->user()->id,
            $data['note'] ?? null
        );

        return response()->json([
            'message' => 'تم تعديل الجرد بنجاح',
            'product' => $product->fresh(),
        ]);
    }
}
