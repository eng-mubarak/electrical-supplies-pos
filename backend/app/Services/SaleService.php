<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SaleService
{
    public function __construct(
        private InventoryService $inventoryService,
        private PaymentService $paymentService,
    ) {
    }

    /**
     * إنشاء فاتورة بيع كاملة:
     * - يتحقق من توفر الكمية لكل منتج
     * - يخصم المخزون تلقائيًا لكل منتج
     * - يحسب الإجمالي والمتبقي
     * - يحدث رصيد العميل إذا كان البيع آجل
     * كل هذا داخل Database Transaction واحدة (إما ينجح الكل أو يفشل الكل)
     *
     * $items = [ ['product_id' => 1, 'quantity' => 2, 'unit_price' => 50, 'discount' => 0], ... ]
     */
    public function create(array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId) {
            $subtotal = 0;
            $itemsToCreate = [];

            foreach ($data['items'] as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                $quantity = (float) $item['quantity'];
                $unitPrice = (float) $item['unit_price'];
                $itemDiscount = (float) ($item['discount'] ?? 0);
                $lineTotal = ($quantity * $unitPrice) - $itemDiscount;

                $itemsToCreate[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount' => $itemDiscount,
                    'total' => $lineTotal,
                ];

                $subtotal += $lineTotal;
            }

            $discount = (float) ($data['discount'] ?? 0);
            $total = max($subtotal - $discount, 0);
            $paid = (float) ($data['paid'] ?? $total);
            $paymentType = $data['payment_type'] ?? 'cash';
            $remaining = $paymentType === 'credit' ? max($total - $paid, 0) : 0;

            $sale = Sale::create([
                'invoice_number' => Sale::generateInvoiceNumber(),
                'customer_id' => $data['customer_id'] ?? null,
                'user_id' => $userId,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'paid' => $paymentType === 'credit' ? $paid : $total,
                'remaining' => $remaining,
                'payment_type' => $paymentType,
                'status' => 'completed',
            ]);

            foreach ($itemsToCreate as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount' => $item['discount'],
                    'total' => $item['total'],
                ]);

                // خصم المخزون تلقائيًا
                $this->inventoryService->stockOut(
                    $item['product'],
                    $item['quantity'],
                    'sale',
                    $sale->id,
                    $userId,
                    "فاتورة بيع رقم {$sale->invoice_number}"
                );
            }

            // إذا كان البيع آجل، تحديث رصيد العميل بالمبلغ المتبقي
            if ($paymentType === 'credit' && $sale->customer_id && $remaining > 0) {
                $this->paymentService->increaseBalance($sale->customer, $remaining);
            }

            return $sale->load(['items.product', 'customer', 'user']);
        });
    }

    /**
     * إلغاء فاتورة بيع: يعيد الكميات للمخزون ويصحح رصيد العميل
     */
    public function cancel(Sale $sale, int $userId): Sale
    {
        return DB::transaction(function () use ($sale, $userId) {
            if ($sale->status === 'cancelled') {
                throw new \Exception('هذه الفاتورة ملغاة مسبقًا');
            }

            foreach ($sale->items as $item) {
                $this->inventoryService->stockIn(
                    $item->product,
                    $item->quantity,
                    'sale_cancel',
                    $sale->id,
                    $userId,
                    "إلغاء فاتورة بيع رقم {$sale->invoice_number}"
                );
            }

            if ($sale->payment_type === 'credit' && $sale->customer_id && $sale->remaining > 0) {
                $this->paymentService->decreaseBalance($sale->customer, $sale->remaining);
            }

            $sale->update(['status' => 'cancelled']);

            return $sale->fresh(['items.product', 'customer']);
        });
    }
}
