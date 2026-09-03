<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{CoffeeTable, DeliveryArea, MenuItem, Order};
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\{JsonResponse, RedirectResponse, Request};
use Illuminate\Validation\{Rule, ValidationException};
use Illuminate\View\View;

class OrderController extends Controller
{
    private array $onlineSources = ['website', 'general_qr', 'table_qr'];

    public function index(Request $request): View
    {
        $cashier = $request->user()->role === 'cashier';
        $cashier ? $this->validateCashierIndex($request) : $this->validateAdminIndex($request);
        if (! $cashier) {
            [$from, $to, $range] = $this->dateRange($request, 'last_30_days');
            $status = in_array($request->input('status'), ['new', 'accepted', 'cancelled'], true) ? $request->input('status') : 'all';
            $type = in_array($request->input('type'), ['dine_in', 'takeaway', 'delivery'], true) ? $request->input('type') : 'all';
            $source = in_array($request->input('source'), $this->onlineSources, true) ? $request->input('source') : 'all';
            $query = Order::with(['items.menuItem', 'receipt', 'accepter', 'canceller'])
                ->whereIn('source', $this->onlineSources)->whereBetween('ordered_at', [$from, $to])
                ->when($status !== 'all', fn (Builder $q) => $q->where('status', $status))
                ->when($type === 'takeaway', fn (Builder $q) => $q->whereIn('order_type', ['takeaway', 'pickup']))
                ->when($type !== 'all' && $type !== 'takeaway', fn (Builder $q) => $q->where('order_type', $type))
                ->when($source !== 'all', fn (Builder $q) => $q->where('source', $source));
            $this->applyOperationalSearch($query, $request->string('q')->trim()->toString());
            $orders = $query->latest('ordered_at')->paginate(18)->withQueryString();
            $activeFilterCount = collect(['status', 'type', 'source'])->filter(fn (string $key) => filled($request->input($key)) && $request->input($key) !== 'all')->count()
                + ($range !== 'last_30_days' ? 1 : 0);

            return view('admin.orders.admin-index', compact('orders', 'status', 'type', 'source', 'from', 'to', 'range', 'activeFilterCount'));
        }

        $status = in_array($request->string('status')->toString(), ['new', 'accepted', 'cancelled', 'history'], true) ? $request->string('status')->toString() : 'new';
        $query = Order::with(['items.menuItem', 'receipt', 'accepter', 'canceller'])->whereIn('source', $this->onlineSources);

        if ($status === 'history') {
            [$from, $to, $range] = $this->dateRange($request, 'last_7_days');
            $historyStatus = in_array($request->string('history_status')->toString(), ['accepted', 'cancelled'], true) ? $request->string('history_status')->toString() : 'all';
            $this->applyHistoryRange($query, $historyStatus, $from, $to);
            $this->applyHistoryFilters($query, $request);
            $query->orderByRaw('CASE WHEN status = ? THEN accepted_at ELSE cancelled_at END DESC', ['accepted']);
            $activeFilterCount = collect(['history_status', 'customer', 'phone', 'type', 'source'])
                ->filter(fn (string $key) => filled($request->input($key)) && $request->input($key) !== 'all')->count() + ($range !== 'last_7_days' ? 1 : 0);
        } else {
            $query->where('status', $status);
            if ($status === 'accepted') $query->whereBetween('accepted_at', $this->todayBounds())->latest('accepted_at');
            elseif ($status === 'cancelled') $query->whereBetween('cancelled_at', $this->todayBounds())->latest('cancelled_at');
            else $query->latest('ordered_at');
            $this->applyOperationalSearch($query, $request->string('q')->trim()->toString());
            $from = $to = $range = null; $historyStatus = 'all'; $activeFilterCount = 0;
        }

        $orders = $query->take(100)->get();
        $counters = $this->counters();
        return view('admin.orders.index', compact('orders', 'status', 'counters', 'from', 'to', 'range', 'historyStatus', 'activeFilterCount'));
    }

    public function reports(Request $request): RedirectResponse
    {
        return $request->user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('cashier.orders.index');
    }

    public function show(Order $order): View
    {
        abort_unless(in_array($order->source, $this->onlineSources, true), 404);
        return view('admin.orders.show', ['order' => $order->load(['items.menuItem', 'receipt.issuer', 'accepter', 'canceller', 'coffeeTable', 'deliveryArea'])]);
    }

