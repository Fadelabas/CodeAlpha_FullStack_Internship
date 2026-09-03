@extends('layouts.admin', ['heading' => 'Menu Items'])
@section('content')
<section class="admin-page-heading"><div><p class="kicker">PRODUCT MANAGEMENT</p><h2>Menu Items</h2><p>Manage pricing, availability, imagery, and menu placement.</p></div><a class="admin-button" href="{{ route('admin.menu-items.create') }}">+ Add Item</a></section>
<form class="menu-toolbar" method="get">
    <label class="menu-search"><span class="sr-only">Search menu items</span><input name="q" value="{{ request('q') }}" placeholder="Search menu item name..."></label>
    <label><span class="sr-only">Category</span><select name="category"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((int)request('category') === $category->id)>{{ $category->name }}</option>@endforeach</select></label>
    <label><span class="sr-only">Availability</span><select name="availability"><option value="">All availability</option><option value="available" @selected(request('availability') === 'available')>Available</option><option value="unavailable" @selected(request('availability') === 'unavailable')>Unavailable</option></select></label>
    <button type="submit">Filter</button>
    @if(request()->hasAny(['q','category','availability']))<a href="{{ route('admin.menu-items.index') }}">Reset</a>@endif
</form>
<div class="menu-admin-grid">
@forelse($items as $item)
<article class="menu-admin-card">
    <img src="{{ $item->image_url ?: asset('reference/coffee-code-logo-512.png') }}" alt="" width="88" height="88" loading="lazy">
    <div class="menu-admin-copy"><span>{{ $item->category?->name ?? 'Uncategorised' }}</span><h3>{{ $item->name }}</h3><strong>${{ number_format((float)$item->price, 2) }}</strong><div class="menu-flags"><span class="status {{ $item->active ? 'on' : 'off' }}">{{ $item->active ? 'Active' : 'Hidden' }}</span><span class="status {{ $item->available ? 'on' : 'off' }}">{{ $item->available ? 'Available' : 'Unavailable' }}</span>@if($item->featured)<span class="status gold">Featured</span>@endif</div></div>
    <div class="menu-admin-actions"><a href="{{ route('admin.menu-items.edit', $item) }}">Edit</a><form method="post" action="{{ route('admin.menu-items.availability', $item) }}">@csrf @method('patch')<button type="submit">{{ $item->available ? 'Mark unavailable' : 'Mark available' }}</button></form><form method="post" action="{{ route('admin.menu-items.destroy', $item) }}" onsubmit="return confirm('Delete this menu item?')">@csrf @method('delete')<button type="submit">Delete</button></form></div>
</article>
@empty
<div class="admin-empty"><strong>No menu items match these filters.</strong><a href="{{ route('admin.menu-items.index') }}">Reset filters</a></div>
@endforelse
</div>
{{ $items->links('admin._pagination') }}
@endsection
