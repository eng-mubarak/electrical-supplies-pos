<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use Tests\TestCase;

class PartyApiTest extends TestCase
{
    public function test_customers_can_be_created_searched_and_updated(): void
    {
        $admin = $this->user('admin');

        $id = $this->actingAsApi($admin)
            ->postJson('/api/customers', ['name' => 'Al Noor Trading', 'phone' => '0555555555'])
            ->assertCreated()
            ->assertJsonPath('customer.name', 'Al Noor Trading')
            ->json('customer.id');

        $this->actingAsApi($admin)
            ->getJson('/api/customers?search=Noor')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->actingAsApi($admin)
            ->putJson('/api/customers/'.$id, ['name' => 'Al Noor Trading Co', 'phone' => '0555555555'])
            ->assertOk()
            ->assertJsonPath('customer.name', 'Al Noor Trading Co');
    }

    public function test_customer_with_debt_cannot_be_deleted(): void
    {
        $admin = $this->user('admin');
        $customer = $this->customer(['balance' => 150]);

        $this->actingAsApi($admin)
            ->deleteJson('/api/customers/'.$customer->id)
            ->assertStatus(422);

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);

        $customer->update(['balance' => 0]);
        $this->actingAsApi($admin)->deleteJson('/api/customers/'.$customer->id)->assertOk();
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_collecting_a_payment_reduces_customer_balance(): void
    {
        $customer = $this->customer(['balance' => 100]);

        $this->actingAsApi($this->user('admin'))
            ->postJson('/api/customers/'.$customer->id.'/collect-payment', ['amount' => 40, 'notes' => 'دفعة نقدية'])
            ->assertOk()
            ->assertJsonPath('customer.balance', '60.00')
            ->assertJsonPath('payment.amount', '40.00')
            ->assertJsonPath('payment.type', 'collect');

        $this->assertDatabaseHas('payments', [
            'payable_type' => Customer::class,
            'payable_id' => $customer->id,
            'type' => 'collect',
        ]);
    }

    public function test_collect_payment_requires_a_positive_amount(): void
    {
        $customer = $this->customer();

        $this->actingAsApi($this->user('admin'))
            ->postJson('/api/customers/'.$customer->id.'/collect-payment', ['amount' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_supplier_payment_reduces_payable_balance(): void
    {
        $supplier = $this->supplier(['balance' => 500]);

        $this->actingAsApi($this->user('admin'))
            ->postJson('/api/suppliers/'.$supplier->id.'/pay-payment', ['amount' => 200])
            ->assertOk()
            ->assertJsonPath('supplier.balance', '300.00')
            ->assertJsonPath('payment.type', 'pay');

        $this->assertEquals('300.00', $supplier->fresh()->balance);
        $this->assertEquals(1, Payment::count());
    }

    public function test_supplier_with_balance_cannot_be_deleted(): void
    {
        $supplier = $this->supplier(['balance' => 50]);

        $this->actingAsApi($this->user('admin'))
            ->deleteJson('/api/suppliers/'.$supplier->id)
            ->assertStatus(422);
    }

    public function test_cashier_manages_customers_but_not_suppliers(): void
    {
        $cashier = $this->user('cashier');

        $this->actingAsApi($cashier)
            ->postJson('/api/customers', ['name' => 'Walk-in customer'])
            ->assertCreated();

        $this->actingAsApi($cashier)
            ->getJson('/api/suppliers')
            ->assertForbidden();
    }
}
