<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function __construct(private PaymentService $paymentService)
    {
    }

    public function index(Request $request)
    {
        $query = Supplier::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return response()->json($query->orderBy('name')->paginate($request->get('per_page', 20)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
        ]);

        $supplier = Supplier::create($data);

        return response()->json(['message' => 'تم إضافة المورد بنجاح', 'supplier' => $supplier], 201);
    }

    public function show(Supplier $supplier)
    {
        return response()->json($supplier->load(['purchases' => fn ($q) => $q->latest()->limit(20), 'payments' => fn ($q) => $q->latest()->limit(20)]));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
        ]);

        $supplier->update($data);

        return response()->json(['message' => 'تم تحديث بيانات المورد بنجاح', 'supplier' => $supplier]);
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->balance > 0) {
            return response()->json(['message' => 'لا يمكن حذف مورد له مستحقات غير مسددة'], 422);
        }
        $supplier->delete();

        return response()->json(['message' => 'تم حذف المورد بنجاح']);
    }

    /**
     * تسجيل دفعة للمورد
     */
    public function payPayment(Request $request, Supplier $supplier)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:255',
        ]);

        $payment = $this->paymentService->record($supplier, $data['amount'], 'pay', $request->user()->id, $data['notes'] ?? null);

        return response()->json([
            'message' => 'تم تسجيل الدفعة بنجاح',
            'payment' => $payment,
            'supplier' => $supplier->fresh(),
        ]);
    }
}
