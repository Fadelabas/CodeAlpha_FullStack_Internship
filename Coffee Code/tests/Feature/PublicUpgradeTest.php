<?php
namespace Tests\Feature;
use App\Models\{Testimonial, User, MenuItem, GalleryItem, SiteSetting};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class PublicUpgradeTest extends TestCase {
 use RefreshDatabase;
 public function test_feedback_requires_moderation_and_never_exposes_contact_details(): void {
  $this->seed();
  $this->post('/contact',['name'=>'Review Guest','rating'=>4,'feedback'=>'A thoughtful cup and a lovely welcome.','phone'=>'PRIVATE70123456','email'=>'private@example.test'])->assertSessionHasNoErrors();
  $review=Testimonial::where('customer_name','Review Guest')->firstOrFail();
  $this->assertSame('pending',$review->status);$this->assertFalse($review->active);
  $this->get('/')->assertDontSee('A thoughtful cup');
  $this->patch('/admin/feedback/'.$review->id,['status'=>'approved'])->assertRedirect('/admin/login');
  $this->actingAs(User::factory()->create(['role'=>'cashier','active'=>true]))->patch('/admin/feedback/'.$review->id,['status'=>'approved'])->assertForbidden();
  $this->actingAs(User::factory()->create(['role'=>'admin','active'=>true]))->patch('/admin/feedback/'.$review->id,['status'=>'approved'])->assertRedirect();
  $this->get('/')->assertSee('A thoughtful cup')->assertDontSee('PRIVATE70123456')->assertDontSee('private@example.test');
  $this->patch('/admin/feedback/'.$review->id,['status'=>'rejected'])->assertRedirect();
  $this->get('/')->assertDontSee('A thoughtful cup');
 }
 public function test_feedback_validation_and_escaped_public_output(): void {
  $this->post('/contact',['name'=>'Guest','rating'=>6,'feedback'=>'short'])->assertSessionHasErrors(['rating','feedback']);
  $this->assertDatabaseCount('testimonials',0);
  $review=Testimonial::create(['customer_name'=>'Guest','quote'=>'<script>alert(1)</script>','rating'=>5,'status'=>'approved','active'=>true,'sort_order'=>0]);
  $this->get('/')->assertDontSee('<script>alert(1)</script>',false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;',false);
 }
 public function test_admin_selection_controls_homepage_and_gallery_is_paged(): void {
  $this->seed();MenuItem::query()->update(['featured'=>false,'signature'=>false,'home_bites'=>false]);
  $item=MenuItem::firstOrFail();$item->update(['signature'=>true,'home_bites'=>true,'featured'=>true]);
  $this->get('/')->assertViewHas('featured',fn($items)=>$items->count()===1&&$items->first()->id===$item->id)->assertViewHas('freshBites',fn($items)=>$items->count()===1);
  $item->update(['available'=>false]);$this->get('/')->assertViewHas('featured',fn($items)=>$items->isEmpty())->assertViewHas('freshBites',fn($items)=>$items->isEmpty());
  for($i=0;$i<20;$i++)GalleryItem::create(['image_path'=>'images/brand/precision-pour.webp','alt_text'=>'Gallery '.$i,'active'=>true,'sort_order'=>$i]);
  $this->get('/gallery')->assertViewHas('gallery',fn($items)=>$items->count()===12&&$items->hasMorePages())->assertSee('Load more moments');
  SiteSetting::put('tiktok','https://www.tiktok.com/@coffeecode');$this->get('/')->assertSee('https://www.tiktok.com/@coffeecode',false);
 }
 public function test_gallery_bulk_upload_preserves_each_image_and_order(): void {
  \Illuminate\Support\Facades\Storage::fake('public');
  $this->actingAs(User::factory()->create(['role'=>'admin','active'=>true]))->post('/admin/content/gallery',[
   'alt_text'=>'Afternoon coffee','caption'=>'The counter','sort_order'=>10,'active'=>1,
   'images'=>[\Illuminate\Http\UploadedFile::fake()->image('one.jpg',600,600),\Illuminate\Http\UploadedFile::fake()->image('two.jpg',600,600)]
  ])->assertSessionHasNoErrors()->assertRedirect('/admin/content/gallery');
  $this->assertDatabaseCount('gallery_items',2);
  $this->assertSame([10,11],GalleryItem::orderBy('sort_order')->pluck('sort_order')->all());
 }
}
