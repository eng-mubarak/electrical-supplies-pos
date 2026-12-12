<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function dateRange(Request $request): array
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to = $request->get('to', now()->toDateString());

        return [$from, $to];
    }

    /**
     * تقرير المبيعات خلال فترة معينة
     */
    public function sales(Request $request)
    {
        [$from, $to] = $this->dateRange($request);

        $query = Sale::whereBetween('created_at', ["{$from} 00:00:00", "{$to} 23:59:59"])->where('status', 'completed');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $sales = (clone $query)->with(['customer', 'user'])->latest()->get();

        return response()->json([
            'from' => $from,
            'to' => $to,
            'total_sales' => $sales->sum('total'),
            'total_invoices' => $sales->count(),
            'total_discount' => $sales->sum('discount'),
            'cash_total' => $sales->where('payment_type', 'cash')->sum('total'),
            'credit_total' => $sales->where('payment_type', 'credit')->sum('total'),
            'sales' => $sales,
        ]);
    }

    /**
     * تقرير المشتريات خلال فترة معينة
     */
    public function purchases(Request $request)
    {
        [$from, $to] = $this->dateRange($request);

        $purchases = Purchase::whereBetween('created_at', ["{$from} 00:00:00", "{$to} 23:59:59"])
            ->where('status', 'completed')
            ->with(['supplier', 'user'])
            ->latest()
            ->get();

        return response()->json([
            'from' => $from,
            'to' => $to,
            'total_purchases' => $purchases->sum('total'),
            'total_invoices' => $purchases->count(),
            'total_remaining' => $purchases->sum('remaining'),
            'purchases' => $purchases,
        ]);
    }

    /**
     * تقرير الأرباح: (سعر البيع - سعر الشراء وقت البيع) × الكمية
     */
    public function profit(Request $request)
    {
        [$from, $to] = $this->dateRange($request);

        $items = SaleItem::whereHas('sale', function ($q) use ($from, $to) {
            $q->whereBetween('created_at', ["{$from} 00:00:00", "{$to} 23:59:59"])->where('status', 'completed');
        })
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->selectRaw('products.id, products.name,
                SUM(sale_items.quantity) as total_quantity,
                SUM(sale_items.total) as total_revenue,
                SUM(products.purchase_price * sale_items.quantity) as total_cost,
                SUM(sale_items.total - (products.purchase_price * sale_items.quantity)) as profit')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('profit')
            ->get();

        return response()->json([
            'from' => $from,
            'to' => $to,
            'total_revenue' => round($items->sum('total_revenue'), 2),
            'total_cost' => round($items->sum('total_cost'), 2),
            'total_profit' => round($items->sum('profit'), 2),
            'products' => $items,
        ]);
    }

    /**
     * تقرير المنتجات الأكثر / الأقل مبيعًا
     */
    public function productPerformance(Request $request)
    {
        [$from, $to] = $this->dateRange($request);
        $order = $request->get('order', 'desc'); // desc = الأكثر مبيعًا, asc = الأقل مبيعًا

        $items = SaleItem::whereHas('sale', function ($q) use ($from, $to) {
            $q->whereBetween('created_at', ["{$from} 00:00:00", "{$to} 23:59:59"])->where('status', 'completed');
        })
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->selectRaw('products.id, products.name, products.sku, SUM(sale_items.quantity) as total_quantity, SUM(sale_items.total) as total_revenue')
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderBy('total_quantity', $order)
            ->limit($request->get('limit', 20))
            ->get();

        return response()->json(['from' => $from, 'to' => $to, 'products' => $items]);
    }

    /**
     * تقرير حركة منتج معيّن (مبيعات، مشتريات، مرتجعات، حركة مخزون)
     */
    public function productMovement(Request $request, Product $product)
    {
        [$from, $to] = $this->dateRange($request);

        $transactions = InventoryTransaction::where('product_id', $product->id)
            ->whereBetween('created_at', ["{$from} 00:00:00", "{$to} 23:59:59"])
            ->with('user:id,name')
            ->latest()
            ->get();

        return response()->json([
            'product' => $product,
            'from' => $from,
            'to' => $to,
            'transactions' => $transactions,
        ]);
    }

    /**
     * تقرير العملاء والمديونيات
     */
    public function customersDebt()
    {
        $customers = Customer::where('balance', '>', 0)->orderByDesc('balance')->get();

        return response()->json([
            'total_debt' => $customers->sum('balance'),
            'customers' => $customers,
        ]);
    }

    /**
     * تقرير الموردين والمستحقات
     */
    public function suppliersDebt()
    {
        $suppliers = Supplier::where('balance', '>', 0)->orderByDesc('balance')->get();

        return response()->json([
            'total_payable' => $suppliers->sum('balance'),
            'suppliers' => $suppliers,
        ]);
    }

    /**
     * تقرير المرتجعات
     */
    public function returns(Request $request)
    {
        [$from, $to] = $this->dateRange($request);

        $returns = ProductReturn::whereBetween('created_at', ["{$from} 00:00:00", "{$to} 23:59:59"])
            ->with(['items.product', 'user'])
            ->latest()
            ->get();

        return response()->json([
            'from' => $from,
            'to' => $to,
            'total_sale_returns' => $returns->where('type', 'sale')->sum('total'),
            'total_purchase_returns' => $returns->where('type', 'purchase')->sum('total'),
            'returns' => $returns,
        ]);
    }

    /**
     * تقرير المبيعات مجمّعة حسب المستخدم (الكاشير)
     */
    public function salesByUser(Request $request)
    {
        [$from, $to] = $this->dateRange($request);

        // أسماء الأعمدة مؤهلة بجدول sales لأن جدول users فيه created_at أيضًا
        $data = Sale::whereBetween('sales.created_at', ["{$from} 00:00:00", "{$to} 23:59:59"])
            ->where('sales.status', 'completed')
            ->join('users', 'users.id', '=', 'sales.user_id')
            ->selectRaw('users.id, users.name, COUNT(sales.id) as invoices_count, SUM(sales.total) as total_sales')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_sales')
            ->get();

        return response()->json(['from' => $from, 'to' => $to, 'data' => $data]);
    }
}
