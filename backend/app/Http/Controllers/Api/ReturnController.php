<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProductReturn;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\ReturnService;
use Illuminate\Http\Request;

class ReturnController extends Controller
{
    public function __construct(private ReturnService $returnService)
    {
    }

    public function index(Request $request)
    {
        $query = ProductReturn::with(['items.product', 'user']);

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        return response()->json($query->latest()->paginate($request->get('per_page', 20)));
    }

    public function storeSaleReturn(Request $request, Sale $sale)
    {
        $data = $request->validate([
            'reason' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        try {
            $return = $this->returnService->createSaleReturn($sale, $data['items'], $data['reason'] ?? null, $request->user()->id);

            return response()->json(['message' => 'تم تسجيل مرتجع البيع بنجاح', 'return' => $return], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function storePurchaseReturn(Request $request, Purchase $purchase)
    {
        $data = $request->validate([
            'reason' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        try {
            $return = $this->returnService->createPurchaseReturn($purchase, $data['items'], $data['reason'] ?? null, $request->user()->id);

            return response()->json(['message' => 'تم تسجيل مرتجع الشراء بنجاح', 'return' => $return], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
