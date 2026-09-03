<?php

namespace Tests\Feature;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminBackOfficeRegressionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $referenceSequence = 0;

    private int $menuSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-09-02 14:00:00', 'Asia/Beirut'));
        $this->admin = User::factory()->create([
            'role' => 'admin',
            'active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_analytics_use_only_real_online_orders_and_operational_timestamps(): void
    {
        $category = $this->category('Dashboard');
        $espresso = $this->menuItem($category, 'Analytics Espresso', true);
        $cake = $this->menuItem($category, 'Analytics Cake', true);

        $accepted = $this->order([
            'public_reference' => 'DB-ACCEPTED',
            'source' => 'general_qr',
            'status' => 'accepted',
            'order_type' => 'pickup',
            'ordered_at' => now()->setTime(9, 0),
            'accepted_at' => now()->setTime(10, 0),
            'subtotal' => 30,
            'grand_total' => 30,
            'payment_status' => 'unpaid',
        ]);
        $accepted->items()->create([
            'menu_item_id' => $espresso->id,
            'item_name_snapshot' => $espresso->name,
            'unit_price_snapshot' => 6,
            'quantity' => 2,
            'line_total' => 12,
        ]);
        $accepted->items()->create([
            'menu_item_id' => $cake->id,
            'item_name_snapshot' => $cake->name,
            'unit_price_snapshot' => 18,
            'quantity' => 1,
            'line_total' => 18,
        ]);

        $this->order([
            'public_reference' => 'DB-NEW',
            'source' => 'website',
            'status' => 'new',
            'order_type' => 'dine_in',
            'ordered_at' => now()->setTime(8, 0),
        ]);
        $this->order([
            'public_reference' => 'DB-CANCELLED',
            'source' => 'table_qr',
            'status' => 'cancelled',
            'order_type' => 'delivery',
            'ordered_at' => now()->setTime(11, 0),
            'cancelled_at' => now()->setTime(11, 30),
            'cancellation_reason' => 'Customer changed their mind',
        ]);
        $this->order([
            'public_reference' => 'DB-LEGACY',
            'source' => 'website',
            'status' => 'ready',
            'order_type' => 'delivery',
            'ordered_at' => now()->setTime(12, 0),
        ]);
        $acceptedYesterday = $this->order([
            'public_reference' => 'DB-ACCEPT-OLD',
            'source' => 'general_qr',
            'status' => 'accepted',
            'order_type' => 'takeaway',
            'ordered_at' => now()->setTime(13, 0),
            'accepted_at' => now()->subDay(),
            'subtotal' => 99,
            'grand_total' => 99,
        ]);
        $acceptedYesterday->items()->create([
            'menu_item_id' => $espresso->id,
            'item_name_snapshot' => $espresso->name,
            'unit_price_snapshot' => 11,
            'quantity' => 9,
            'line_total' => 99,
        ]);
        $pos = $this->order([
            'public_reference' => 'DB-POS-IGNORED',
            'source' => 'pos',
            'status' => 'accepted',
            'ordered_at' => now()->setTime(9, 15),
            'accepted_at' => now()->setTime(9, 20),
            'subtotal' => 500,
            'grand_total' => 500,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard', ['range' => 'today']));

        $response->assertOk()->assertViewIs('admin.dashboard');
        $dashboard = $response->viewData('dashboard');

        $this->assertSame(1, $dashboard['kpis']['new']);
        $this->assertSame(1, $dashboard['kpis']['accepted']);
        $this->assertSame(1, $dashboard['kpis']['cancelled']);
        $this->assertSame(30.0, $dashboard['kpis']['value']);
        $this->assertSame(30.0, $dashboard['kpis']['average']);
        $this->assertSame(3, $dashboard['kpis']['items']);

        $this->assertSame(5, $dashboard['period_total']);
        $this->assertSame(['dine_in' => 1, 'takeaway' => 2, 'delivery' => 2], $dashboard['types']);
        $this->assertSame(['website' => 2, 'general_qr' => 2, 'table_qr' => 1], $dashboard['sources']);
        $this->assertSame(['new' => 1, 'accepted' => 2, 'cancelled' => 1, 'other' => 1], $dashboard['statuses']);
        $this->assertSame(1, $dashboard['trend']->firstWhere('label', '9AM')['value']);
        $this->assertSame(1, $dashboard['busy_hours']->firstWhere('label', '9AM')['value']);
        $this->assertSame('Analytics Espresso', $dashboard['top_items']->first()['name']);
        $this->assertSame(2, $dashboard['top_items']->first()['quantity']);
        $this->assertSame('Customer changed their mind', $dashboard['cancellation_reasons']->first()->reason);
        $this->assertNotContains($pos->id, $dashboard['recent_orders']->pluck('id')->all());
    }

    public function test_admin_orders_search_and_combined_filters_are_online_only(): void
    {
        $target = $this->order([
            'public_reference' => 'ORD-TARGET-4411',
            'customer_name' => 'Rita Searchable',
            'phone' => '+961 70 444 111',
            'source' => 'website',
            'status' => 'accepted',
            'order_type' => 'pickup',
            'ordered_at' => now()->setTime(9, 0),
            'accepted_at' => now()->setTime(9, 10),
        ]);
        $this->order([
            'public_reference' => 'ORD-TABLE-OTHER',
            'customer_name' => 'Other Online Customer',
            'phone' => '03111222',
            'source' => 'table_qr',
            'status' => 'accepted',
            'order_type' => 'pickup',
            'ordered_at' => now()->setTime(10, 0),
            'accepted_at' => now()->setTime(10, 10),
        ]);
        $this->order([
            'public_reference' => 'ORD-WEBSITE-NEW',
            'customer_name' => 'Another Customer',
            'source' => 'website',
            'status' => 'new',
            'order_type' => 'pickup',
            'ordered_at' => now()->setTime(11, 0),
        ]);
        $this->order([
            'public_reference' => 'ORD-POS-RITA',
            'customer_name' => 'Rita Searchable POS',
            'phone' => '+961 70 444 111',
            'source' => 'pos',
            'status' => 'accepted',
            'order_type' => 'pickup',
            'ordered_at' => now()->setTime(12, 0),
            'accepted_at' => now()->setTime(12, 10),
        ]);
        $this->order([
            'public_reference' => 'ORD-TOO-OLD',
            'customer_name' => 'Rita Searchable Archive',
            'phone' => '+961 70 444 111',
            'source' => 'website',
            'status' => 'accepted',
            'order_type' => 'pickup',
            'ordered_at' => now()->subDays(31),
            'accepted_at' => now()->subDays(31),
        ]);

        foreach (['Rita Searchable', '444 111', 'TARGET-4411'] as $term) {
            $response = $this->actingAs($this->admin)->get(route('admin.orders.index', ['q' => $term]));

            $response->assertOk()->assertViewIs('admin.orders.admin-index');
            $this->assertSame([$target->id], $response->viewData('orders')->getCollection()->pluck('id')->all());
        }

        $filtered = $this->actingAs($this->admin)->get(route('admin.orders.index', [
            'range' => 'today',
            'status' => 'accepted',
            'type' => 'takeaway',
            'source' => 'website',
        ]));

        $filtered->assertOk();
        $this->assertSame([$target->id], $filtered->viewData('orders')->getCollection()->pluck('id')->all());
    }

    public function test_order_details_preserve_snapshots_and_enforce_online_and_admin_boundaries(): void
    {
        $category = $this->category('Order Details');
        $menuItem = $this->menuItem($category, 'Deleted Menu Item', true);
        $order = $this->order([
            'public_reference' => 'DETAIL-ONLINE',
            'customer_name' => 'Detail Customer',
            'phone' => '+961 70 123 456',
            'source' => 'website',
            'status' => 'cancelled',
            'order_type' => 'delivery',
            'ordered_at' => now()->subHour(),
            'cancelled_at' => now()->subMinutes(20),
            'cancellation_reason' => 'Address is outside delivery range',
            'delivery_address' => 'Main Street, Beirut',
            'note' => 'No sugar',
        ]);
        $order->items()->create([
            'menu_item_id' => $menuItem->id,
            'item_name_snapshot' => 'Snapshot Cappuccino',
            'unit_price_snapshot' => 5.5,
            'quantity' => 2,
            'line_total' => 11,
        ]);
        $menuItem->delete();

        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertViewIs('admin.orders.show')
            ->assertSeeText('Detail Customer')
            ->assertSeeText('+961 70 123 456')
            ->assertSeeText('Snapshot Cappuccino')
            ->assertSeeText('Address is outside delivery range')
            ->assertSeeText('No sugar');

        $manager = User::factory()->create(['role' => 'manager', 'active' => true]);
        $cashier = User::factory()->create(['role' => 'cashier', 'active' => true]);

        $this->actingAs($manager)->get(route('admin.orders.show', $order))->assertOk();
        $this->actingAs($cashier)->get(route('admin.orders.show', $order))->assertForbidden();
        auth()->logout();
        $this->get(route('admin.orders.show', $order))->assertRedirect(route('admin.login'));

        $pos = $this->order(['public_reference' => 'DETAIL-POS', 'source' => 'pos']);
        $this->actingAs($this->admin)->get(route('admin.orders.show', $pos))->assertNotFound();
    }

    public function test_menu_filters_and_custom_pagination_are_stable_and_svg_free(): void
    {
        $coffee = $this->category('Coffee');
        $tea = $this->category('Tea');

        for ($number = 1; $number <= 19; $number++) {
            $this->menuItem($coffee, sprintf('Roast %02d', $number), true, $number);
        }
        $hidden = $this->menuItem($coffee, 'Roast Hidden', false, 30);
        $this->menuItem($tea, 'Roast Tea', true, 40);

        $pageOne = $this->actingAs($this->admin)->get(route('admin.menu-items.index'));

        $pageOne->assertOk()
            ->assertViewIs('admin.items.index')
            ->assertSee('admin-pagination', false)
            ->assertSeeText('Page 1 of 2')
            ->assertSeeText('Previous')
            ->assertSeeText('Next')
            ->assertDontSee('w-5 h-5', false);
        $this->assertSame(21, $pageOne->viewData('items')->total());
        $this->assertSame(18, $pageOne->viewData('items')->perPage());

        $this->actingAs($this->admin)->get(route('admin.menu-items.index', ['page' => 2]))
            ->assertOk()
            ->assertSeeText('Page 2 of 2')
            ->assertDontSee('w-5 h-5', false);

        $filtered = $this->actingAs($this->admin)->get(route('admin.menu-items.index', [
            'q' => 'Hidden',
            'category' => $coffee->id,
            'availability' => 'unavailable',
        ]));

        $filtered->assertOk()->assertSeeText('Roast Hidden')->assertDontSeeText('Roast Tea');
        $this->assertSame([$hidden->id], $filtered->viewData('items')->getCollection()->pluck('id')->all());
    }

    public function test_admin_pages_have_explicit_guest_cashier_inactive_and_manager_boundaries(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier', 'active' => true]);
        $manager = User::factory()->create(['role' => 'manager', 'active' => true]);
        $inactiveAdmin = User::factory()->create(['role' => 'admin', 'active' => false]);

        foreach ([route('admin.dashboard'), route('admin.orders.index'), route('admin.menu-items.index')] as $url) {
            auth()->logout();
            $this->get($url)->assertRedirect(route('admin.login'));
            $this->actingAs($cashier)->get($url)->assertForbidden();
            $this->actingAs($inactiveAdmin)->get($url)->assertForbidden();
            $this->actingAs($manager)->get($url)->assertOk();
        }

        $managerDashboard = $this->actingAs($manager)->get(route('admin.dashboard'));
        $managerDashboard->assertOk()->assertDontSee(route('admin.settings.edit'), false);
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.settings.edit'), false);
    }

    public function test_cashier_reports_are_available_to_operational_staff(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier', 'active' => true]);
        $manager = User::factory()->create(['role' => 'manager', 'active' => true]);

        $this->assertFalse(Route::has('admin.reports'));
        $this->assertFalse(Route::has('cashier.reports.export'));
        $this->actingAs($this->admin)->get('/admin/reports')->assertNotFound();
        $this->actingAs($this->admin)->get('/cashier/reports')->assertOk()->assertSeeText('Reports');
        $this->actingAs($manager)->get('/cashier/reports')->assertOk()->assertSeeText('Reports');
        $this->actingAs($cashier)->get('/cashier/reports')->assertOk()->assertSeeText('Total sales');
        $this->actingAs($cashier)->get('/cashier/reports/export')->assertNotFound();
        $this->actingAs($cashier)->get(route('cashier.orders.index'))
            ->assertOk()
            ->assertSeeText('HISTORY');
    }

    private function order(array $attributes = []): Order
    {
        $this->referenceSequence++;

        return Order::create(array_merge([
            'public_reference' => 'ADMIN-'.str_pad((string) $this->referenceSequence, 4, '0', STR_PAD_LEFT),
            'customer_name' => 'Admin Customer '.$this->referenceSequence,
            'phone' => '70123000',
            'order_type' => 'takeaway',
            'subtotal' => 10,
            'grand_total' => 10,
            'status' => 'new',
            'source' => 'website',
            'ordered_at' => now(),
        ], $attributes));
    }

    private function category(string $name): MenuCategory
    {
        return MenuCategory::create([
            'name' => $name,
            'slug' => str($name)->slug().'-'.$this->menuSequence,
            'sort_order' => $this->menuSequence,
            'active' => true,
        ]);
    }

    private function menuItem(MenuCategory $category, string $name, bool $available, int $sortOrder = 0): MenuItem
    {
        $this->menuSequence++;

        return MenuItem::create([
            'menu_category_id' => $category->id,
            'name' => $name,
            'slug' => str($name)->slug().'-'.$this->menuSequence,
            'price' => 6,
            'featured' => false,
            'available' => $available,
            'active' => true,
            'sort_order' => $sortOrder,
        ]);
    }
}
