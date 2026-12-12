<?php

namespace Tests\Feature;

use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    public function test_dashboard_returns_the_full_payload(): void
    {
        $response = $this->actingAsApi($this->user('admin'))
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'today_sales_total',
                'today_invoices_count',
                'today_profit',
                'stock_value',
                'week_sales_total',
                'month_sales_total',
                'low_stock_products',
                'top_products',
                'recent_sales',
                'sales_chart',
            ]);

        $this->assertCount(7, $response->json('sales_chart'));
    }

    public function test_dashboard_reflects_todays_sales_and_low_stock(): void
    {
        $admin = $this->user('admin');
        $product = $this->product(['quantity' => 10, 'purchase_price' => 40, 'sale_price' => 50]);
        $this->product(['quantity' => 1, 'min_quantity' => 5, 'purchase_price' => 10]);

        $this->actingAsApi($admin)->postJson('/api/sales', [
            'payment_type' => 'cash',
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 50]],
        ])->assertCreated();

        $response = $this->actingAsApi($admin)->getJson('/api/dashboard')->assertOk();

        $this->assertEquals(100.0, (float) $response->json('today_sales_total'));
        $this->assertEquals(1, $response->json('today_invoices_count'));
        $this->assertEquals(20.0, (float) $response->json('today_profit'));
        // 8 متبقية × 40 + 1 × 10 = 330 بعد بيع قطعتين
        $this->assertEquals(330.0, (float) $response->json('stock_value'));
        $this->assertCount(1, $response->json('low_stock_products'));
        $this->assertEquals($product->id, $response->json('top_products.0.id'));
    }
}