    public function feed(Request $request): JsonResponse
    {
        $after = (int) $request->integer('after');
        $newOrders = Order::with('items.menuItem')->whereIn('source', $this->onlineSources)->where('status', 'new')->when($after, fn (Builder $q) => $q->where('id', '>', $after))->latest('ordered_at')->get();
        $status = in_array($request->string('status')->toString(), ['new', 'accepted', 'cancelled'], true) ? $request->string('status')->toString() : 'new';
        $query = Order::with(['items.menuItem', 'accepter', 'canceller'])->whereIn('source', $this->onlineSources)->where('status', $status);
        if ($status === 'accepted') $query->whereBetween('accepted_at', $this->todayBounds())->latest('accepted_at');
        elseif ($status === 'cancelled') $query->whereBetween('cancelled_at', $this->todayBounds())->latest('cancelled_at');
        else $query->latest('ordered_at');
        $orders = $query->take(100)->get();
        return response()->json(['html' => view('admin.orders._cards', compact('orders'))->render(), 'new_orders' => $newOrders, 'counters' => $this->counters(), 'latest_id' => (int) (Order::max('id') ?? 0)]);
    }

    public function accept(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        abort_unless(in_array($order->source, $this->onlineSources, true), 404);
        $changed = Order::whereKey($order->id)->where('status', 'new')->update(['status' => 'accepted', 'accepted_at' => now(), 'accepted_by' => $request->user()->id]);
        if (! $changed) return $request->expectsJson() ? response()->json(['message' => 'Already accepted or cancelled.'], 409) : back()->with('success', 'Order was already handled.');
        $order->statusEvents()->create(['from_status' => 'new', 'to_status' => 'accepted', 'changed_by_user_id' => $request->user()->id, 'created_at' => now()]);
        return $request->expectsJson() ? response()->json(['status' => 'accepted']) : redirect()->route('cashier.orders.index', ['status' => 'accepted'])->with('success', 'Order accepted');
    }

