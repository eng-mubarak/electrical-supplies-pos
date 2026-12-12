<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\ReturnItem;
use App\Models\Sale;
use App\Models\Purchase;
use Illuminate\Support\Facades\DB;

class ReturnService
{
    public function __construct(
        private InventoryService $inventoryService,
        private PaymentService $paymentService,
    ) {
    }

    /**
     * مرتجع بيع: عميل يرجع منتجات كان اشتراها.
     * - يعيد الكمية للمخزون (stockIn)
     * - يقلل رصيد مديونية العميل إذا كان البيع آجل
     * $items = [ ['product_id'=>1, 'quantity'=>2, 'unit_price'=>50], ... ]
     */
    public function createSaleReturn(Sale $sale, array $items, ?string $reason, int $userId): ProductReturn
    {
        return DB::transaction(function () use ($sale, $items, $reason, $userId) {
            $total = 0;
            $return = ProductReturn::create([
                'type' => 'sale',
                'reference_id' => $sale->id,
                'user_id' => $userId,
                'total' => 0,
                'reason' => $reason,
            ]);

            foreach ($items as $item) {
                $product = Product::findOrFail($item['product_id']);
                $lineTotal = $item['quantity'] * $item['unit_price'];
                $total += $lineTotal;

                ReturnItem::create([
                    'return_id' => $return->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $lineTotal,
                ]);

                $this->inventoryService->stockIn(
                    $product,
                    $item['quantity'],
                    'return_sale',
                    $return->id,
                    $userId,
                    "مرتجع بيع لفاتورة {$sale->invoice_number}"
                );
            }

            $return->update(['total' => $total]);

            // تقليل مديونية العميل إذا كان البيع آجل
            if ($sale->payment_type === 'credit' && $sale->customer_id) {
                $this->paymentService->decreaseBalance($sale->customer, $total);
            }

            return $return->load('items.product');
        });
    }

    /**
     * مرتجع شراء: إرجاع منتجات للمورد.
     * - يخصم الكمية من المخزون (stockOut)
     * - يقلل مبلغ استحقاق المورد
     */
    public function createPurchaseReturn(Purchase $purchase, array $items, ?string $reason, int $userId): ProductReturn
    {
        return DB::transaction(function () use ($purchase, $items, $reason, $userId) {
            $total = 0;
            $return = ProductReturn::create([
                'type' => 'purchase',
                'reference_id' => $purchase->id,
                'user_id' => $userId,
                'total' => 0,
                'reason' => $reason,
            ]);

            foreach ($items as $item) {
                $product = Product::findOrFail($item['product_id']);
                $lineTotal = $item['quantity'] * $item['unit_price'];
                $total += $lineTotal;

                ReturnItem::create([
                    'return_id' => $return->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $lineTotal,
                ]);

                $this->inventoryService->stockOut(
                    $product,
                    $item['quantity'],
                    'return_purchase',
                    $return->id,
                    $userId,
                    "مرتجع شراء لفاتورة {$purchase->invoice_number}"
                );
            }

            $return->update(['total' => $total]);

            if ($purchase->remaining > 0 || $purchase->paid > 0) {
                $this->paymentService->decreaseBalance($purchase->supplier, $total);
            }

            return $return->load('items.product');
        });
    }
}
