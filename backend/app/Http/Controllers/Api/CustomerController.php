<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(private PaymentService $paymentService)
    {
    }

    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('has_debt')) {
            $query->where('balance', '>', 0);
        }

        return response()->json($query->orderBy('name')->paginate($request->get('per_page', 20)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50|unique:customers,phone',
            'address' => 'nullable|string|max:255',
        ]);

        $customer = Customer::create($data);

        return response()->json(['message' => 'تم إضافة العميل بنجاح', 'customer' => $customer], 201);
    }

    public function show(Customer $customer)
    {
        return response()->json($customer->load(['sales' => fn ($q) => $q->latest()->limit(20), 'payments' => fn ($q) => $q->latest()->limit(20)]));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50|unique:customers,phone,'.$customer->id,
            'address' => 'nullable|string|max:255',
        ]);

        $customer->update($data);

        return response()->json(['message' => 'تم تحديث بيانات العميل بنجاح', 'customer' => $customer]);
    }

    public function destroy(Customer $customer)
    {
        if ($customer->balance > 0) {
            return response()->json(['message' => 'لا يمكن حذف عميل عليه مديونية مستحقة'], 422);
        }
        $customer->delete();

        return response()->json(['message' => 'تم حذف العميل بنجاح']);
    }

    /**
     * تسجيل تحصيل دفعة من العميل (سداد دين)
     */
    public function collectPayment(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:255',
        ]);

        $payment = $this->paymentService->record($customer, $data['amount'], 'collect', $request->user()->id, $data['notes'] ?? null);

        return response()->json([
            'message' => 'تم تسجيل التحصيل بنجاح',
            'payment' => $payment,
            'customer' => $customer->fresh(),
        ]);
    }
}