    public function update(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['cancelled'])], 'cancellation_reason' => 'required|string|max:250']);
        $source = strtolower(trim((string) $order->source)); $from = strtolower(trim((string) $order->status));
        if (! in_array($source, $this->onlineSources, true)) abort(404);
        if (! in_array($from, ['new', 'accepted'], true)) return $request->expectsJson() ? response()->json(['message' => $from === 'cancelled' ? 'This order was already cancelled.' : 'This order was already handled.'], 409) : back()->with('success', $from === 'cancelled' ? 'This order was already cancelled.' : 'This order was already handled.');
        $changed = Order::whereKey($order->id)->whereIn('status', ['new', 'accepted'])->update(['status' => 'cancelled', 'cancellation_reason' => $data['cancellation_reason'], 'cancelled_at' => now(), 'cancelled_by' => $request->user()->id]);
        if (! $changed) { $current = $order->fresh()->status; return $request->expectsJson() ? response()->json(['message' => $current === 'cancelled' ? 'This order was already cancelled.' : 'This order was already handled.'], 409) : back()->with('success', $current === 'cancelled' ? 'This order was already cancelled.' : 'This order was already handled.'); }
        $order->statusEvents()->create(['from_status' => $from, 'to_status' => 'cancelled', 'changed_by_user_id' => $request->user()->id, 'created_at' => now()]);
        return $request->expectsJson() ? response()->json(['status' => 'cancelled']) : back()->with('success', 'Order cancelled.');
    }

    private function applyOperationalSearch(Builder $query, string $term): void
    {
        if ($term === '') return;
        $escaped = addcslashes($term, '%_\\');
        $query->where(fn (Builder $search) => $search->where('customer_name', 'like', "%{$escaped}%")->orWhere('phone', 'like', "%{$escaped}%")->orWhere('public_reference', 'like', "%{$escaped}%"));
    }

    private function validateAdminIndex(Request $request): void
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'range' => ['nullable', Rule::in(['today', 'yesterday', 'this_week', 'last_7_days', 'this_month', 'last_30_days', 'custom'])],
            'from' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d', 'after_or_equal:from'],
            'status' => ['nullable', Rule::in(['all', 'new', 'accepted', 'cancelled'])],
            'type' => ['nullable', Rule::in(['all', 'dine_in', 'takeaway', 'delivery'])],
            'source' => ['nullable', Rule::in(['all', ...$this->onlineSources])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $this->validateCustomRangeLength($request);
    }

    private function validateCashierIndex(Request $request): void
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['new', 'accepted', 'cancelled', 'history'])],
            'q' => ['nullable', 'string', 'max:120'],
            'range' => ['nullable', Rule::in(['today', 'yesterday', 'this_week', 'last_7_days', 'this_month', 'last_30_days', 'custom'])],
            'from' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d', 'after_or_equal:from'],
            'history_status' => ['nullable', Rule::in(['all', 'accepted', 'cancelled'])],
            'customer' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'type' => ['nullable', Rule::in(['dine_in', 'takeaway', 'pickup', 'delivery'])],
            'source' => ['nullable', Rule::in($this->onlineSources)],
        ]);
        $this->validateCustomRangeLength($request);
    }

    private function validateCustomRangeLength(Request $request): void
    {
        if ($request->input('range') !== 'custom' || ! $request->filled(['from', 'to'])) return;
        if (Carbon::createFromFormat('Y-m-d', $request->string('from')->toString())->diffInDays(Carbon::createFromFormat('Y-m-d', $request->string('to')->toString())) > 366) {
            throw ValidationException::withMessages(['to' => 'The custom date range may not exceed 366 days.']);
        }
    }

    private function applyHistoryFilters(Builder $query, Request $request): void
    {
        foreach (['customer' => 'customer_name', 'phone' => 'phone'] as $input => $column) if ($term = trim((string) $request->input($input))) { $escaped = addcslashes($term, '%_\\'); $query->where($column, 'like', "%{$escaped}%"); }
        if (in_array($request->input('type'), ['dine_in', 'takeaway', 'pickup', 'delivery'], true)) $query->where('order_type', $request->input('type'));
        if (in_array($request->input('source'), $this->onlineSources, true)) $query->where('source', $request->input('source'));
    }

    private function applyHistoryRange(Builder $query, string $status, Carbon $from, Carbon $to): void
    {
        if ($status === 'accepted') $query->where('status', 'accepted')->whereBetween('accepted_at', [$from, $to]);
        elseif ($status === 'cancelled') $query->where('status', 'cancelled')->whereBetween('cancelled_at', [$from, $to]);
        else $query->where(function (Builder $events) use ($from, $to): void { $events->where(fn (Builder $q) => $q->where('status', 'accepted')->whereBetween('accepted_at', [$from, $to]))->orWhere(fn (Builder $q) => $q->where('status', 'cancelled')->whereBetween('cancelled_at', [$from, $to])); });
    }

    private function dateRange(Request $request, string $default): array
    {
        $range = in_array($request->input('range'), ['today', 'yesterday', 'this_week', 'last_7_days', 'this_month', 'last_30_days', 'custom'], true) ? $request->input('range') : $default;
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

    private function todayBounds(): array { return [now()->startOfDay(), now()->endOfDay()]; }

    private function counters(): array
    {
        $base = Order::whereIn('source', $this->onlineSources);
        return ['new' => (clone $base)->where('status', 'new')->count(), 'accepted_today' => (clone $base)->where('status', 'accepted')->whereBetween('accepted_at', $this->todayBounds())->count(), 'cancelled_today' => (clone $base)->where('status', 'cancelled')->whereBetween('cancelled_at', $this->todayBounds())->count()];
    }

    public function payment(Request $request, Order $order): RedirectResponse { $data = $request->validate(['payment_status' => ['required', Rule::in(['paid', 'refunded'])], 'payment_method' => ['required', Rule::in(['cash', 'card', 'other', 'cash_on_delivery'])]]); $order->update($data + ['paid_at' => $data['payment_status'] === 'paid' ? now() : $order->paid_at, 'paid_by' => $request->user()->id]); return back()->with('success', 'Payment updated.'); }
    public function edit(Order $order): View { abort_unless(config('features.built_in_pos'), 404); return view('admin.orders.edit', ['order' => $order->load('items'), 'menu' => MenuItem::where('active', true)->where('available', true)->orderBy('name')->get(), 'tables' => CoffeeTable::where('is_active', true)->orderBy('sort_order')->get(), 'areas' => DeliveryArea::where('is_active', true)->orderBy('sort_order')->get()]); }
    public function details(Request $request, Order $order): RedirectResponse { abort_unless(config('features.built_in_pos'), 404); return back(); }
}
