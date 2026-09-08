@extends('layouts.admin', ['heading' => 'Overview', 'hideTop' => true])
@section('content')
@php
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $rangeLabels = ['today'=>'Today','yesterday'=>'Yesterday','this_week'=>'This Week','last_7_days'=>'Last 7 Days','this_month'=>'This Month','last_30_days'=>'Last 30 Days','custom'=>'Custom'];
    $trendMax = max(1, $dashboard['trend']->max('value'));
    $trendDivisor = max(1, $dashboard['trend']->count() - 1);
    $trendLabelEvery = max(1, (int) ceil($dashboard['trend']->count() / 6));
    $trendPoints = $dashboard['trend']->values()->map(fn ($point, $index) => (24 + ($index / $trendDivisor) * 552).','. (174 - ($point['value'] / $trendMax) * 130))->join(' ');
    $percent = fn ($value) => $dashboard['period_total'] ? round(($value / $dashboard['period_total']) * 100) : 0;
    $statusTotal = max(1, array_sum($dashboard['statuses']));
    $newDegrees = ($dashboard['statuses']['new'] / $statusTotal) * 360;
    $acceptedDegrees = ($dashboard['statuses']['accepted'] / $statusTotal) * 360;
    $cancelledDegrees = ($dashboard['statuses']['cancelled'] / $statusTotal) * 360;
@endphp
<section class="dashboard-heading">
    <div><p class="kicker">{{ strtoupper($greeting) }}</p><h1>Coffee Code Overview</h1><p>Today · {{ now()->format('F j, Y') }}</p></div>
    <form class="dashboard-range" method="get">
        <label>Analytics period<select name="range" data-admin-range>@foreach($rangeLabels as $key=>$label)<option value="{{ $key }}" @selected($dashboard['range'] === $key)>{{ $label }}</option>@endforeach</select></label>
        <div class="dashboard-custom-dates" data-admin-custom-dates @if($dashboard['range'] !== 'custom') hidden @endif><label>From<input type="date" name="from" value="{{ request('from', $dashboard['from']->toDateString()) }}"></label><label>To<input type="date" name="to" value="{{ request('to', $dashboard['to']->toDateString()) }}"></label></div>
        <button type="submit">Update</button>
    </form>
</section>
<div class="dashboard-period-note">Analytics: {{ $dashboard['from']->format('M j, Y') }} – {{ $dashboard['to']->format('M j, Y') }} · Asia/Beirut</div>

<section class="dashboard-kpis" aria-label="Today's online order metrics">
    @foreach([
        ['New Orders', $dashboard['kpis']['new'], 'Current pending online orders'],
        ['Accepted Today', $dashboard['kpis']['accepted'], 'Accepted using accepted_at'],
        ['Cancelled Today', $dashboard['kpis']['cancelled'], 'Cancelled using cancelled_at'],
        ['Accepted Order Value', '$'.number_format($dashboard['kpis']['value'], 2), 'Accepted online value today'],
        ['Average Accepted Order', '$'.number_format($dashboard['kpis']['average'], 2), 'Today’s accepted average'],
        ['Items Ordered', $dashboard['kpis']['items'], 'Accepted online items today'],
    ] as [$label,$value,$context])
    <article><span>{{ $label }}</span><strong>{{ $value }}</strong><small>{{ $context }}</small></article>
    @endforeach
</section>

