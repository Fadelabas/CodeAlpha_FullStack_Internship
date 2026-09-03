@extends('layouts.public',['title'=>'Gallery | Coffee Code'])
@section('content')
<section class="page-hero gallery-hero"><p class="eyebrow">ATMOSPHERE</p><h1>A place to pause.<br><em>A reason to stay.</em></h1></section>
<section class="section gallery-section"><header class="gallery-intro"><p class="eyebrow">MOMENTS AT COFFEE CODE</p><p>A quiet look at the cups, conversations, and details that shape our space.</p></header><div class="editorial-grid gallery-full">@forelse($gallery as $item)<figure><button class="gallery-button" data-lightbox-src="{{ $item->image_url }}" data-lightbox-alt="{{ $item->alt_text }}"><img src="{{ $item->image_url }}" alt="{{ $item->alt_text }}" width="900" height="1100" loading="lazy"></button>@if($item->caption)<figcaption>{{ $item->caption }}</figcaption>@endif</figure>@empty<div class="empty-state">The gallery is being curated.</div>@endforelse</div></section>
<dialog class="lightbox" data-lightbox><button data-lightbox-close aria-label="Close image">×</button><img src="" alt=""></dialog>
@endsection
