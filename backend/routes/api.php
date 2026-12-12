<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReturnController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\UnitController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - نظام إدارة محل الأدوات الكهربائية
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1'); // 6 محاولات كل دقيقة

// Protected routes (تتطلب تسجيل دخول)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // ==================== المنتجات ====================
    Route::get('/products', [ProductController::class, 'index'])->middleware('permission:products.view');
    Route::get('/products/quick-search', [ProductController::class, 'quickSearch']); // متاح لكل مستخدم مسجل دخول (يُستخدم في POS)
    Route::get('/products/barcode/{barcode}', [ProductController::class, 'findByBarcode']);
    Route::get('/products/{product}', [ProductController::class, 'show'])->middleware('permission:products.view');
    Route::post('/products', [ProductController::class, 'store'])->middleware('permission:products.create');
    Route::put('/products/{product}', [ProductController::class, 'update'])->middleware('permission:products.edit');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->middleware('permission:products.delete');

    // ==================== التصنيفات / الماركات / الوحدات ====================
    Route::apiResource('categories', CategoryController::class)->except(['show'])->middleware('permission:products.view');
    Route::apiResource('brands', BrandController::class)->except(['show'])->middleware('permission:products.view');
    Route::apiResource('units', UnitController::class)->only(['index', 'store', 'destroy'])->middleware('permission:products.view');

    // ==================== المخزون ====================
    Route::get('/inventory/transactions', [InventoryController::class, 'transactions'])->middleware('permission:products.view');
    Route::get('/inventory/stock-report', [InventoryController::class, 'stockReport'])->middleware('permission:products.view');
    Route::get('/inventory/low-stock', [InventoryController::class, 'lowStock'])->middleware('permission:products.view');
    Route::post('/inventory/{product}/adjust', [InventoryController::class, 'adjust'])->middleware('permission:products.edit');

    // ==================== العملاء ====================
    Route::apiResource('customers', CustomerController::class)->middleware('permission:customers.manage');
    Route::post('/customers/{customer}/collect-payment', [CustomerController::class, 'collectPayment'])->middleware('permission:customers.collect_payment');

    // ==================== الموردين ====================
    Route::apiResource('suppliers', SupplierController::class)->middleware('permission:suppliers.manage');
    Route::post('/suppliers/{supplier}/pay-payment', [SupplierController::class, 'payPayment'])->middleware('permission:suppliers.pay_payment');

    // ==================== المبيعات / POS ====================
    Route::get('/sales', [SaleController::class, 'index'])->middleware('permission:reports.view');
    Route::post('/sales', [SaleController::class, 'store'])->middleware('permission:sales.create');
    Route::get('/sales/{sale}', [SaleController::class, 'show']); // متاح لأي مستخدم مسجل دخول لعرض/طباعة فاتورته
    Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel'])->middleware('permission:sales.delete');

    // ==================== المشتريات ====================
    Route::get('/purchases', [PurchaseController::class, 'index'])->middleware('permission:reports.view');
    Route::post('/purchases', [PurchaseController::class, 'store'])->middleware('permission:purchases.create');
    Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->middleware('permission:purchases.create');
    Route::post('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->middleware('permission:purchases.delete');

    // ==================== المرتجعات ====================
    Route::get('/returns', [ReturnController::class, 'index'])->middleware('permission:reports.view');
    Route::post('/sales/{sale}/return', [ReturnController::class, 'storeSaleReturn'])->middleware('permission:sales.return');
    Route::post('/purchases/{purchase}/return', [ReturnController::class, 'storePurchaseReturn'])->middleware('permission:purchases.return');

    // ==================== لوحة التحكم ====================
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // ==================== التقارير ====================
    Route::prefix('reports')->middleware('permission:reports.view')->group(function () {
        Route::get('/sales', [ReportController::class, 'sales']);
        Route::get('/purchases', [ReportController::class, 'purchases']);
        Route::get('/profit', [ReportController::class, 'profit']);
        Route::get('/product-performance', [ReportController::class, 'productPerformance']);
        Route::get('/product-movement/{product}', [ReportController::class, 'productMovement']);
        Route::get('/customers-debt', [ReportController::class, 'customersDebt']);
        Route::get('/suppliers-debt', [ReportController::class, 'suppliersDebt']);
        Route::get('/returns', [ReportController::class, 'returns']);
        Route::get('/sales-by-user', [ReportController::class, 'salesByUser']);
    });

    // ==================== المستخدمين والصلاحيات ====================
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);

        Route::get('/roles', [UserController::class, 'roles']);
        Route::put('/roles/{role}/permissions', [UserController::class, 'updateRolePermissions']);
        Route::get('/permissions', [PermissionController::class, 'index']);
    });
});
