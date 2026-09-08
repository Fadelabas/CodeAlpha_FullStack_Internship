@extends('layouts.public',['title'=>'Menu | Coffee Code'])
@section('content')
@if(session('table_context'))<div class="table-context">{{ session('table_context') }}</div>@endif
@if(session('table_unavailable'))<div class="table-context">{{ session('table_unavailable') }}</div>@endif
<header class="menu-intro"><div class="container"><div><p class="kicker">THE COFFEE CODE MENU</p><h1>Find Your Perfect Pour.</h1><p>From the first espresso to late-night fresh bites.</p></div><button class="btn btn-dark menu-order" data-cart-open>Order <span data-cart-count>0</span></button></div></header>
<section class="menu-catalog">
 <div class="menu-filter-wrap"><div class="container menu-tools"><div class="menu-filters" role="group" aria-label="Filter menu"><button class="active" data-menu-filter="all">All</button>@foreach($categories as $category)<button data-menu-filter="{{ $category->slug }}">{{ $category->name }}</button>@endforeach</div><label class="menu-search"><span class="sr-only">Search the menu</span><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg><input type="search" data-menu-search placeholder="Search coffee, matcha, bites..." autocomplete="off"></label></div></div>
 <div class="container product-grid menu-product-grid">
 @php($menuImageIndex = 0)
 @foreach($categories as $category)
  @foreach($category->items as $item)
  <article class="product-tile {{ !$item->available?'is-unavailable':'' }}" data-menu-item data-category="{{ $category->slug }}" data-search="{{ Str::lower($item->name.' '.$category->name.' '.$item->description) }}" @if($item->available)data-product-open data-id="{{ $item->id }}" data-name="{{ $item->name }}" data-price="{{ $item->price }}" data-image="{{ $item->image_url }}" data-description="{{ $item->description }}" data-product-category="{{ $category->name }}"@endif>
   <div class="product-photo"><img src="{{ $item->image_url }}" alt="{{ $item->name }}" width="800" height="1000" loading="{{ $menuImageIndex < 4 ? 'eager' : 'lazy' }}" @if($menuImageIndex < 2)fetchpriority="high"@endif decoding="async" data-product-image-load>@if($item->badge)<span class="pill">{{ $item->badge }}</span>@endif @unless($item->available)<span class="unavailable-label">Back soon</span>@endunless</div>
   <div class="product-meta"><small>{{ $category->name }}</small><h2>{{ $item->name }}</h2><p>{{ $item->description }}</p><footer><div>@if($item->old_price)<del>${{ number_format((float)$item->old_price,2) }}</del>@endif<strong>${{ number_format((float)$item->price,2) }}</strong></div>@if($item->available)<button type="button" data-add-item data-id="{{ $item->id }}" data-name="{{ $item->name }}" data-price="{{ $item->price }}" data-image="{{ $item->image_url }}" aria-label="Add {{ $item->name }} to order">+</button>@else<span>Unavailable</span>@endif</footer></div>
  </article>
  @php($menuImageIndex++)
  @endforeach
 @endforeach
 </div>
 <div class="container menu-empty" data-menu-empty hidden><h2>No matches yet.</h2><p>Try another Coffee Code favorite.</p></div>
</section>
@endsection
