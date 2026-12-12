<?php

namespace Tests\Feature;

use App\Models\InventoryTransaction;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    public function test_index_returns_paginated_products(): void
    {
        $this->product(['name' => 'Lamp', 'sku' => 'LMP-1']);
        $this->product(['name' => 'Cable', 'sku' => 'CAB-1']);

        $response = $this->actingAsApi($this->user('admin'))
            ->getJson('/api/products')
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page', 'per_page', 'total']);

        $this->assertEquals(2, $response->json('total'));
        $this->assertEquals('Cable', $response->json('data.0.name'));
    }

    public function test_index_filters_by_search_category_and_low_stock(): void
    {
        $category = \App\Models\Category::create(['name' => 'Cables']);
        $low = $this->product(['name' => 'Thin Cable', 'sku' => 'CAB-2', 'category_id' => $category->id, 'quantity' => 1, 'min_quantity' => 5]);
        $this->product(['name' => 'Lamp', 'sku' => 'LMP-2', 'quantity' => 50, 'min_quantity' => 5]);

        $admin = $this->user('admin');

        $this->actingAsApi($admin)
            ->getJson('/api/products?search=Cable')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->actingAsApi($admin)
            ->getJson('/api/products?category_id='.$category->id)
            ->assertOk()
            ->assertJsonPath('total', 1);

        $lowStock = $this->actingAsApi($admin)->getJson('/api/products?low_stock=1')->assertOk();
        $this->assertEquals(1, $lowStock->json('total'));
        $this->assertEquals($low->id, $lowStock->json('data.0.id'));
    }

    public function test_quick_search_matches_name_sku_and_barcode(): void
    {
        $this->product(['name' => 'Copper Wire', 'sku' => 'WR-100', 'barcode' => '6280000000017']);
        $this->product(['name' => 'Switch', 'sku' => 'SW-1', 'is_active' => true]);

        $admin = $this->user('admin');

        $this->actingAsApi($admin)
            ->getJson('/api/products/quick-search?q=Copper')
            ->assertOk()
            ->assertJsonCount(1);

        $this->actingAsApi($admin)
            ->getJson('/api/products/quick-search?q=6280000000017')
            ->assertOk()
            ->assertJsonPath('0.name', 'Copper Wire');

        $this->actingAsApi($admin)
            ->getJson('/api/products/quick-search?q=')
            ->assertOk()
            ->assertJsonCount(0);
    }

    public function test_find_by_barcode_returns_product_or_404(): void
    {
        $this->product(['barcode' => '6280000000024']);
        $admin = $this->user('admin');

        $this->actingAsApi($admin)
            ->getJson('/api/products/barcode/6280000000024')
            ->assertOk()
            ->assertJsonPath('barcode', '6280000000024');

        $this->actingAsApi($admin)
            ->getJson('/api/products/barcode/0000000000000')
            ->assertNotFound();
    }

    public function test_store_creates_product_and_opening_stock_movement(): void
    {
        $unit = $this->unit();

        $response = $this->actingAsApi($this->user('admin'))
            ->postJson('/api/products', [
                'name' => 'Breaker 32A',
                'sku' => 'BRK-32',
                'barcode' => '6280000000031',
                'unit_id' => $unit->id,
                'purchase_price' => 30,
                'sale_price' => 45,
                'quantity' => 12,
                'min_quantity' => 3,
            ])
            ->assertCreated()
            ->assertJsonPath('product.sku', 'BRK-32');

        $product = Product::where('sku', 'BRK-32')->firstOrFail();
        $this->assertEquals('12.00', $product->quantity);

        $movement = InventoryTransaction::where('product_id', $product->id)->firstOrFail();
        $this->assertEquals('in', $movement->type);
        $this->assertEquals('manual', $movement->reference_type);
        $this->assertEquals('12.00', $movement->quantity);
        $this->assertEquals('12.00', $movement->balance_after);
    }

    public function test_store_rejects_duplicate_sku_and_missing_fields(): void
    {
        $this->product(['sku' => 'DUP-1']);
        $admin = $this->user('admin');

        $this->actingAsApi($admin)
            ->postJson('/api/products', [
                'name' => 'Duplicate',
                'sku' => 'DUP-1',
                'unit_id' => $this->unit()->id,
                'purchase_price' => 1,
                'sale_price' => 2,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sku']);

        $this->actingAsApi($admin)
            ->postJson('/api/products', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'sku', 'unit_id', 'purchase_price', 'sale_price']);
    }

    public function test_show_returns_product_with_relations(): void
    {
        $product = $this->product();

        $this->actingAsApi($this->user('admin'))
            ->getJson('/api/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('id', $product->id)
            ->assertJsonStructure(['id', 'name', 'sku', 'unit', 'category', 'brand']);
    }

    public function test_update_ignores_purchase_price_without_the_special_permission(): void
    {
        $role = Role::create(['name' => 'stock_keeper', 'name_ar' => 'أمين مخزن']);
        $role->permissions()->sync(
            Permission::whereIn('name', ['products.view', 'products.edit'])->pluck('id')
        );
        $keeper = $this->user('stock_keeper');
        $product = $this->product(['purchase_price' => 40]);

        $this->actingAsApi($keeper)
            ->putJson('/api/products/'.$product->id, [
                'name' => 'Renamed Product',
                'sku' => $product->sku,
                'unit_id' => $product->unit_id,
                'purchase_price' => 99,
                'sale_price' => 60,
            ])
            ->assertOk();

        $product->refresh();
        $this->assertEquals('Renamed Product', $product->name);
        $this->assertEquals('60.00', $product->sale_price);
        $this->assertEquals('40.00', $product->purchase_price);
    }

    public function test_admin_can_update_purchase_price(): void
    {
        $product = $this->product(['purchase_price' => 40]);

        $this->actingAsApi($this->user('admin'))
            ->putJson('/api/products/'.$product->id, [
                'name' => $product->name,
                'sku' => $product->sku,
                'unit_id' => $product->unit_id,
                'purchase_price' => 47.5,
                'sale_price' => 60,
            ])
            ->assertOk();

        $this->assertEquals('47.50', $product->fresh()->purchase_price);
    }

    public function test_destroy_deletes_the_product(): void
    {
        $product = $this->product();

        $this->actingAsApi($this->user('admin'))
            ->deleteJson('/api/products/'.$product->id)
            ->assertOk();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }
}
