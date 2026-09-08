<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Admin' }} · Coffee Code</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-body">
<a class="admin-skip-link" href="#admin-content">Skip to content</a>
<header class="admin-mobile-bar"><a href="{{ route('admin.dashboard') }}"><strong>C&amp;C</strong><span>Back Office</span></a><button type="button" data-admin-drawer-open aria-controls="admin-sidebar" aria-expanded="false" aria-label="Open navigation"><span></span><span></span><span></span></button></header>
<div class="admin-drawer-backdrop" data-admin-drawer-backdrop hidden></div>
<aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
    <div class="admin-sidebar-head"><a class="admin-brand" href="{{ route('admin.dashboard') }}">C&amp;C <small>BACK OFFICE</small></a><button type="button" data-admin-drawer-close aria-label="Close navigation">×</button></div>
    <nav>
        <p>Overview</p><a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
        <p>Operations</p><a href="{{ route('admin.orders.index') }}" @if(request()->routeIs('admin.orders.*')) aria-current="page" @endif>Orders &amp; Receipts</a><a href="{{ route('admin.menu-items.index') }}" @if(request()->routeIs('admin.menu-items.*')) aria-current="page" @endif>Menu</a><a href="{{ route('admin.menu-categories.index') }}" @if(request()->routeIs('admin.menu-categories.*')) aria-current="page" @endif>Categories</a><a href="{{ route('admin.tables.index') }}" @if(request()->routeIs('admin.tables.*')) aria-current="page" @endif>Tables &amp; QR Codes</a><a href="{{ route('admin.delivery-areas.index') }}" @if(request()->routeIs('admin.delivery-areas.*')) aria-current="page" @endif>Delivery Areas</a>
        <p>Website</p><a href="{{ route('admin.content.index','story') }}" @if(request()->routeIs('admin.content.*') && request()->route('type') === 'story') aria-current="page" @endif>Website Content</a><a href="{{ route('admin.content.index','bean-moment') }}" @if(request()->route('type')==='bean-moment') aria-current="page" @endif>Bean to Moment images</a><a href="{{ route('admin.content.index','gallery') }}" @if(request()->routeIs('admin.content.*') && request()->route('type') === 'gallery') aria-current="page" @endif>Gallery</a><a href="{{ route('admin.content.index','testimonials') }}" @if(request()->routeIs('admin.content.*') && request()->route('type') === 'testimonials') aria-current="page" @endif>Feedback / Testimonials</a>
        <p>Account</p>@if(auth()->user()->isSuperAdmin())<a href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>Users &amp; Staff</a><a href="{{ route('admin.settings.edit') }}" @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif>Settings</a>@endif<a href="{{ route('admin.profile.edit') }}" @if(request()->routeIs('admin.profile.*')) aria-current="page" @endif>My Profile</a><a href="{{ route('home') }}" target="_blank" rel="noopener">View website ↗</a>
    </nav>
    <form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit">Sign out</button></form>
</aside>
<main class="admin-main" id="admin-content">
    <div class="admin-content">
        @unless($hideTop ?? false)<header class="admin-top"><div><p class="kicker">COFFEE CODE OPERATIONS</p><h1>{{ $heading ?? 'Overview' }}</h1></div><span>{{ auth()->user()->name }} · {{ ucfirst(auth()->user()->role) }}</span></header>@endunless
        @if(session('success'))<div class="flash">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="flash error">{{ $errors->first() }}</div>@endif
        @yield('content')
    </div>
</main>
@stack('scripts')
</body>
</html>
