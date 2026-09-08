@extends('layouts.admin', ['heading' => 'Site & home settings'])
@section('content')
<form class="admin-form" enctype="multipart/form-data" method="post" action="{{ route('admin.settings.update') }}">
@csrf @method('put')
<p class="kicker">HOMEPAGE HERO & SIGNATURES</p>
<div class="field-grid">
@foreach(['hero_eyebrow'=>'Eyebrow','hero_headline'=>'Headline','hero_copy'=>'Supporting copy','hero_cta_primary_label'=>'Primary CTA label','hero_cta_primary_url'=>'Primary CTA URL','hero_cta_secondary_label'=>'Secondary CTA label','hero_cta_secondary_url'=>'Secondary CTA URL','signature_heading'=>'Signature heading','signature_copy'=>'Signature supporting copy'] as $key=>$label)
<label class="{{ in_array($key,['hero_copy','signature_copy'])?'span-2':'' }}">{{ $label }}<input name="{{ $key }}" value="{{ old($key,$settings[$key]??'') }}" required>@error($key)<small>{{ $message }}</small>@enderror</label>
@endforeach
<label>Desktop hero image <small>JPEG, PNG or WebP; max 5 MB / 6000×6000</small><input type="file" name="hero_image" accept="image/jpeg,image/png,image/webp"></label>
<label>Mobile hero image <small>Optional; desktop image is the fallback</small><input type="file" name="hero_mobile_image" accept="image/jpeg,image/png,image/webp"></label>
<label class="span-2">Muted hero video <small>Optional MP4/WebM; max 30 MB</small><input type="file" name="hero_video" accept="video/mp4,video/webm"></label>
</div>
<p class="form-note">Menu Items offers Featured (menu preview), Signature / homepage feature, and Fresh Bites homepage checkboxes. Only active and available items appear publicly.</p>
<label>Homepage seasonal feature<select name="home_seasonal_item_id"><option value="">Hide seasonal feature</option>@foreach($homeSeasonalItems as $product)<option value="{{ $product->id }}" @selected((string)old('home_seasonal_item_id',$settings['home_seasonal_item_id']??'')===(string)$product->id)>{{ $product->name }}{{ !$product->active||!$product->available?' (not currently orderable)':'' }}</option>@endforeach</select><small>Restored default: Pistachio Latte. Only active, available products are shown.</small>@error('home_seasonal_item_id')<small>{{ $message }}</small>@enderror</label>
<p class="kicker">BUSINESS & SEO</p>
<div class="field-grid">
@foreach(['business_name'=>'Business name','short_name'=>'Short name','tagline'=>'Tagline','phone'=>'Phone','whatsapp'=>'WhatsApp','instagram'=>'Instagram URL or username','tiktok'=>'TikTok URL','address'=>'Address','opening_hours'=>'Opening hours','directions_url'=>'Directions URL','footer_copy'=>'Footer copy','seo_title'=>'SEO title','seo_description'=>'SEO description'] as $key=>$label)
<label class="{{ in_array($key,['directions_url','footer_copy','seo_description'])?'span-2':'' }}">{{ $label }}<input name="{{ $key }}" value="{{ old($key,$settings[$key]??'') }}" @required(!in_array($key,['instagram','tiktok','whatsapp','footer_copy']))>@error($key)<small>{{ $message }}</small>@enderror</label>
@endforeach
<label>Replacement logo <small>JPEG, PNG or WebP</small><input type="file" name="logo" accept="image/jpeg,image/png,image/webp"></label>
<label>Replacement favicon <small>PNG or WebP, 32–1024 px</small><input type="file" name="favicon" accept="image/png,image/webp"></label>
</div>
<p class="form-note">The default logo uses a circular mask of the original Coffee Code sign. A replacement uploaded here overrides it.</p>
<button class="admin-button">Save settings</button>
</form>
@endsection
