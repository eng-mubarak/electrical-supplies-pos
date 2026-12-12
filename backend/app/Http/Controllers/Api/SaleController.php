<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSaleRequest;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function __construct(private SaleService $saleService)
    {
    }

    public function index(Request $request)
    {
        $query = Sale::with(['customer', 'user']);

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $query->where('invoice_number', 'like', "%{$request->search}%");
        }

        return response()->json($query->latest()->paginate($request->get('per_page', 20)));
    }

    public function store(StoreSaleRequest $request)
    {
        try {
            $sale = $this->saleService->create($request->validated(), $request->user()->id);

            return response()->json([
                'message' => 'تم إنشاء الفاتورة بنجاح',
                'sale' => $sale,
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(Sale $sale)
    {
        return response()->json($sale->load(['items.product', 'customer', 'user']));
    }

    /**
     * إلغاء فاتورة (يتطلب صلاحية sales.delete)
     */
    public function cancel(Request $request, Sale $sale)
    {
        try {
            $sale = $this->saleService->cancel($sale, $request->user()->id);

            return response()->json(['message' => 'تم إلغاء الفاتورة وإرجاع الكميات للمخزون', 'sale' => $sale]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
