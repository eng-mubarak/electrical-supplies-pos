<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private InventoryService $inventoryService)
    {
    }

    /**
     * عرض قائمة المنتجات مع البحث والفلترة والـ Pagination
     */
    public function index(Request $request)
    {
        $query = Product::with(['category', 'brand', 'unit']);

        // بحث بالاسم أو الكود أو الباركود
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        if ($request->boolean('low_stock')) {
            $query->whereColumn('quantity', '<=', 'min_quantity');
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $products = $query->orderBy('name')->paginate($request->get('per_page', 20));

        return response()->json($products);
    }

    /**
     * البحث السريع أثناء البيع (اسم / كود / باركود) - نتائج محدودة وسريعة
     */
    public function quickSearch(Request $request)
    {
        $search = $request->get('q', '');

        if (strlen($search) < 1) {
            return response()->json([]);
        }

        $products = Product::where('is_active', true)
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', $search);
            })
            ->with('unit')
            ->limit(15)
            ->get();

        return response()->json($products);
    }

    /**
     * البحث بالباركود مباشرة (Barcode Scanner)
     */
    public function findByBarcode(string $barcode)
    {
        $product = Product::where('barcode', $barcode)->where('is_active', true)->first();

        if (! $product) {
            return response()->json(['message' => 'لم يتم العثور على منتج بهذا الباركود'], 404);
        }

        return response()->json($product);
    }

    public function store(StoreProductRequest $request)
    {
        $data = $request->validated();
        $initialQuantity = $data['quantity'] ?? 0;
        unset($data['quantity']); // الكمية الابتدائية تُسجَّل كحركة مخزون وليس تعيينًا مباشرًا

        $product = Product::create(array_merge($data, ['quantity' => 0]));

        if ($initialQuantity > 0) {
            $this->inventoryService->stockIn(
                $product,
                $initialQuantity,
                'manual',
                null,
                $request->user()->id,
                'رصيد افتتاحي عند إضافة المنتج'
            );
            $product->refresh();
        }

        return response()->json([
            'message' => 'تم إضافة المنتج بنجاح',
            'product' => $product->load(['category', 'brand', 'unit']),
        ], 201);
    }

    public function show(Product $product)
    {
        return response()->json($product->load(['category', 'brand', 'unit']));
    }

    public function update(UpdateProductRequest $request, Product $product)
    {
        // منع تعديل سعر الشراء بدون صلاحية خاصة
        $data = $request->validated();
        if (! $request->user()->hasPermission('products.edit_purchase_price')) {
            unset($data['purchase_price']);
        }

        $product->update($data);

        return response()->json([
            'message' => 'تم تحديث المنتج بنجاح',
            'product' => $product->load(['category', 'brand', 'unit']),
        ]);
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json(['message' => 'تم حذف المنتج بنجاح']);
    }
}
