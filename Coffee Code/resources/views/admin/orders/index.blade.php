@extends(auth()->user()->role === 'cashier' ? 'layouts.cashier' : 'layouts.admin', ['heading' => 'Orders'])
@section('content')
@php($cashier = auth()->user()->role === 'cashier')
@if(! $cashier)
<section class="order-toolbar"><div><p class="kicker">ORDER HISTORY</p><h2>Orders</h2></div></section>
@else
<div class="incoming-toast" data-incoming-toast hidden role="status" aria-live="polite"></div>
<nav class="order-filters" aria-label="Order views">
 <a class="{{ $status === 'new' ? 'active' : '' }}" href="{{ route('cashier.orders.index', ['status'=>'new']) }}">NEW <span data-counter="new">{{ $counters['new'] }}</span></a>
 <a class="{{ $status === 'accepted' ? 'active' : '' }}" href="{{ route('cashier.orders.index', ['status'=>'accepted']) }}">ACCEPTED <span data-counter="accepted_today">{{ $counters['accepted_today'] }}</span></a>
 <a class="{{ $status === 'cancelled' ? 'active' : '' }}" href="{{ route('cashier.orders.index', ['status'=>'cancelled']) }}">CANCELLED <span data-counter="cancelled_today">{{ $counters['cancelled_today'] }}</span></a>
 <a class="{{ $status === 'history' ? 'active' : '' }}" href="{{ route('cashier.orders.index', ['status'=>'history']) }}">HISTORY</a>
</nav>
@if($status === 'history')
<section class="view-heading history-heading"><div><p class="kicker">ARCHIVE</p><h1>Order History</h1><p>Accepted and cancelled online orders.</p></div><button class="icon-action filter-toggle" type="button" data-history-open aria-haspopup="dialog"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>Filters @if($activeFilterCount)<b>{{ $activeFilterCount }}</b>@endif</button></section>
<div class="history-summary"><span>{{ $from->format('M j') }} – {{ $to->format('M j, Y') }}</span><span>{{ ucfirst($historyStatus) }} statuses</span><strong>{{ $orders->count() }} results</strong></div>
<dialog class="history-dialog" data-history-dialog><form method="get" class="history-filter-form"><input type="hidden" name="status" value="history">
 <header><div><p class="kicker">FILTER ORDER HISTORY</p><h2>Filters</h2></div><button type="button" class="dialog-close" data-history-close aria-label="Close filters">×</button></header>
 <label>Date Range<select name="range" data-range-select>@foreach(['today'=>'Today','yesterday'=>'Yesterday','this_week'=>'This Week','last_7_days'=>'Last 7 Days','this_month'=>'This Month','last_30_days'=>'Last 30 Days','custom'=>'Custom'] as $key=>$label)<option value="{{ $key }}" @selected($range === $key)>{{ $label }}</option>@endforeach</select></label>
 <div class="custom-dates" data-custom-dates @if($range !== 'custom') hidden @endif><label>From<input type="date" name="from" value="{{ request('from', $from->toDateString()) }}"></label><label>To<input type="date" name="to" value="{{ request('to', $to->toDateString()) }}"></label></div>
 <label>Status<select name="history_status"><option value="all">All</option><option value="accepted" @selected($historyStatus === 'accepted')>Accepted</option><option value="cancelled" @selected($historyStatus === 'cancelled')>Cancelled</option></select></label>
 <label>Customer Name<input name="customer" value="{{ request('customer') }}" placeholder="Name..."></label><label>Phone<input name="phone" value="{{ request('phone') }}" inputmode="tel" placeholder="Phone..."></label>
 <details @if(request('type') || request('source')) open @endif><summary>More Filters</summary><div class="more-filter-grid"><label>Order Type<select name="type"><option value="">All</option>@foreach(['dine_in'=>'Dine-in','takeaway'=>'Takeaway','delivery'=>'Delivery'] as $key=>$label)<option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>@endforeach</select></label><label>Source<select name="source"><option value="">All</option>@foreach(['website'=>'Website','table_qr'=>'Table QR','general_qr'=>'General QR'] as $key=>$label)<option value="{{ $key }}" @selected(request('source') === $key)>{{ $label }}</option>@endforeach</select></label></div></details>
 <footer><a href="{{ route('cashier.orders.index', ['status'=>'history']) }}">Reset</a><button type="submit">Apply Filters</button></footer>
</form></dialog>
@else
<section class="view-heading operational-heading"><div><p class="kicker">ONLINE ORDERS</p><h1>{{ $status === 'new' ? 'New Orders' : ($status === 'accepted' ? 'Accepted Today' : 'Cancelled Today') }}</h1></div><button class="icon-action search-toggle" type="button" aria-label="Search {{ strtolower($status === 'new' ? 'new orders' : ($status === 'accepted' ? 'accepted today orders' : 'cancelled today orders')) }}" title="Search orders" aria-expanded="{{ request('q') ? 'true' : 'false' }}" aria-controls="operational-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6"/><path d="m16 16 4 4"/></svg></button></section>
<form id="operational-search" class="operational-search {{ request('q') ? 'is-open' : '' }}" method="get"><input type="hidden" name="status" value="{{ $status }}"><label class="sr-only" for="order-q">Search customer name or phone</label><input id="order-q" name="q" value="{{ request('q') }}" placeholder="Search customer name or phone..." autocomplete="off"><button type="button" class="operational-search-close" data-search-close aria-label="Close search">×</button></form>
@endif
@endif
<div class="order-board {{ $status === 'history' ? 'history-board' : '' }}" data-order-board data-latest-id="{{ \App\Models\Order::max('id') ?? 0 }}" data-feed-url="{{ $cashier ? route('cashier.orders.feed', ['status'=>$status]) : '' }}" data-current-status="{{ $status }}" data-poll-board="{{ $cashier && $status === 'new' && !request('q') ? '1' : '0' }}">@include('admin.orders._cards')</div>
@endsection
