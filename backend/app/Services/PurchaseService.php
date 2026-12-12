<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        private InventoryService $inventoryService,
        private PaymentService $paymentService,
    ) {
    }

    /**
     * إنشاء فاتورة شراء: يضيف الكميات للمخزون تلقائيًا ويحدث رصيد المورد إذا لم يُسدد بالكامل
     * $items = [ ['product_id'=>1, 'quantity'=>10, 'unit_price'=>40], ... ]
     */
    public function create(array $data, int $userId): Purchase
    {
        return DB::transaction(function () use ($data, $userId) {
            $subtotal = 0;
            $itemsToCreate = [];

            foreach ($data['items'] as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                $quantity = (float) $item['quantity'];
                $unitPrice = (float) $item['unit_price'];
                $lineTotal = $quantity * $unitPrice;

                $itemsToCreate[] = compact('product', 'quantity', 'unitPrice', 'lineTotal');
                $subtotal += $lineTotal;
            }

            $discount = (float) ($data['discount'] ?? 0);
            $total = max($subtotal - $discount, 0);
            $paid = (float) ($data['paid'] ?? $total);
            $remaining = max($total - $paid, 0);

            $purchase = Purchase::create([
                'invoice_number' => Purchase::generateInvoiceNumber(),
                'supplier_id' => $data['supplier_id'],
                'user_id' => $userId,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'paid' => $paid,
                'remaining' => $remaining,
                'status' => 'completed',
            ]);

            foreach ($itemsToCreate as $item) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unitPrice'],
                    'total' => $item['lineTotal'],
                ]);

                // إضافة الكمية للمخزون تلقائيًا
                $this->inventoryService->stockIn(
                    $item['product'],
                    $item['quantity'],
                    'purchase',
                    $purchase->id,
                    $userId,
                    "فاتورة شراء رقم {$purchase->invoice_number}"
                );

                // تحديث سعر الشراء الحالي للمنتج (اختياري لكن منطقي عمليًا)
                $item['product']->update(['purchase_price' => $item['unitPrice']]);
            }

            if ($remaining > 0) {
                $this->paymentService->increaseBalance($purchase->supplier, $remaining);
            }

            return $purchase->load(['items.product', 'supplier', 'user']);
        });
    }

    public function cancel(Purchase $purchase, int $userId): Purchase
    {
        return DB::transaction(function () use ($purchase, $userId) {
            if ($purchase->status === 'cancelled') {
                throw new \Exception('هذه الفاتورة ملغاة مسبقًا');
            }

            foreach ($purchase->items as $item) {
                // إخراج الكمية من المخزون (عكس عملية الشراء)
                $this->inventoryService->stockOut(
                    $item->product,
                    $item->quantity,
                    'purchase_cancel',
                    $purchase->id,
                    $userId,
                    "إلغاء فاتورة شراء رقم {$purchase->invoice_number}"
                );
            }

            if ($purchase->remaining > 0) {
                $this->paymentService->decreaseBalance($purchase->supplier, $purchase->remaining);
            }

            $purchase->update(['status' => 'cancelled']);

            return $purchase->fresh(['items.product', 'supplier']);
        });
    }
}
