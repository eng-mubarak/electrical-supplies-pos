<?php

namespace Tests\Feature;

use Tests\TestCase;

class ReportApiTest extends TestCase
{
    private function range(): string
    {
        return 'from='.now()->subDay()->toDateString().'&to='.now()->addDay()->toDateString();
    }

    private function sellTwoUnits(\App\Models\User $admin, array $productOverrides = []): \App\Models\Product
    {
        $product = $this->product(array_merge(['quantity' => 10, 'purchase_price' => 40], $productOverrides));

        $this->actingAsApi($admin)->postJson('/api/sales', [
            'payment_type' => 'cash',
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50]],
        ])->assertCreated();

        return $product;
    }

    public function test_sales_report_totals_the_period(): void
    {
        $admin = $this->user('admin');
        $this->sellTwoUnits($admin);

        $response = $this->actingAsApi($admin)
            ->getJson('/api/reports/sales?'.$this->range())
            ->assertOk()
            ->assertJsonStructure(['from', 'to', 'total_sales', 'total_invoices', 'cash_total', 'credit_total', 'sales']);

        $this->assertEquals(100.0, (float) $response->json('total_sales'));
        $this->assertEquals(1, $response->json('total_invoices'));
        $this->assertEquals(100.0, (float) $response->json('cash_total'));
        $this->assertEquals(0.0, (float) $response->json('credit_total'));
    }

    public function test_profit_report_uses_purchase_price(): void
    {
        $admin = $this->user('admin');
        $this->sellTwoUnits($admin);

        $response = $this->actingAsApi($admin)
            ->getJson('/api/reports/profit?'.$this->range())
            ->assertOk();

        $this->assertEquals(100.0, (float) $response->json('total_revenue'));
        $this->assertEquals(80.0, (float) $response->json('total_cost'));
        $this->assertEquals(20.0, (float) $response->json('total_profit'));
    }

    public function test_product_performance_ranks_by_quantity(): void
    {
        $admin = $this->user('admin');
        $this->sellTwoUnits($admin);

        $response = $this->actingAsApi($admin)
            ->getJson('/api/reports/product-performance?'.$this->range().'&order=desc')
            ->assertOk();

        $this->assertCount(1, $response->json('products'));
        $this->assertEquals(2.0, (float) $response->json('products.0.total_quantity'));
        $this->assertEquals(100.0, (float) $response->json('products.0.total_revenue'));
    }

    public function test_debt_reports_list_only_parties_that_owe(): void
    {
        $admin = $this->user('admin');
        $this->customer(['balance' => 250]);
        $this->customer(['balance' => 0]);
        $this->supplier(['balance' => 400]);

        $customers = $this->actingAsApi($admin)->getJson('/api/reports/customers-debt')->assertOk();
        $this->assertEquals(250.0, (float) $customers->json('total_debt'));
        $this->assertCount(1, $customers->json('customers'));

        $suppliers = $this->actingAsApi($admin)->getJson('/api/reports/suppliers-debt')->assertOk();
        $this->assertEquals(400.0, (float) $suppliers->json('total_payable'));
        $this->assertCount(1, $suppliers->json('suppliers'));
    }

    public function test_returns_report_splits_sales_and_purchase_returns(): void
    {
        $admin = $this->user('admin');
        $product = $this->product(['quantity' => 10]);

        $saleId = $this->actingAsApi($admin)->postJson('/api/sales', [
            'payment_type' => 'cash',
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50]],
        ])->json('sale.id');

        $this->actingAsApi($admin)->postJson('/api/sales/'.$saleId.'/return', [
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 50]],
        ])->assertCreated();

        $response = $this->actingAsApi($admin)
            ->getJson('/api/reports/returns?'.$this->range())
            ->assertOk();

        $this->assertEquals(50.0, (float) $response->json('total_sale_returns'));
        $this->assertEquals(0.0, (float) $response->json('total_purchase_returns'));
    }

    public function test_sales_by_user_groups_by_cashier(): void
    {
        $admin = $this->user('admin');
        $this->sellTwoUnits($admin);

        $response = $this->actingAsApi($admin)
            ->getJson('/api/reports/sales-by-user?'.$this->range())
            ->assertOk();

        $this->assertCount(1, $response->json('data'));
        $this->assertEquals($admin->id, $response->json('data.0.id'));
        $this->assertEquals(1, $response->json('data.0.invoices_count'));
        $this->assertEquals(100.0, (float) $response->json('data.0.total_sales'));
    }

    public function test_product_movement_lists_inventory_transactions(): void
    {
        $admin = $this->user('admin');
        $product = $this->sellTwoUnits($admin);

        $response = $this->actingAsApi($admin)
            ->getJson('/api/reports/product-movement/'.$product->id.'?'.$this->range())
            ->assertOk()
            ->assertJsonPath('product.id', $product->id);

        $this->assertCount(1, $response->json('transactions'));
        $this->assertEquals('out', $response->json('transactions.0.type'));
    }

    public function test_purchases_report_totals_the_period(): void
    {
        $admin = $this->user('admin');
        $supplier = $this->supplier();
        $product = $this->product(['quantity' => 0]);

        $this->actingAsApi($admin)->postJson('/api/purchases', [
            'supplier_id' => $supplier->id,
            'paid' => 50,
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 45]],
        ])->assertCreated();

        $response = $this->actingAsApi($admin)
            ->getJson('/api/reports/purchases?'.$this->range())
            ->assertOk();

        $this->assertEquals(90.0, (float) $response->json('total_purchases'));
        $this->assertEquals(40.0, (float) $response->json('total_remaining'));
    }
}
