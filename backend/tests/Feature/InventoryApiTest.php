<?php

namespace Tests\Feature;

use App\Models\InventoryTransaction;
use Tests\TestCase;

class InventoryApiTest extends TestCase
{
    public function test_transactions_can_be_filtered_by_product(): void
    {
        $product = $this->product(['quantity' => 10]);
        $other = $this->product(['quantity' => 5]);
        $admin = $this->user('admin');

        $this->actingAsApi($admin)->postJson('/api/inventory/'.$product->id.'/adjust', ['quantity' => 7])->assertOk();

        $response = $this->actingAsApi($admin)
            ->getJson('/api/inventory/transactions?product_id='.$product->id)
            ->assertOk()
            ->assertJsonStructure(['data', 'total']);

        $this->assertEquals(1, $response->json('total'));
        $this->assertEquals($product->id, $response->json('data.0.product_id'));

        $this->actingAsApi($admin)
            ->getJson('/api/inventory/transactions')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->assertEquals(5.00, (float) $other->fresh()->quantity);
    }

    public function test_stock_report_values_the_whole_warehouse(): void
    {
        $this->product(['quantity' => 10, 'purchase_price' => 40]);
        $this->product(['quantity' => 1, 'purchase_price' => 40, 'min_quantity' => 5]);

        $response = $this->actingAsApi($this->user('admin'))
            ->getJson('/api/inventory/stock-report')
            ->assertOk()
            ->assertJsonStructure(['products', 'total_stock_value', 'low_stock_count']);

        $this->assertEquals(440.0, (float) $response->json('total_stock_value'));
        $this->assertEquals(1, $response->json('low_stock_count'));
        $this->assertEquals(400.0, (float) $response->json('products.0.stock_value'));
    }

    public function test_low_stock_endpoint_returns_only_products_at_or_below_minimum(): void
    {
        $low = $this->product(['quantity' => 2, 'min_quantity' => 2]);
        $this->product(['quantity' => 20, 'min_quantity' => 2]);

        $response = $this->actingAsApi($this->user('admin'))
            ->getJson('/api/inventory/low-stock')
            ->assertOk()
            ->assertJsonCount(1);

        $this->assertEquals($low->id, $response->json('0.id'));
    }

    public function test_adjustment_sets_quantity_and_logs_the_difference(): void
    {
        $product = $this->product(['quantity' => 10]);

        $this->actingAsApi($this->user('admin'))
            ->postJson('/api/inventory/'.$product->id.'/adjust', ['quantity' => 7, 'note' => 'جرد شهري'])
            ->assertOk()
            ->assertJsonPath('product.quantity', '7.00');

        $movement = InventoryTransaction::firstOrFail();
        $this->assertEquals('adjustment', $movement->type);
        $this->assertEquals('3.00', $movement->quantity);
        $this->assertEquals('7.00', $movement->balance_after);
        $this->assertEquals('جرد شهري', $movement->note);
    }

    public function test_adjustment_validates_the_new_quantity(): void
    {
        $product = $this->product();

        $this->actingAsApi($this->user('admin'))
            ->postJson('/api/inventory/'.$product->id.'/adjust', ['quantity' => -5])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);
    }
}
