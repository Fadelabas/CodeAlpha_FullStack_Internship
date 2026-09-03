<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Str;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_can_order_without_account_and_server_calculates_snapshots(): void
    {
        $item = MenuItem::where('active', true)->where('available', true)->firstOrFail();
        $response = $this->postJson('/orders', ['submission_token'=>Str::uuid(),'customer_name' => 'Maya', 'phone' => '+961 70 123 456', 'order_type' => 'pickup', 'items' => [['id' => $item->id, 'quantity' => 2, 'price' => '.01']]]);
        $response->assertCreated()->assertJsonStructure(['reference']);
        $order = Order::with('items')->firstOrFail();
        $this->assertGuest();
        $this->assertSame((float) $item->price * 2, (float) $order->subtotal);
        $this->assertSame($item->name, $order->items->first()->item_name_snapshot);
        $this->assertSame((float) $item->price, (float) $order->items->first()->unit_price_snapshot);
    }

    public function test_invalid_unavailable_items_and_quantities_are_rejected(): void
    {
        $item = MenuItem::firstOrFail();
        $payload = ['submission_token'=>Str::uuid(),'customer_name' => 'Maya', 'phone' => '70123456', 'order_type' => 'pickup'];
        $this->postJson('/orders', $payload + ['items' => [['id' => 999999, 'quantity' => 1]]])->assertUnprocessable()->assertJsonValidationErrors('items');
        $item->update(['available' => false]);
        $this->postJson('/orders', $payload + ['items' => [['id' => $item->id, 'quantity' => 1]]])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->postJson('/orders', $payload + ['items' => [['id' => $item->id, 'quantity' => 21]]])->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');
    }

    public function test_cashier_authorization_and_status_workflow(): void
    {
        $order = Order::create(['public_reference' => 'CC-TEST01', 'customer_name' => 'Maya', 'phone' => '70123456', 'order_type' => 'pickup', 'subtotal' => 4, 'status' => 'new', 'ordered_at' => now()]);
        $cashier = User::factory()->create(['role' => 'cashier', 'active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'active' => true]);
        $this->get('/cashier')->assertRedirect('/admin/login');
        $this->actingAs($customer)->get('/cashier')->assertForbidden();
        $this->actingAs($cashier)->get('/cashier')->assertOk();
        $this->actingAs($cashier)->post(route('cashier.orders.accept', $order))->assertRedirect();
        $this->assertSame('accepted', $order->refresh()->status);
        $this->actingAs($cashier)->patch(route('cashier.orders.update', $order), ['status' => 'cancelled','cancellation_reason'=>'Customer cancelled'])->assertRedirect();
        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertSame('Customer cancelled', $order->cancellation_reason);
        $this->actingAs($cashier)->get('/admin/settings')->assertForbidden();
    }
}