<section class="dashboard-analytics">
    <article class="dashboard-card trend-panel">
        <header><div><p class="kicker">ONLINE ORDERS TREND</p><h2>{{ $rangeLabels[$dashboard['range']] }}</h2></div><strong>{{ $dashboard['period_total'] }} orders</strong></header>
        @if($dashboard['period_total'])
        <div class="dashboard-trend"><svg viewBox="0 0 600 210" role="img" aria-label="Online order count trend"><line x1="24" y1="174" x2="576" y2="174"/><polyline points="{{ $trendPoints }}"/>
        @foreach($dashboard['trend']->values() as $index=>$point)
            <circle cx="{{ 24 + ($index / $trendDivisor) * 552 }}" cy="{{ 174 - ($point['value'] / $trendMax) * 130 }}" r="5"><title>{{ $point['label'] }}: {{ $point['value'] }} orders</title></circle>
            @if($index % $trendLabelEvery === 0 || $loop->last)<text x="{{ 24 + ($index / $trendDivisor) * 552 }}" y="201">{{ $point['label'] }}</text>@endif
        @endforeach
        </svg></div>
        @else<div class="analytics-empty">No online orders in this period.</div>@endif
    </article>

    <article class="dashboard-card status-panel">
        <header><div><p class="kicker">ORDER STATUS</p><h2>Current outcomes</h2></div></header>
        @if($dashboard['period_total'])<div class="status-visual"><div class="status-donut" style="--new-end:{{ $newDegrees }}deg;--accepted-end:{{ $newDegrees + $acceptedDegrees }}deg;--cancelled-end:{{ $newDegrees + $acceptedDegrees + $cancelledDegrees }}deg"><strong>{{ $dashboard['period_total'] }}</strong><span>orders</span></div><ul>@foreach(['new'=>'New','accepted'=>'Accepted','cancelled'=>'Cancelled','other'=>'Legacy status'] as $key=>$label)@if($dashboard['statuses'][$key] || $key !== 'other')<li class="{{ $key }}"><span>{{ $label }}</span><b>{{ $dashboard['statuses'][$key] }} · {{ $percent($dashboard['statuses'][$key]) }}%</b></li>@endif @endforeach</ul></div>@else<div class="analytics-empty">No status data for this period.</div>@endif
    </article>

    <article class="dashboard-card"><header><div><p class="kicker">ORDER TYPES</p><h2>Fulfilment mix</h2></div></header><div class="dashboard-bars">@foreach(['dine_in'=>'Dine-in','takeaway'=>'Takeaway','delivery'=>'Delivery'] as $key=>$label)<div><p><span>{{ $label }}</span><b>{{ $dashboard['types'][$key] }} · {{ $percent($dashboard['types'][$key]) }}%</b></p><i><span style="width:{{ $percent($dashboard['types'][$key]) }}%"></span></i></div>@endforeach</div></article>

    <article class="dashboard-card"><header><div><p class="kicker">ORDER SOURCES</p><h2>Website and QR</h2></div></header><div class="dashboard-bars">@foreach(['website'=>'Website','table_qr'=>'Table QR','general_qr'=>'General QR'] as $key=>$label)<div><p><span>{{ $label }}</span><b>{{ $dashboard['sources'][$key] }} · {{ $percent($dashboard['sources'][$key]) }}%</b></p><i><span style="width:{{ $percent($dashboard['sources'][$key]) }}%"></span></i></div>@endforeach</div></article>

    <article class="dashboard-card top-items-panel"><header><div><p class="kicker">TOP ITEMS</p><h2>Accepted favourites</h2></div></header><ol>@forelse($dashboard['top_items'] as $item)<li><b>{{ str_pad((string)$loop->iteration, 2, '0', STR_PAD_LEFT) }}</b><img src="{{ $item['image'] ?: asset('reference/coffee-code-logo-512.png') }}" alt="" width="46" height="46"><span><strong>{{ $item['name'] }}</strong><small>{{ $item['quantity'] }} ordered</small></span><em>${{ number_format($item['value'], 2) }}</em></li>@empty<li class="analytics-empty">No accepted item data in this period.</li>@endforelse</ol></article>

    <article class="dashboard-card busy-panel"><header><div><p class="kicker">BUSY ORDER TIMES</p><h2>Orders by hour</h2></div></header>@php($busyMax = max(1, $dashboard['busy_hours']->max('value')))<div class="dashboard-hours" role="img" aria-label="Online orders grouped by hour">@foreach($dashboard['busy_hours'] as $point)<div aria-label="{{ $point['label'] }}: {{ $point['value'] }} orders"><i style="height:{{ max(3, ($point['value'] / $busyMax) * 100) }}%"><span>{{ $point['value'] }}</span></i><small>{{ $point['label'] }}</small></div>@endforeach</div></article>

    <article class="dashboard-card cancellation-panel"><header><div><p class="kicker">CANCELLATION REASONS</p><h2>Cancellation insights</h2></div></header>@php($reasonMax = max(1, (int)($dashboard['cancellation_reasons']->max('aggregate') ?? 0)))<div class="dashboard-bars">@forelse($dashboard['cancellation_reasons'] as $reason)<div><p><span>{{ $reason->reason }}</span><b>{{ $reason->aggregate }}</b></p><i><span style="width:{{ ($reason->aggregate / $reasonMax) * 100 }}%"></span></i></div>@empty<div class="analytics-empty">No cancellations in this period.</div>@endforelse</div></article>
    
    <article class="dashboard-card recent-panel"><header><div><p class="kicker">RECENT ONLINE ORDERS</p><h2>Latest activity</h2></div><a href="{{ route('admin.orders.index') }}">View all</a></header><div class="recent-orders">@forelse($dashboard['recent_orders'] as $order)<a href="{{ route('admin.orders.show', $order) }}"><strong>{{ $order->public_reference }}</strong><span>{{ $order->customer_name }}</span><small>{{ ucfirst(str_replace('_','-',$order->normalizedType())) }} · {{ $order->ordered_at?->diffForHumans() }}</small><b class="order-state state-{{ $order->status }}">{{ ucfirst($order->status) }}</b><em>${{ number_format((float)$order->grand_total, 2) }}</em></a>@empty<div class="analytics-empty">No online orders yet.</div>@endforelse</div></article>
</section>

<section class="dashboard-card quick-start-panel"><header><div><p class="kicker">QUICK ACTIONS</p><h2>Manage Coffee Code</h2></div>@if($dashboard['pending_feedback'])<a href="{{ route('admin.content.index','testimonials') }}">{{ $dashboard['pending_feedback'] }} feedback awaiting review</a>@endif</header><div class="dashboard-actions"><a href="{{ route('admin.menu-items.create') }}">Add Menu Item</a><a href="{{ route('admin.menu-items.index') }}">Manage Menu</a><a href="{{ route('admin.content.create','gallery') }}">Add Gallery Image</a><a href="{{ route('admin.tables.index') }}">Tables & QR</a>@if(auth()->user()->isSuperAdmin())<a href="{{ route('admin.settings.edit') }}">Website Settings</a>@endif</div></section>
@endsection
