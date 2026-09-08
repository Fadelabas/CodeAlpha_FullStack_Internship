@php
$ig=$settings['instagram']??'';
$ig=$ig?(str_starts_with($ig,'https://')?$ig:'https://www.instagram.com/'.ltrim($ig,'@')):null;
$wa=preg_replace('/[^0-9]/','',$settings['whatsapp']??'');
if(str_starts_with($wa,'00')) $wa=substr($wa,2);
$socials=['Instagram'=>[$ig,'M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4Z M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M17 7h.01'], 'TikTok'=>[$settings['tiktok']??null,'M14 3v12a4 4 0 1 1-4-4 M14 3c0 4 3 6 7 6'], 'WhatsApp'=>[preg_match('/^[1-9][0-9]{6,14}$/',$wa)?'https://wa.me/'.$wa:null,'M20 11a8 8 0 0 1-12 7l-5 2 1-5A8 8 0 1 1 20 11 M8 7c0 5 4 8 8 8l1-3-3-1-1 1-2-2 1-1-1-3Z']];
@endphp
<div class="social-links" aria-label="Social links">@foreach($socials as $label=>[$href,$path])@if($href)<a href="{{ $href }}" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $path }}"/></svg><span>{{ $label }}</span></a>@endif @endforeach</div>
