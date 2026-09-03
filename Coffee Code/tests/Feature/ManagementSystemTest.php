<?php
namespace Tests\Feature;
use App\Models\{CoffeeTable,DeliveryArea,MenuItem,Order,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Str;

class ManagementSystemTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp():void { parent::setUp(); $this->seed(); }

    public function test_qr_token_selects_active_table_and_rejects_inactive_or_unknown():void
    {
        $table=CoffeeTable::firstOrFail();
        $this->get(route('table.entry',$table->public_token))->assertRedirect(route('menu'))->assertSessionHas('coffee_table_id',$table->id);
        $table->update(['is_active'=>false]);
        $this->get(route('table.entry',$table->public_token))->assertRedirect(route('menu'))->assertSessionHas('table_unavailable');
        $this->get(route('table.entry','not-a-token'))->assertRedirect(route('menu'))->assertSessionHas('table_unavailable');
    }

    public function test_delivery_totals_and_minimum_are_server_enforced():void
    {
        $item=MenuItem::where('active',true)->where('available',true)->firstOrFail();
        $area=DeliveryArea::firstOrFail(); $area->update(['minimum_order'=>0,'fee'=>2.50]);
        $this->postJson(route('orders.store'),['submission_token'=>Str::uuid(),'customer_name'=>'Delivery Guest','phone'=>'70123456','order_type'=>'delivery','delivery_area_id'=>$area->id,'delivery_address'=>'Main Street 12','items'=>[['id'=>$item->id,'quantity'=>2]]])->assertCreated();
        $order=Order::latest('id')->firstOrFail();
        $this->assertSame(round((float)$item->price*2+2.50,2),(float)$order->grand_total);
        $this->assertSame('delivery',$order->order_type); $this->assertSame($area->name,$order->delivery_area_snapshot);
        $this->assertSame(2.5,(float)$order->delivery_fee);
    }

    public function test_client_feature_flag_blocks_pos_and_receipt_routes():void
    {
        $cashier=User::factory()->create(['role'=>'cashier','active'=>true]); $item=MenuItem::where('active',true)->where('available',true)->firstOrFail();
        $this->assertFalse(config('features.built_in_pos'));$this->actingAs($cashier)->get(route('cashier.pos.create'))->assertNotFound();$this->actingAs($cashier)->post(route('cashier.pos.store'),['order_type'=>'takeaway','payment_method'=>'cash','items'=>[['id'=>$item->id,'quantity'=>1]]])->assertNotFound();
    }

    public function test_manager_can_operate_but_cannot_manage_users_or_settings():void
    {
        $manager=User::factory()->create(['role'=>'manager','active'=>true]);
        $this->actingAs($manager)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($manager)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.settings.edit'))->assertForbidden();
    }

    public function test_public_submission_is_idempotent_and_failed_validation_writes_nothing():void
    {
        $item=MenuItem::where('active',true)->where('available',true)->firstOrFail();$token=(string)Str::uuid();$payload=['submission_token'=>$token,'customer_name'=>'Maya','phone'=>'70123456','order_type'=>'takeaway','items'=>[['id'=>$item->id,'quantity'=>1]]];
        $this->postJson(route('orders.store'),$payload)->assertCreated();$this->postJson(route('orders.store'),$payload)->assertCreated();$this->assertSame(1,Order::where('submission_token',$token)->count());
        $before=Order::count();$this->postJson(route('orders.store'),['submission_token'=>Str::uuid(),'customer_name'=>'','phone'=>'','order_type'=>'takeaway','items'=>[]])->assertUnprocessable();$this->assertSame($before,Order::count());
    }

    public function test_cashier_dashboard_exposes_only_client_order_states():void
    {
        $cashier=User::factory()->create(['role'=>'cashier','active'=>true]);$this->actingAs($cashier)->get(route('cashier.orders.index'))->assertOk()->assertSee('New Orders')->assertSee('ACCEPTED')->assertSee('CANCELLED')->assertSee('HISTORY')->assertSee('Reports')->assertDontSee('Open POS')->assertDontSee('Preparing')->assertDontSee('Completed');
    }

    public function test_accept_is_atomic_reuses_order_and_never_opens_pos():void
    {
        $cashier=User::factory()->create(['role'=>'cashier','active'=>true]);$item=MenuItem::where('active',true)->where('available',true)->firstOrFail();$order=Order::create(['public_reference'=>'CC-ACCEPT','customer_name'=>'Online Guest','phone'=>'70123456','order_type'=>'takeaway','source'=>'website','subtotal'=>$item->price,'grand_total'=>$item->price,'status'=>'new','ordered_at'=>now()]);$order->items()->create(['menu_item_id'=>$item->id,'item_name_snapshot'=>$item->name,'unit_price_snapshot'=>$item->price,'quantity'=>2,'line_total'=>(float)$item->price*2]);$before=Order::count();
        $this->actingAs($cashier)->post(route('cashier.orders.accept',$order))->assertRedirect(route('cashier.orders.index',['status'=>'accepted']));$this->assertSame($before,Order::count());$this->assertSame('accepted',$order->refresh()->status);$this->assertSame($cashier->id,$order->accepted_by);$second=User::factory()->create(['role'=>'cashier','active'=>true]);$this->actingAs($second)->postJson(route('cashier.orders.accept',$order))->assertConflict();$this->assertSame($cashier->id,$order->refresh()->accepted_by);$this->assertSame($before,Order::count());
    }

    public function test_new_and_accepted_online_orders_can_cancel_with_audit_data_and_no_duplicates():void
    {
        $cashier=User::factory()->create(['role'=>'cashier','active'=>true]);$other=User::factory()->create(['role'=>'cashier','active'=>true]);$before=Order::count();
        foreach(['new','accepted'] as $status){$order=Order::create(['public_reference'=>'CC-CANCEL-'.strtoupper($status),'customer_name'=>'Cancel Guest','phone'=>'70123456','order_type'=>'takeaway','source'=>'website','subtotal'=>4,'grand_total'=>4,'status'=>$status,'ordered_at'=>now()]);if($status==='accepted')$order->update(['accepted_at'=>now(),'accepted_by'=>$cashier->id]);$this->actingAs($cashier)->patch(route('cashier.orders.update',$order),['status'=>'cancelled','cancellation_reason'=>'Customer cancelled'])->assertRedirect()->assertSessionHas('success','Order cancelled.');$order->refresh();$this->assertSame('cancelled',$order->status);$this->assertSame('Customer cancelled',$order->cancellation_reason);$this->assertNotNull($order->cancelled_at);$this->assertSame($cashier->id,$order->cancelled_by);if($status==='accepted'){$this->assertNotNull($order->accepted_at);$this->assertSame($cashier->id,$order->accepted_by);}$this->actingAs($other)->patchJson(route('cashier.orders.update',$order),['status'=>'cancelled','cancellation_reason'=>'Other'])->assertConflict();$this->assertSame('Customer cancelled',$order->refresh()->cancellation_reason);}
        $this->assertSame($before+2,Order::count());$unauthorized=User::factory()->create(['role'=>'customer','active'=>true]);$order=Order::latest('id')->first();$this->actingAs($unauthorized)->patch(route('cashier.orders.update',$order),['status'=>'cancelled','cancellation_reason'=>'Other'])->assertForbidden();
    }

    public function test_operational_timezone_and_adaptive_polling_are_configured():void
    {
        $this->assertSame('Asia/Beirut',config('app.timezone'));$script=file_get_contents(resource_path('js/cashier-orders.js'));$this->assertStringContainsString('document.hidden?7000:1000',$script);$this->assertStringContainsString("schedulePoll(!document.hidden)",$script);$this->assertStringContainsString("addEventListener('focus',()=>schedulePoll(true))",$script);$guard=file_get_contents(resource_path('js/order-guard.js'));$this->assertStringContainsString('event.stopImmediatePropagation()',$guard);$this->assertStringContainsString("dialog.close()",$guard);
    }

    public function test_push_subscriptions_require_staff_and_checkout_success_is_locked():void
    {
        $cashier=User::factory()->create(['role'=>'cashier','active'=>true]);$payload=['endpoint'=>'https://push.example.test/device','keys'=>['p256dh'=>'public-key','auth'=>'auth-key']];$this->postJson(route('cashier.push.store'),$payload)->assertUnauthorized();$this->actingAs($cashier)->postJson(route('cashier.push.store'),$payload)->assertOk();$this->assertDatabaseHas('push_subscriptions',['user_id'=>$cashier->id,'endpoint_hash'=>hash('sha256',$payload['endpoint'])]);
        $guard=file_get_contents(resource_path('js/order-guard.js'));$this->assertStringContainsString('completed=true',$guard);$this->assertStringContainsString('field.disabled=true',$guard);$this->assertStringContainsString('copy.hidden=true',$guard);
    }

    public function test_general_qr_tracks_source_without_assigning_table():void
    {
        $item=MenuItem::where('active',true)->where('available',true)->firstOrFail();$this->get(route('general-qr.entry'))->assertRedirect(route('menu'))->assertSessionHas('order_entry_source','general_qr');$this->postJson(route('orders.store'),['submission_token'=>Str::uuid(),'customer_name'=>'QR Guest','phone'=>'70123456','order_type'=>'takeaway','items'=>[['id'=>$item->id,'quantity'=>1]]])->assertCreated();$order=Order::latest('id')->firstOrFail();$this->assertSame('general_qr',$order->source);$this->assertNull($order->coffee_table_id);
    }
}
