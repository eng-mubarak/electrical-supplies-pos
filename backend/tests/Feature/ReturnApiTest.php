<?php

namespace Tests\Feature;

use App\Models\ProductReturn;
use Tests\TestCase;

class ReturnApiTest extends TestCase
{
    public function test_sale_return_restores_stock_and_reduces_customer_debt(): void
    {
        $customer = $this->customer(['balance' => 0]);
        $product = $this->product(['quantity' => 10]);
        $admin = $this->user('admin');

        $saleId = $this->actingAsApi($admin)->postJson('/api/sales', [
            'payment_type' => 'credit',
            'customer_id' => $customer->id,
            'paid' => 0,
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50]],
        ])->json('sale.id');

        $this->assertEquals('100.00', $customer->fresh()->balance);
        $this->assertEquals('8.00', $product->fresh()->quantity);

        $this->actingAsApi($admin)
            ->postJson('/api/sales/'.$saleId.'/return', [
                'reason' => 'عيب صناعة',
                'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 50]],
            ])
            ->assertCreated()
            ->assertJsonPath('return.total', '50.00')
            ->assertJsonPath('return.type', 'sale');

        $this->assertEquals('9.00', $product->fresh()->quantity);
        $this->assertEquals('50.00', $customer->fresh()->balance);
        $this->assertDatabaseHas('return_items', ['product_id' => $product->id, 'quantity' => 1]);
    }

    public function test_purchase_return_removes_stock_and_reduces_supplier_balance(): void
    {
        $supplier = $this->supplier(['balance' => 0]);
        $product = $this->product(['quantity' => 10]);
        $admin = $this->user('admin');

        $purchaseId = $this->actingAsApi($admin)->postJson('/api/purchases', [
            'supplier_id' => $supplier->id,
            'paid' => 100,
            'items' => [['product_id' => $product->id, 'quantity' => 5, 'unit_price' => 45]],
        ])->json('purchase.id');

        $this->assertEquals('125.00', $supplier->fresh()->balance);
        $this->assertEquals('15.00', $product->fresh()->quantity);

        $this->actingAsApi($admin)
            ->postJson('/api/purchases/'.$purchaseId.'/return', [
                'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 45]],
            ])
            ->assertCreated()
            ->assertJsonPath('return.total', '90.00')
            ->assertJsonPath('return.type', 'purchase');

        $this->assertEquals('13.00', $product->fresh()->quantity);
        $this->assertEquals('35.00', $supplier->fresh()->balance);
    }

    public function test_purchase_return_cannot_exceed_available_stock(): void
    {
        $supplier = $this->supplier();
        $product = $this->product(['quantity' => 0]);
        $admin = $this->user('admin');

        $purchaseId = $this->actingAsApi($admin)->postJson('/api/purchases', [
            'supplier_id' => $supplier->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 45]],
        ])->json('purchase.id');

        // بعد بيع الكمية كلها يصبح المخزون صفرًا
        $this->actingAsApi($admin)->postJson('/api/sales', [
            'payment_type' => 'cash',
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 50]],
        ])->assertCreated();

        $this->actingAsApi($admin)
            ->postJson('/api/purchases/'.$purchaseId.'/return', [
                'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 45]],
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('returns', 0);
    }

    public function test_returns_index_can_be_filtered_by_type(): void
    {
        $product = $this->product(['quantity' => 10]);
        $admin = $this->user('admin');

        $saleId = $this->actingAsApi($admin)->postJson('/api/sales', [
            'payment_type' => 'cash',
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50]],
        ])->json('sale.id');

        $this->actingAsApi($admin)->postJson('/api/sales/'.$saleId.'/return', [
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 50]],
        ])->assertCreated();

        $this->assertEquals(1, ProductReturn::count());

        $this->actingAsApi($admin)
            ->getJson('/api/returns?type=sale')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->actingAsApi($admin)
            ->getJson('/api/returns?type=purchase')
            ->assertOk()
            ->assertJsonPath('total', 0);
    }
}
