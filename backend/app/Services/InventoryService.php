<?php

namespace App\Services;

use App\Models\InventoryTransaction;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * تسجيل حركة "دخول" للمخزون (شراء، مرتجع بيع، تعديل جرد بالزيادة)
     * وتحديث كمية المنتج تلقائيًا.
     */
    public function stockIn(Product $product, float $quantity, string $referenceType, ?int $referenceId = null, ?int $userId = null, ?string $note = null): InventoryTransaction
    {
        return DB::transaction(function () use ($product, $quantity, $referenceType, $referenceId, $userId, $note) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $product->quantity += $quantity;
            $product->save();

            return InventoryTransaction::create([
                'product_id' => $product->id,
                'type' => 'in',
                'quantity' => $quantity,
                'balance_after' => $product->quantity,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'user_id' => $userId,
                'note' => $note,
            ]);
        });
    }

    /**
     * تسجيل حركة "خروج" من المخزون (بيع، مرتجع شراء، تعديل جرد بالنقص)
     * وتحديث كمية المنتج تلقائيًا. يمنع الكمية السالبة.
     */
    public function stockOut(Product $product, float $quantity, string $referenceType, ?int $referenceId = null, ?int $userId = null, ?string $note = null): InventoryTransaction
    {
        return DB::transaction(function () use ($product, $quantity, $referenceType, $referenceId, $userId, $note) {
            $product = Product::lockForUpdate()->findOrFail($product->id);

            if ($product->quantity < $quantity) {
                throw new \Exception("الكمية المتاحة من \"{$product->name}\" غير كافية (المتاح: {$product->quantity})");
            }

            $product->quantity -= $quantity;
            $product->save();

            return InventoryTransaction::create([
                'product_id' => $product->id,
                'type' => 'out',
                'quantity' => $quantity,
                'balance_after' => $product->quantity,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'user_id' => $userId,
                'note' => $note,
            ]);
        });
    }

    /**
     * تعديل جرد مباشر: تحديد الكمية الجديدة يدويًا (Stock Adjustment)
     */
    public function adjustTo(Product $product, float $newQuantity, ?int $userId = null, ?string $note = null): InventoryTransaction
    {
        return DB::transaction(function () use ($product, $newQuantity, $userId, $note) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $diff = $newQuantity - $product->quantity;
            $product->quantity = $newQuantity;
            $product->save();

            return InventoryTransaction::create([
                'product_id' => $product->id,
                'type' => 'adjustment',
                'quantity' => abs($diff),
                'balance_after' => $product->quantity,
                'reference_type' => 'manual',
                'user_id' => $userId,
                'note' => $note ?? 'تعديل جرد يدوي',
            ]);
        });
    }
}
