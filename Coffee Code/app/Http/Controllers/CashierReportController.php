<?php

namespace App\Http\Controllers;

use App\Models\{MenuItem, Order};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CashierReportController extends Controller
{
    public function __invoke(Request $request): View
    {
        $request->validate(['range' => ['nullable', Rule::in(['today', 'yesterday', 'last_7_days', 'last_30_days', 'custom'])], 'from' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d'], 'to' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d', 'after_or_equal:from']]);
        [$from, $to, $range] = $this->range($request);
        $valid = Order::query()->whereIn('status', ['accepted', 'preparing'])->whereBetween('ordered_at', [$from, $to]);
        $all = Order::query()->whereBetween('ordered_at', [$from, $to]);
        $sales = (float) (clone $valid)->sum('grand_total');
        $orders = (int) (clone $valid)->count();
        $types = (clone $valid)->selectRaw("CASE WHEN order_type = 'pickup' THEN 'takeaway' ELSE order_type END as type, COUNT(*) as orders, SUM(grand_total) as sales")->groupBy('type')->get()->keyBy('type');
        $payments = (clone $valid)->whereNotNull('payment_method')->selectRaw('payment_method, SUM(grand_total) as sales')->groupBy('payment_method')->pluck('sales', 'payment_method');
        $items = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')->whereIn('orders.status', ['accepted', 'preparing'])->whereBetween('orders.ordered_at', [$from, $to])->selectRaw('order_items.item_name_snapshot as name, MAX(order_items.menu_item_id) as menu_item_id, SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as revenue')->groupBy('order_items.item_name_snapshot')->orderByDesc('quantity')->limit(5)->get();
        $images = MenuItem::whereKey($items->pluck('menu_item_id')->filter())->get()->keyBy('id');
        $cancelled = (clone $all)->where('status', 'cancelled');
        $cancelledCount = (int) (clone $cancelled)->count();
        $chart = $this->chart($from, $to, in_array($range, ['today', 'yesterday'], true));

        $totalItems = (int) DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')->whereIn('orders.status', ['accepted', 'preparing'])->whereBetween('orders.ordered_at', [$from, $to])->sum('order_items.quantity');

        return view('cashier.reports', compact('from', 'to', 'range', 'sales', 'orders', 'types', 'payments', 'items', 'images', 'cancelledCount', 'chart', 'totalItems') + ['acceptedCount' => (int) (clone $all)->where('status', 'accepted')->count(), 'pendingCount' => (int) (clone $all)->where('status', 'new')->count(), 'cancelledValue' => (float) (clone $cancelled)->sum('grand_total'), 'recentOrders' => (clone $all)->with('items')->latest('ordered_at')->take(8)->get()]);
    }

    private function range(Request $request): array
    {
        $range = $request->input('range', 'today'); $now = now();
        [$from, $to] = match ($range) {
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'last_7_days' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'last_30_days' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            'custom' => [$request->date('from')->startOfDay(), $request->date('to')->endOfDay()],
            default => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
        };
        return [$from, $to, $range];
    }

    private function chart(Carbon $from, Carbon $to, bool $hourly): array
    {
        $driver = DB::connection()->getDriverName(); $bucket = $hourly ? ($driver === 'sqlite' ? "CAST(strftime('%H', ordered_at) AS INTEGER)" : 'HOUR(ordered_at)') : 'DATE(ordered_at)';
        $rows = Order::query()->whereIn('status', ['accepted', 'preparing'])->whereBetween('ordered_at', [$from, $to])->selectRaw("{$bucket} as bucket, SUM(grand_total) as value")->groupBy('bucket')->pluck('value', 'bucket');
        if ($hourly) return collect(range(7, 23))->map(fn ($hour) => ['label' => Carbon::createFromTime($hour)->format('gA'), 'value' => (float) ($rows[$hour] ?? 0)])->all();
        $points = []; for ($day = $from->copy()->startOfDay(); $day->lte($to); $day->addDay()) $points[] = ['label' => $day->format('M j'), 'value' => (float) ($rows[$day->toDateString()] ?? 0)]; return $points;
    }
}
