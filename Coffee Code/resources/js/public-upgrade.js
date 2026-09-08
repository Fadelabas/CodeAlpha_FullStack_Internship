const reduced = matchMedia('(prefers-reduced-motion: reduce)');
const reveal = new IntersectionObserver(entries => entries.forEach(({target,isIntersecting}) => {
 if(!isIntersecting)return;
 if(!reduced.matches) target.animate([{opacity:0,transform:`translateY(${innerWidth<781?14:26}px)`},{opacity:1,transform:'translateY(0)'}],{duration:innerWidth<781?450:650,easing:'cubic-bezier(.2,.7,.2,1)'});
 reveal.unobserve(target);
}),{threshold:.08});
const observe = root => root.querySelectorAll('.section-head,.bite-grid article,.gallery-full figure,.testimonial blockquote,.visit-details,.visit-photo,.contact-aside,.precision-copy,.precision-media,.seasonal-copy,.story-photo,.story-editorial,.moments-grid figure,.page-hero>*').forEach(el=>reveal.observe(el));
observe(document);

// Preserve the original product-image motion on laptop/desktop only.
if(!reduced.matches&&matchMedia('(min-width: 981px)').matches){
 const productImageMotion=new IntersectionObserver(entries=>entries.forEach(entry=>{
  entry.target.classList.toggle('is-image-motion-active',entry.isIntersecting);
 }),{rootMargin:'15% 0px',threshold:.05});
 document.querySelectorAll('.home-grid .product-tile,.menu-product-grid .product-tile').forEach(card=>productImageMotion.observe(card));
}

// Promote lazy Menu images well before they enter view; decoding never gates card reveal.
const lazyProductImages=[...document.querySelectorAll('.menu-product-grid img[data-product-image-load][loading="lazy"]')];
if(lazyProductImages.length){
 const productPreload=new IntersectionObserver(entries=>entries.forEach(entry=>{
  if(!entry.isIntersecting)return;
  const image=entry.target;
  image.loading='eager';
  image.decode?.().catch(()=>{});
  productPreload.unobserve(image);
 }),{rootMargin:'650px 0px',threshold:0});
 lazyProductImages.forEach(image=>productPreload.observe(image));
}

// Testimonials keep their horizontal motion on touch and pointer devices.
document.querySelectorAll('.testimonial-track').forEach(track=>{
 const slides=[...track.querySelectorAll('blockquote')];
 if(slides.length<2||reduced.matches)return;
 let index=0,timer=null,visible=false,userPaused=false;
 const show=next=>{
  index=(next+slides.length)%slides.length;
  track.scrollTo({left:slides[index].offsetLeft-track.offsetLeft,behavior:'smooth'});
 };
 const sync=()=>{
  clearInterval(timer);timer=null;
  if(visible&&!document.hidden&&!userPaused)timer=setInterval(()=>show(index+1),6000);
 };
 new IntersectionObserver(([entry])=>{visible=entry.isIntersecting;sync()},{threshold:.2}).observe(track);
 track.addEventListener('pointerdown',()=>{userPaused=true;sync()},{passive:true});
 track.addEventListener('pointerup',()=>{userPaused=false;sync()},{passive:true});
 track.addEventListener('touchend',()=>{userPaused=false;sync()},{passive:true});
 document.addEventListener('visibilitychange',sync);
 addEventListener('pagehide',()=>clearInterval(timer));
});
const dialog=document.querySelector('[data-lightbox]');
let galleryIndex=0,lastTrigger;
const pictures=()=>[...document.querySelectorAll('[data-lightbox-src]')];
function display(index){const list=pictures();galleryIndex=(index+list.length)%list.length;const item=list[galleryIndex],img=dialog.querySelector('img');img.src=item.dataset.lightboxSrc;img.alt=item.dataset.lightboxAlt;dialog.querySelector('[data-lightbox-caption]').textContent=`${galleryIndex+1} / ${list.length} · ${item.closest('figure').querySelector('figcaption')?.textContent||img.alt}`;}
document.addEventListener('click',async event=>{
 const trigger=event.target.closest('[data-lightbox-src]');
 if(trigger&&dialog){lastTrigger=trigger;display(pictures().indexOf(trigger));dialog.showModal();document.body.style.overflow='hidden';}
 const more=event.target.closest('[data-gallery-more]');if(!more)return;
 event.preventDefault();if(more.getAttribute('aria-busy')==='true')return;more.setAttribute('aria-busy','true');more.textContent='Loading moments…';
 try{const response=await fetch(more.href);if(!response.ok)throw Error();const page=new DOMParser().parseFromString(await response.text(),'text/html'),grid=document.querySelector('.gallery-full');page.querySelectorAll('.gallery-full figure').forEach(el=>grid.append(el));observe(grid);const next=page.querySelector('[data-gallery-more]');if(next){more.href=next.href;more.textContent='Load more moments';}else more.remove();}
 catch{more.textContent='Try loading more again';}finally{more.removeAttribute('aria-busy');}
});
if(dialog){dialog.querySelector('[data-lightbox-close]').onclick=()=>dialog.close();dialog.querySelector('[data-lightbox-prev]').onclick=()=>display(galleryIndex-1);dialog.querySelector('[data-lightbox-next]').onclick=()=>display(galleryIndex+1);dialog.addEventListener('close',()=>{document.body.style.overflow='';lastTrigger?.focus();});dialog.addEventListener('keydown',e=>{if(e.key==='ArrowLeft')display(galleryIndex-1);if(e.key==='ArrowRight')display(galleryIndex+1);});let touch;dialog.addEventListener('touchstart',e=>{touch=e.touches[0]},{passive:true});dialog.addEventListener('touchend',e=>{if(!touch)return;const dx=e.changedTouches[0].clientX-touch.clientX,dy=e.changedTouches[0].clientY-touch.clientY;if(Math.abs(dx)>50&&Math.abs(dx)>Math.abs(dy)*1.3)display(galleryIndex+(dx<0?1:-1));},{passive:true});}
