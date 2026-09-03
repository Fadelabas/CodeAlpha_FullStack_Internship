<?php

namespace Tests\Feature;

use App\Models\{MenuItem, Order, User};
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierBusinessLogicTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Carbon::setTestNow(Carbon::parse('2026-08-30 12:00:00', 'Asia/Beirut'));
        $this->cashier = User::factory()->create(['role' => 'cashier', 'active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_accepted_view_and_count_use_accepted_at_today_only(): void
    {
        $today = $this->order('CC-ACCEPT-TODAY', 'accepted', ['accepted_at' => now()->startOfDay()->addHour()]);
        $yesterday = $this->order('CC-ACCEPT-OLD', 'accepted', ['accepted_at' => now()->subDay()]);

        $response = $this->actingAs($this->cashier)->get(route('cashier.orders.index', ['status' => 'accepted']));
        $response->assertOk()->assertSee($today->public_reference)->assertDontSee($yesterday->public_reference)->assertSee('Accepted Today');
        $this->assertSame(1, $response->viewData('counters')['accepted_today']);
    }

    public function test_cancelled_view_and_count_use_cancelled_at_today_only(): void
    {
        $today = $this->order('CC-CANCEL-TODAY', 'cancelled', ['cancelled_at' => now()->startOfDay()->addHour(), 'cancellation_reason' => 'Customer cancelled']);
        $yesterday = $this->order('CC-CANCEL-OLD', 'cancelled', ['cancelled_at' => now()->subDay(), 'cancellation_reason' => 'Item unavailable']);

        $response = $this->actingAs($this->cashier)->get(route('cashier.orders.index', ['status' => 'cancelled']));
        $response->assertOk()->assertSee($today->public_reference)->assertDontSee($yesterday->public_reference)->assertSee('Cancelled Today');
        $this->assertSame(1, $response->viewData('counters')['cancelled_today']);
    }

    public function test_beirut_business_day_boundaries_are_used(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-30 00:15:00', 'Asia/Beirut'));
        $inside = $this->order('CC-BEIRUT-IN', 'accepted', ['accepted_at' => Carbon::parse('2026-08-30 00:05:00', 'Asia/Beirut')]);
        $outside = $this->order('CC-BEIRUT-OUT', 'accepted', ['accepted_at' => Carbon::parse('2026-08-29 23:59:59', 'Asia/Beirut')]);
        $this->actingAs($this->cashier)->get(route('cashier.orders.index', ['status' => 'accepted']))
            ->assertSee($inside->public_reference)->assertDontSee($outside->public_reference);
    }

    public function test_history_defaults_to_last_seven_days_and_shows_older_accepted_and_cancelled(): void
    {
        $accepted = $this->order('CC-HISTORY-A', 'accepted', ['accepted_at' => now()->subDays(3)]);
        $cancelled = $this->order('CC-HISTORY-C', 'cancelled', ['cancelled_at' => now()->subDays(4), 'cancellation_reason' => 'Duplicate order']);
        $tooOld = $this->order('CC-HISTORY-OLD', 'accepted', ['accepted_at' => now()->subDays(8)]);
        $this->actingAs($this->cashier)->get(route('cashier.orders.index', ['status' => 'history']))
            ->assertSee($accepted->public_reference)->assertSee($cancelled->public_reference)->assertDontSee($tooOld->public_reference)
            ->assertSee('Accepted and cancelled online orders.');
    }

    public function test_history_status_filters_use_the_relevant_event_timestamp(): void
    {
        $accepted = $this->order('CC-ONLY-ACCEPT', 'accepted', ['accepted_at' => now()->subDay()]);
        $cancelled = $this->order('CC-ONLY-CANCEL', 'cancelled', ['accepted_at' => now()->subDays(2), 'cancelled_at' => now()->subDay(), 'cancellation_reason' => 'Wrong order']);
        $this->actingAs($this->cashier)->get('/cashier?status=history&history_status=accepted')->assertSee($accepted->public_reference)->assertDontSee($cancelled->public_reference);
        $this->actingAs($this->cashier)->get('/cashier?status=history&history_status=cancelled')->assertSee($cancelled->public_reference)->assertDontSee($accepted->public_reference);
    }

    public function test_history_today_week_month_and_custom_ranges(): void
    {
        $today = $this->order('CC-RANGE-TODAY', 'accepted', ['accepted_at' => now()->subHour()]);
        $week = $this->order('CC-RANGE-WEEK', 'accepted', ['accepted_at' => now()->startOfWeek()->addHour()]);
        $month = $this->order('CC-RANGE-MONTH', 'cancelled', ['cancelled_at' => now()->startOfMonth()->addDay(), 'cancellation_reason' => 'Other']);
        $this->actingAs($this->cashier)->get('/cashier?status=history&range=today')->assertSee($today->public_reference)->assertDontSee($week->public_reference);
        $this->actingAs($this->cashier)->get('/cashier?status=history&range=this_week')->assertSee($today->public_reference)->assertSee($week->public_reference)->assertDontSee($month->public_reference);
        $this->actingAs($this->cashier)->get('/cashier?status=history&range=this_month')->assertSee($today->public_reference)->assertSee($month->public_reference);
        $this->actingAs($this->cashier)->get('/cashier?status=history&range=custom&from=2026-08-01&to=2026-08-02')->assertSee($month->public_reference)->assertDontSee($today->public_reference);
    }

    public function test_history_filters_partial_customer_name_and_phone(): void
    {
        $match = $this->order('CC-FADEL', 'accepted', ['accepted_at' => now(), 'customer_name' => 'Abou Hamdan Fadel', 'phone' => '71659337']);
        $other = $this->order('CC-MAYA', 'accepted', ['accepted_at' => now(), 'customer_name' => 'Maya', 'phone' => '70111111']);
        $this->actingAs($this->cashier)->get('/cashier?status=history&customer=fadel')->assertSee($match->public_reference)->assertDontSee($other->public_reference);
        $this->actingAs($this->cashier)->get('/cashier?status=history&phone=7165')->assertSee($match->public_reference)->assertDontSee($other->public_reference);
    }

    public function test_each_operational_view_searches_name_and_phone_within_its_scope(): void
    {
        foreach (['new', 'accepted', 'cancelled'] as $status) {
            $timestamps = $status === 'accepted' ? ['accepted_at' => now()] : ($status === 'cancelled' ? ['cancelled_at' => now(), 'cancellation_reason' => 'Other'] : []);
            $match = $this->order('CC-SEARCH-'.strtoupper($status), $status, $timestamps + ['customer_name' => 'Search Person', 'phone' => '70987654']);
            $other = $this->order('CC-OTHER-'.strtoupper($status), $status, $timestamps + ['customer_name' => 'Other Person', 'phone' => '70111111']);
            $this->actingAs($this->cashier)->get('/cashier?status='.$status.'&q=Search')->assertSee($match->public_reference)->assertDontSee($other->public_reference);
            $this->actingAs($this->cashier)->get('/cashier?status='.$status.'&q=9876')->assertSee($match->public_reference)->assertDontSee($other->public_reference);
        }
    }

    public function test_admin_dashboard_contains_real_chart_top_item_reason_and_busy_hour_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'active' => true]);
        $item = MenuItem::firstOrFail();
        $accepted = $this->order('CC-REPORT-A', 'accepted', ['accepted_at' => now(), 'ordered_at' => now()->setTime(9, 15), 'grand_total' => 12]);
        $accepted->items()->create(['menu_item_id' => $item->id, 'item_name_snapshot' => 'Cappuccino', 'unit_price_snapshot' => 4, 'quantity' => 3, 'line_total' => 12]);
        $this->order('CC-REPORT-C', 'cancelled', ['cancelled_at' => now(), 'ordered_at' => now()->setTime(10, 0), 'cancellation_reason' => 'Item unavailable']);
        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['range' => 'today']));
        $response->assertOk()->assertSee('ONLINE ORDERS TREND')->assertSee('BUSY ORDER TIMES')->assertSee('Cappuccino')->assertSee('Item unavailable');
        $dashboard = $response->viewData('dashboard');
        $this->assertSame(2, $dashboard['period_total']);
        $this->assertSame(3, $dashboard['kpis']['items']);
        $this->assertSame(1, $dashboard['busy_hours']->firstWhere('label', '9AM')['value']);
    }

    public function test_cashier_reports_render_for_operational_staff(): void
    {
        $this->actingAs($this->cashier)->get(route('cashier.orders.index'))
            ->assertOk()->assertSee('HISTORY');
        $this->actingAs($this->cashier)->get('/cashier/reports')
            ->assertOk()->assertSee('Total sales')->assertSee('Print report');

        $manager = User::factory()->create(['role' => 'manager', 'active' => true]);
        $this->actingAs($manager)->get('/cashier/reports')
            ->assertOk()->assertSee('Reports');
        $this->actingAs($this->cashier)->get('/cashier/reports/export')->assertNotFound();
    }

    private function order(string $reference, string $status, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'public_reference' => $reference, 'customer_name' => 'Test Guest', 'phone' => '70123456', 'order_type' => 'takeaway',
            'source' => 'website', 'subtotal' => 5, 'grand_total' => 5, 'status' => $status, 'ordered_at' => now(),
        ], $overrides));
    }
}
