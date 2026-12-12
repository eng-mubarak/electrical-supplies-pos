<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $weekStart = now()->startOfWeek()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        $todaySales = Sale::whereDate('created_at', $today)->where('status', 'completed');
        $weekSales = Sale::whereDate('created_at', '>=', $weekStart)->where('status', 'completed');
        $monthSales = Sale::whereDate('created_at', '>=', $monthStart)->where('status', 'completed');

        // إجمالي الأرباح اليوم = مجموع (سعر البيع - سعر الشراء) × الكمية لكل عنصر بيع اليوم
        $todayProfit = SaleItem::whereHas('sale', fn ($q) => $q->whereDate('created_at', $today)->where('status', 'completed'))
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->selectRaw('SUM((sale_items.unit_price - products.purchase_price) * sale_items.quantity - sale_items.discount) as profit')
            ->value('profit') ?? 0;

        $stockValue = Product::where('is_active', true)
            ->selectRaw('SUM(quantity * purchase_price) as value')
            ->value('value') ?? 0;

        $lowStockProducts = Product::where('is_active', true)
            ->whereColumn('quantity', '<=', 'min_quantity')
            ->orderBy('quantity')
            ->limit(10)
            ->get(['id', 'name', 'quantity', 'min_quantity']);

        $topProducts = SaleItem::whereHas('sale', fn ($q) => $q->where('status', 'completed'))
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->selectRaw('products.id, products.name, SUM(sale_items.quantity) as total_quantity')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get();

        $recentSales = Sale::with(['customer', 'user'])->latest()->limit(8)->get();

        // مبيعات آخر 7 أيام (للرسم البياني)
        $salesChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $dayTotal = Sale::whereDate('created_at', $date)->where('status', 'completed')->sum('total');
            $salesChart[] = ['date' => $date, 'total' => (float) $dayTotal];
        }

        return response()->json([
            'today_sales_total' => (float) $todaySales->sum('total'),
            'today_invoices_count' => $todaySales->count(),
            'today_profit' => round((float) $todayProfit, 2),
            'stock_value' => round((float) $stockValue, 2),
            'week_sales_total' => (float) $weekSales->sum('total'),
            'month_sales_total' => (float) $monthSales->sum('total'),
            'low_stock_products' => $lowStockProducts,
            'top_products' => $topProducts,
            'recent_sales' => $recentSales,
            'sales_chart' => $salesChart,
        ]);
    }
}
