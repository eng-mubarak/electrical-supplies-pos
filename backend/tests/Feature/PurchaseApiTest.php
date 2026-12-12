<?php

namespace Tests\Feature;

use App\Models\InventoryTransaction;
use App\Models\Purchase;
use Tests\TestCase;

class PurchaseApiTest extends TestCase
{
    public function test_purchase_adds_stock_and_tracks_supplier_balance(): void
    {
        $supplier = $this->supplier(['balance' => 0]);
        $product = $this->product(['quantity' => 10, 'purchase_price' => 40]);

        $this->actingAsApi($this->user('admin'))
            ->postJson('/api/purchases', [
                'supplier_id' => $supplier->id,
                'paid' => 100,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 5, 'unit_price' => 45],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('purchase.subtotal', '225.00')
            ->assertJsonPath('purchase.total', '225.00')
            ->assertJsonPath('purchase.remaining', '125.00');

        $purchase = Purchase::firstOrFail();
        $this->assertEquals('PU-'.now()->format('Ymd').'-0001', $purchase->invoice_number);
        $this->assertEquals('125.00', $supplier->fresh()->balance);
        $this->assertEquals('15.00', $product->fresh()->quantity);
        $this->assertEquals('45.00', $product->fresh()->purchase_price);

        $movement = InventoryTransaction::where('reference_type', 'purchase')->firstOrFail();
        $this->assertEquals('in', $movement->type);
        $this->assertEquals('15.00', $movement->balance_after);
    }

    public function test_fully_paid_purchase_does_not_change_supplier_balance(): void
    {
        $supplier = $this->supplier(['balance' => 0]);
        $product = $this->product(['quantity' => 0]);

        $this->actingAsApi($this->user('admin'))
            ->postJson('/api/purchases', [
                'supplier_id' => $supplier->id,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 45],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('purchase.remaining', '0.00');

        $this->assertEquals('0.00', $supplier->fresh()->balance);
        $this->assertEquals('2.00', $product->fresh()->quantity);
    }

    public function test_cancelling_a_purchase_removes_stock_and_balance(): void
    {
        $supplier = $this->supplier(['balance' => 0]);
        $product = $this->product(['quantity' => 10]);
        $admin = $this->user('admin');

        $purchaseId = $this->actingAsApi($admin)->postJson('/api/purchases', [
            'supplier_id' => $supplier->id,
            'paid' => 100,
            'items' => [['product_id' => $product->id, 'quantity' => 5, 'unit_price' => 45]],
        ])->json('purchase.id');

        $this->actingAsApi($admin)
            ->postJson('/api/purchases/'.$purchaseId.'/cancel')
            ->assertOk()
            ->assertJsonPath('purchase.status', 'cancelled');

        $this->assertEquals('10.00', $product->fresh()->quantity);
        $this->assertEquals('0.00', $supplier->fresh()->balance);

        $this->actingAsApi($admin)
            ->postJson('/api/purchases/'.$purchaseId.'/cancel')
            ->assertStatus(422);
    }

    public function test_purchase_requires_a_supplier_and_items(): void
    {
        $this->actingAsApi($this->user('admin'))
            ->postJson('/api/purchases', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['supplier_id', 'items']);
    }

    public function test_cashier_cannot_create_a_purchase(): void
    {
        $product = $this->product();

        $this->actingAsApi($this->user('cashier'))
            ->postJson('/api/purchases', [
                'supplier_id' => $this->supplier()->id,
                'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10]],
            ])
            ->assertForbidden();
    }

    public function test_index_and_show_return_purchase_details(): void
    {
        $supplier = $this->supplier();
        $product = $this->product(['quantity' => 5]);
        $admin = $this->user('admin');

        $purchaseId = $this->actingAsApi($admin)->postJson('/api/purchases', [
            'supplier_id' => $supplier->id,
            'items' => [['product_id' => $product->id, 'quantity' => 3, 'unit_price' => 45]],
        ])->json('purchase.id');

        $this->actingAsApi($admin)
            ->getJson('/api/purchases?supplier_id='.$supplier->id)
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->actingAsApi($admin)
            ->getJson('/api/purchases/'.$purchaseId)
            ->assertOk()
            ->assertJsonPath('id', $purchaseId)
            ->assertJsonCount(1, 'items');
    }
}
