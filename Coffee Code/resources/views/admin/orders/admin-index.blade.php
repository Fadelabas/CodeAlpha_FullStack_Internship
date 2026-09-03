@extends('layouts.admin', ['heading' => 'Orders & Receipts'])
@section('content')
<section class="admin-page-heading order-admin-heading"><div><p class="kicker">ONLINE ORDER MANAGEMENT</p><h2>Orders & Receipts</h2><p>Manage and review online orders.</p></div><button type="button" class="admin-filter-button" data-admin-dialog-open><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>Filters @if($activeFilterCount)<b>{{ $activeFilterCount }}</b>@endif</button></section>
<div class="admin-order-tools">
    <form class="admin-order-search" method="get"><input type="hidden" name="range" value="{{ $range }}"><input type="hidden" name="from" value="{{ request('from') }}"><input type="hidden" name="to" value="{{ request('to') }}"><input type="hidden" name="status" value="{{ $status }}"><input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="source" value="{{ $source }}"><label class="sr-only" for="admin-order-q">Search orders</label><input id="admin-order-q" type="search" name="q" value="{{ request('q') }}" placeholder="Reference, customer, or phone..."><button type="submit">Search</button>@if(request('q'))<a href="{{ request()->fullUrlWithQuery(['q'=>null,'page'=>null]) }}" aria-label="Clear search">×</a>@endif</form>
    <div class="admin-filter-summary"><span>{{ $from->format('M j') }} – {{ $to->format('M j, Y') }}</span><span>{{ $status === 'all' ? 'All statuses' : ucfirst($status) }}</span><strong>{{ $orders->total() }} orders</strong></div>
</div>
<dialog class="admin-filter-dialog" data-admin-dialog><form method="get"><header><div><p class="kicker">FILTER ORDERS</p><h2>Filters</h2></div><button type="button" data-admin-dialog-close aria-label="Close filters">×</button></header><input type="hidden" name="q" value="{{ request('q') }}">
    <label>Date Range<select name="range" data-admin-range>@foreach(['today'=>'Today','yesterday'=>'Yesterday','this_week'=>'This Week','last_7_days'=>'Last 7 Days','this_month'=>'This Month','last_30_days'=>'Last 30 Days','custom'=>'Custom'] as $key=>$label)<option value="{{ $key }}" @selected($range === $key)>{{ $label }}</option>@endforeach</select></label>
    <div class="admin-custom-dates" data-admin-custom-dates @if($range !== 'custom') hidden @endif><label>From<input type="date" name="from" value="{{ request('from', $from->toDateString()) }}"></label><label>To<input type="date" name="to" value="{{ request('to', $to->toDateString()) }}"></label></div>
    <label>Status<select name="status"><option value="all">All</option>@foreach(['new'=>'New','accepted'=>'Accepted','cancelled'=>'Cancelled'] as $key=>$label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach</select></label>
    <label>Order Type<select name="type"><option value="all">All</option>@foreach(['dine_in'=>'Dine-in','takeaway'=>'Takeaway','delivery'=>'Delivery'] as $key=>$label)<option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>@endforeach</select></label>
    <label>Source<select name="source"><option value="all">All</option>@foreach(['website'=>'Website','table_qr'=>'Table QR','general_qr'=>'General QR'] as $key=>$label)<option value="{{ $key }}" @selected($source === $key)>{{ $label }}</option>@endforeach</select></label>
    <footer><a href="{{ route('admin.orders.index') }}">Reset</a><button type="submit">Apply Filters</button></footer>
</form></dialog>

<div class="admin-order-grid">
@forelse($orders as $order)
<article class="admin-order-card state-{{ $order->status }}">
    <header><div><span>{{ $order->normalizedType() === 'dine_in' ? 'DINE-IN' : strtoupper($order->normalizedType()) }}</span><h3><a href="{{ route('admin.orders.show', $order) }}">{{ $order->public_reference }}</a></h3></div><time datetime="{{ $order->ordered_at?->toIso8601String() }}">{{ $order->ordered_at?->format('M j · g:i A') }}</time></header>
    <div class="admin-order-badges"><span>{{ $order->source === 'table_qr' ? 'TABLE QR' : ($order->source === 'general_qr' ? 'GENERAL QR' : 'WEBSITE') }}</span><span>{{ strtoupper($order->status) }}</span>@if($order->delivery_area_snapshot)<span>{{ $order->delivery_area_snapshot }}</span>@endif</div>
    <dl class="admin-order-customer"><div><dt>Customer</dt><dd>{{ $order->customer_name }}</dd></div><div><dt>Phone</dt><dd>{{ $order->phone ?: 'Not provided' }}</dd>@if($order->phone)<a href="tel:{{ preg_replace('/[^+\d]/', '', $order->phone) }}">Call</a>@endif</div></dl>
    <ul class="admin-order-items">@foreach($order->items->take(3) as $item)<li><img src="{{ $item->menuItem?->image_url ?: asset('reference/coffee-code-logo-512.png') }}" alt="" width="46" height="46"><span><b>{{ $item->quantity }}×</b> {{ $item->item_name_snapshot }}</span><strong>${{ number_format((float)$item->line_total, 2) }}</strong></li>@endforeach @if($order->items->count()>3)<li class="more-items">+{{ $order->items->count()-3 }} more items</li>@endif</ul>
    <div class="admin-order-total"><span>Total</span><strong>${{ number_format((float)$order->grand_total, 2) }}</strong></div>
    @if($order->status === 'accepted')<p class="admin-order-event">Accepted by {{ $order->accepter?->name ?? 'staff' }} · {{ $order->accepted_at?->format('M j · g:i A') }}</p>@elseif($order->status === 'cancelled')<p class="admin-order-event">Cancelled by {{ $order->canceller?->name ?? 'staff' }} · {{ $order->cancelled_at?->format('M j · g:i A') }}<strong>{{ $order->cancellation_reason }}</strong></p>@endif
    <a class="admin-order-view" href="{{ route('admin.orders.show', $order) }}">View order details</a>
</article>
@empty<div class="admin-empty"><strong>No orders match these filters.</strong><a href="{{ route('admin.orders.index') }}">Reset filters</a></div>@endforelse
</div>
{{ $orders->links('admin._pagination') }}
@endsection
