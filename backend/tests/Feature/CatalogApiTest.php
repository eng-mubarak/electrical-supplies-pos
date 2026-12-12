<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Unit;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    public function test_categories_are_returned_as_a_tree(): void
    {
        $parent = Category::create(['name' => 'Cables']);
        Category::create(['name' => 'Copper', 'parent_id' => $parent->id]);

        $response = $this->actingAsApi($this->user('admin'))
            ->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(1);

        $this->assertEquals('Cables', $response->json('0.name'));
        $this->assertCount(1, $response->json('0.children'));
    }

    public function test_category_can_be_created_updated_and_deleted(): void
    {
        $admin = $this->user('admin');

        $id = $this->actingAsApi($admin)
            ->postJson('/api/categories', ['name' => 'Lighting'])
            ->assertCreated()
            ->json('category.id');

        $this->actingAsApi($admin)
            ->putJson('/api/categories/'.$id, ['name' => 'Lamps'])
            ->assertOk()
            ->assertJsonPath('category.name', 'Lamps');

        $this->actingAsApi($admin)->deleteJson('/api/categories/'.$id)->assertOk();
        $this->assertDatabaseMissing('categories', ['id' => $id]);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::create(['name' => 'Cables']);
        $this->product(['category_id' => $category->id]);

        $this->actingAsApi($this->user('admin'))
            ->deleteJson('/api/categories/'.$category->id)
            ->assertStatus(422);
    }

    public function test_brands_are_unique_and_editable(): void
    {
        $admin = $this->user('admin');

        $id = $this->actingAsApi($admin)
            ->postJson('/api/brands', ['name' => 'Schneider'])
            ->assertCreated()
            ->json('brand.id');

        $this->actingAsApi($admin)
            ->postJson('/api/brands', ['name' => 'Schneider'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->actingAsApi($admin)
            ->putJson('/api/brands/'.$id, ['name' => 'Schneider Electric'])
            ->assertOk()
            ->assertJsonPath('brand.name', 'Schneider Electric');

        $this->actingAsApi($admin)->deleteJson('/api/brands/'.$id)->assertOk();
        $this->assertEquals(0, Brand::count());
    }

    public function test_units_can_be_listed_and_created(): void
    {
        $admin = $this->user('admin');

        $this->actingAsApi($admin)
            ->postJson('/api/units', ['name' => 'roll', 'name_ar' => 'لفة'])
            ->assertCreated();

        $this->actingAsApi($admin)
            ->getJson('/api/units')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'roll');
    }

    public function test_unit_used_by_products_cannot_be_deleted(): void
    {
        $product = $this->product();
        $unit = Unit::findOrFail($product->unit_id);

        $this->actingAsApi($this->user('admin'))
            ->deleteJson('/api/units/'.$unit->id)
            ->assertStatus(422);

        $unused = Unit::create(['name' => 'box', 'name_ar' => 'كرتونة']);
        $this->actingAsApi($this->user('admin'))
            ->deleteJson('/api/units/'.$unused->id)
            ->assertOk();
    }
}
