<?php

namespace Tests\Feature;

use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Sale;
use Tests\TestCase;

class SaleApiTest extends TestCase
{
    private function salePayload(Product $product, array $overrides = []): array
    {
        return array_merge([
            'payment_type' => 'cash',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50, 'discount' => 0],
            ],
        ], $overrides);
    }

    public function test_cash_sale_calculates_totals_and_moves_stock(): void
    {
        $product = $this->product(['quantity' => 10, 'sale_price' => 50]);

        $response = $this->actingAsApi($this->user('admin'))
            ->postJson('/api/sales', $this->salePayload($product))
            ->assertCreated()
            ->assertJsonPath('sale.total', '100.00')
            ->assertJsonPath('sale.paid', '100.00')
            ->assertJsonPath('sale.remaining', '0.00')
            ->assertJsonPath('sale.status', 'completed');

        $sale = Sale::firstOrFail();
        $this->assertEquals('100.00', $sale->subtotal);
        $this->assertEquals('cash', $sale->payment_type);
        $this->assertEquals('SL-'.now()->format('Ymd').'-0001', $sale->invoice_number);
        $this->assertEquals('8.00', $product->fresh()->quantity);

        $movement = InventoryTransaction::where('reference_type', 'sale')->firstOrFail();
        $this->assertEquals('out', $movement->type);
        $this->assertEquals('2.00', $movement->quantity);
        $this->assertEquals('8.00', $movement->balance_after);
        $this->assertEquals($sale->id, $movement->reference_id);
    }

    public function test_invoice_numbers_increment_per_day(): void
    {
        $product = $this->product(['quantity' => 10]);
        $admin = $this->user('admin');

        $this->actingAsApi($admin)->postJson('/api/sales', $this->salePayload($product))->assertCreated();
        $this->actingAsApi($admin)->postJson('/api/sales', $this->salePayload($product))->assertCreated();

        $this->assertEquals(
            ['SL-'.now()->format('Ymd').'-0001', 'SL-'.now()->format('Ymd').'-0002'],
            Sale::orderBy('id')->pluck('invoice_number')->all()
        );
    }

    public function test_sale_applies_line_and_invoice_discounts(): void
    {
        $product = $this->product(['quantity' => 10]);

        $this->actingAsApi($this->user('admin'))
            ->postJson('/api/sales', [
                'payment_type' => 'cash',
                'discount' => 10,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50, 'discount' => 5],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('sale.subtotal', '95.00')
            ->assertJsonPath('sale.total', '85.00');
    }

    public function test_credit_sale_increases_customer_balance(): void
    {
        $customer = $this->customer(['balance' => 0]);
        $product = $this->product(['quantity' => 10]);

        $this->actingAsApi($this->user('admin'))
            ->postJson('/api/sales', [
                'payment_type' => 'credit',
                'customer_id' => $customer->id,
                'paid' => 40,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('sale.total', '100.00')
            ->assertJsonPath('sale.remaining', '60.00');

        $this->assertEquals('60.00', $customer->fresh()->balance);
    }

    public function test_sale_is_rejected_when_stock_is_not_enough(): void
    {
        $product = $this->product(['quantity' => 1]);

        $this->actingAsApi($this->user('admin'))
            ->postJson('/api/sales', $this->salePayload($product))
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'الكمية المتاحة من "'.$product->name.'" غير كافية (المتاح: 1.00)']);

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertEquals('1.00', $product->fresh()->quantity);
    }

    public function test_sale_requires_at_least_one_item(): void
    {
        $this->actingAsApi($this->user('admin'))
            ->postJson('/api/sales', ['payment_type' => 'cash', 'items' => []])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    public function test_cancelling_a_sale_returns_stock_and_customer_balance(): void
    {
        $customer = $this->customer(['balance' => 0]);
        $product = $this->product(['quantity' => 10]);
        $admin = $this->user('admin');

        $saleId = $this->actingAsApi($admin)->postJson('/api/sales', [
            'payment_type' => 'credit',
            'customer_id' => $customer->id,
            'paid' => 40,
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50]],
        ])->assertCreated()->json('sale.id');

        $this->actingAsApi($admin)
            ->postJson('/api/sales/'.$saleId.'/cancel')
            ->assertOk()
            ->assertJsonPath('sale.status', 'cancelled');

        $this->assertEquals('10.00', $product->fresh()->quantity);
        $this->assertEquals('0.00', $customer->fresh()->balance);

        $restock = InventoryTransaction::where('reference_type', 'sale_cancel')->firstOrFail();
        $this->assertEquals('in', $restock->type);
        $this->assertEquals('10.00', $restock->balance_after);
    }

    public function test_a_sale_cannot_be_cancelled_twice(): void
    {
        $product = $this->product(['quantity' => 10]);
        $admin = $this->user('admin');

        $saleId = $this->actingAsApi($admin)
            ->postJson('/api/sales', $this->salePayload($product))
            ->json('sale.id');

        $this->actingAsApi($admin)->postJson('/api/sales/'.$saleId.'/cancel')->assertOk();

        $this->actingAsApi($admin)
            ->postJson('/api/sales/'.$saleId.'/cancel')
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'هذه الفاتورة ملغاة مسبقًا']);

        $this->assertEquals('10.00', $product->fresh()->quantity);
    }

    public function test_cashier_can_sell_but_cannot_cancel(): void
    {
        $product = $this->product(['quantity' => 10]);
        $cashier = $this->user('cashier');

        $saleId = $this->actingAsApi($cashier)
            ->postJson('/api/sales', $this->salePayload($product))
            ->assertCreated()
            ->json('sale.id');

        $this->actingAsApi($cashier)
            ->postJson('/api/sales/'.$saleId.'/cancel')
            ->assertForbidden();
    }

    public function test_index_filters_and_show_load_items(): void
    {
        $product = $this->product(['quantity' => 10]);
        $admin = $this->user('admin');

        $saleId = $this->actingAsApi($admin)
            ->postJson('/api/sales', $this->salePayload($product))
            ->json('sale.id');

        $this->actingAsApi($admin)
            ->getJson('/api/sales?status=completed')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->actingAsApi($admin)
            ->getJson('/api/sales?status=cancelled')
            ->assertOk()
            ->assertJsonPath('total', 0);

        $this->actingAsApi($admin)
            ->getJson('/api/sales/'.$saleId)
            ->assertOk()
            ->assertJsonPath('id', $saleId)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.product.id', $product->id);
    }
}
