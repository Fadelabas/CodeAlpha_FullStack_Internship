@extends('layouts.public',['title'=>'Customer Feedback | Coffee Code'])
@section('content')
<section class="page-hero contact-hero"><p class="eyebrow">YOUR EXPERIENCE MATTERS</p><h1>A good cup.<br><em>A better conversation.</em></h1></section>
<section class="contact-page section"><div class="contact-aside"><p class="eyebrow">CUSTOMER FEEDBACK</p><h2>How was your visit?</h2><p>Tell us about your Coffee Code experience. We read every review.</p><p>{{ $settings['address']??'' }}</p><p>{{ $settings['opening_hours']??'' }}</p></div>
<form class="contact-form" action="{{ route('contact.store') }}" method="post">@csrf
@if(session('success'))<div class="notice success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert">Please check the highlighted fields.</div>@endif
<div class="honeypot" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
<div class="form-pair"><label>Name *<input name="name" autocomplete="name" value="{{ old('name') }}" required maxlength="100">@error('name')<small>{{ $message }}</small>@enderror</label><label>Phone (optional)<input name="phone" autocomplete="tel" inputmode="tel" value="{{ old('phone') }}" maxlength="30">@error('phone')<small>{{ $message }}</small>@enderror</label></div>
<label>Rating *<select name="rating" required><option value="">Choose your rating</option>@foreach([5=>'5 — Loved it',4=>'4 — Really good',3=>'3 — Good',2=>'2 — Could be better',1=>'1 — Disappointing'] as $value=>$label)<option value="{{ $value }}" @selected(old('rating')==$value)>{{ $label }}</option>@endforeach</select>@error('rating')<small>{{ $message }}</small>@enderror</label>
<label>Feedback *<textarea name="feedback" rows="5" minlength="10" maxlength="1000" placeholder="Tell us about your experience" required>{{ old('feedback') }}</textarea>@error('feedback')<small>{{ $message }}</small>@enderror</label><button class="button button-dark" type="submit">Send feedback</button></form></section>
@endsection
