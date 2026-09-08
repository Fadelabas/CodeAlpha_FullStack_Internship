<?php

namespace App\Services;

use App\Models\{Testimonial, MenuItem, Order};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OnlineOrderAnalytics
{
    public const SOURCES = ['website', 'general_qr', 'table_qr'];

    public function dashboard(Request $request): array
    {
        [$from, $to, $range] = $this->dateRange($request);
        $today = [now()->startOfDay(), now()->endOfDay()];
        $online = fn () => Order::query()->whereIn('source', self::SOURCES);
        $acceptedToday = $online()->where('status', 'accepted')->whereBetween('accepted_at', $today);
        $acceptedTodayCount = (clone $acceptedToday)->count();
        $acceptedTodayValue = (float) (clone $acceptedToday)->sum('grand_total');

        $kpis = [
            'new' => $online()->where('status', 'new')->count(),
            'accepted' => $acceptedTodayCount,
            'cancelled' => $online()->where('status', 'cancelled')->whereBetween('cancelled_at', $today)->count(),
            'value' => $acceptedTodayValue,
            'average' => $acceptedTodayCount ? $acceptedTodayValue / $acceptedTodayCount : 0,
            'items' => (int) DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereIn('orders.source', self::SOURCES)->where('orders.status', 'accepted')->whereBetween('orders.accepted_at', $today)
                ->sum('order_items.quantity'),
        ];

        $period = $online()->whereBetween('ordered_at', [$from, $to]);
        $total = (clone $period)->count();
        $types = (clone $period)->selectRaw('order_type, COUNT(*) as aggregate')->groupBy('order_type')->pluck('aggregate', 'order_type');
        $sources = (clone $period)->selectRaw('source, COUNT(*) as aggregate')->groupBy('source')->pluck('aggregate', 'source');
        $statuses = (clone $period)->whereIn('status', ['new', 'accepted', 'cancelled'])->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        return [
            'from' => $from,
            'to' => $to,
            'range' => $range,
            'kpis' => $kpis,
            'period_total' => $total,
            'types' => [
                'dine_in' => (int) ($types['dine_in'] ?? 0),
                'takeaway' => (int) (($types['takeaway'] ?? 0) + ($types['pickup'] ?? 0)),
                'delivery' => (int) ($types['delivery'] ?? 0),
            ],
            'sources' => collect(self::SOURCES)->mapWithKeys(fn (string $source) => [$source => (int) ($sources[$source] ?? 0)])->all(),
            'statuses' => [
                'new' => (int) ($statuses['new'] ?? 0),
                'accepted' => (int) ($statuses['accepted'] ?? 0),
                'cancelled' => (int) ($statuses['cancelled'] ?? 0),
                'other' => max(0, $total - (int) ($statuses['new'] ?? 0) - (int) ($statuses['accepted'] ?? 0) - (int) ($statuses['cancelled'] ?? 0)),
            ],
            'trend' => $this->trend($from, $to, in_array($range, ['today', 'yesterday'], true)),
            'top_items' => $this->topItems($from, $to),
            'busy_hours' => $this->busyHours($from, $to),
            'cancellation_reasons' => $this->cancellationReasons($from, $to),
            'recent_orders' => $online()->withCount('items')->latest('ordered_at')->take(7)->get(),
            'pending_feedback' => Testimonial::where('status', 'pending')->count(),
        ];
    }

    private function dateRange(Request $request): array
    {
        $range = in_array($request->input('range'), ['today', 'yesterday', 'this_week', 'last_7_days', 'this_month', 'last_30_days', 'custom'], true)
            ? (string) $request->input('range') : 'last_7_days';
        $now = now();
        [$from, $to] = match ($range) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfDay()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'last_30_days' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            'custom' => [$request->date('from')?->startOfDay() ?? $now->copy()->subDays(6)->startOfDay(), $request->date('to')?->endOfDay() ?? $now->copy()->endOfDay()],
            default => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
        };
        if ($from->greaterThan($to)) [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];

        return [$from, $to, $range];
    }

    private function trend(Carbon $from, Carbon $to, bool $hourly): Collection
    {
        $driver = DB::connection()->getDriverName();
        $expression = $hourly
            ? ($driver === 'sqlite' ? "CAST(strftime('%H', ordered_at) AS INTEGER)" : 'HOUR(ordered_at)')
            : 'DATE(ordered_at)';
        $rows = Order::query()->whereIn('source', self::SOURCES)->whereBetween('ordered_at', [$from, $to])
            ->selectRaw("{$expression} as bucket, COUNT(*) as aggregate")->groupBy('bucket')->orderBy('bucket')->get()->keyBy('bucket');
        if ($hourly) return collect(range(7, 23))->map(fn (int $hour) => ['label' => Carbon::createFromTime($hour)->format('gA'), 'value' => (int) ($rows->get($hour)?->aggregate ?? 0)]);

        $points = collect();
        for ($day = $from->copy()->startOfDay(); $day->lte($to); $day->addDay()) {
            $points->push(['label' => $day->format('M j'), 'value' => (int) ($rows->get($day->toDateString())?->aggregate ?? 0)]);
        }
        return $points;
    }

    private function topItems(Carbon $from, Carbon $to): Collection
    {
        $rows = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.source', self::SOURCES)->where('orders.status', 'accepted')->whereBetween('orders.accepted_at', [$from, $to])
            ->selectRaw('order_items.item_name_snapshot as name, MAX(order_items.menu_item_id) as menu_item_id, SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as value')
            ->groupBy('order_items.item_name_snapshot')->orderByDesc('quantity')->limit(5)->get();
        $images = MenuItem::whereKey($rows->pluck('menu_item_id')->filter())->get()->keyBy('id');

        return $rows->map(fn ($row) => ['name' => $row->name, 'quantity' => (int) $row->quantity, 'value' => (float) $row->value, 'image' => $images->get($row->menu_item_id)?->image_url]);
    }

    private function busyHours(Carbon $from, Carbon $to): Collection
    {
        $driver = DB::connection()->getDriverName();
        $expression = $driver === 'sqlite' ? "CAST(strftime('%H', ordered_at) AS INTEGER)" : 'HOUR(ordered_at)';
        $rows = Order::query()->whereIn('source', self::SOURCES)->whereBetween('ordered_at', [$from, $to])
            ->selectRaw("{$expression} as hour, COUNT(*) as aggregate")->groupBy('hour')->orderBy('hour')->get()->keyBy('hour');

        return collect(range(7, 23))->map(fn (int $hour) => ['label' => Carbon::createFromTime($hour)->format('gA'), 'value' => (int) ($rows->get($hour)?->aggregate ?? 0)]);
    }

    private function cancellationReasons(Carbon $from, Carbon $to): Collection
    {
        return Order::query()->whereIn('source', self::SOURCES)->where('status', 'cancelled')->whereBetween('cancelled_at', [$from, $to])
            ->whereNotNull('cancellation_reason')->selectRaw('cancellation_reason as reason, COUNT(*) as aggregate')
            ->groupBy('cancellation_reason')->orderByDesc('aggregate')->limit(6)->get();
    }
}
