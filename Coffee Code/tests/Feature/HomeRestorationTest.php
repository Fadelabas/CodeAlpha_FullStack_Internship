<?php
namespace Tests\Feature;
use App\Models\{MenuItem,SiteSetting,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class HomeRestorationTest extends TestCase {
 use RefreshDatabase;
 public function test_original_products_photographs_and_copy_are_visible(): void {
  $this->seed();
  $response=$this->get('/')->assertOk();
  $response->assertViewHas('previewItems',fn($items)=>$items->pluck('slug')->sort()->values()->all()===collect(['cappuccino','iced-spanish-latte','pistachio-latte','iced-matcha-latte','butter-croissant','cheesecake-slice'])->sort()->values()->all());
  $response->assertViewHas('featured',fn($items)=>$items->count()===4)->assertViewHas('freshBites',fn($items)=>$items->pluck('slug')->all()===['butter-croissant','turkey-cheese-croissant','halloumi-sandwich']);
  $response->assertViewHas('seasonal',fn($item)=>$item->slug==='pistachio-latte'&&$item->image_path==='images/menu/pistachio-latte-v2.webp');
  foreach(['hero-coffee-code-v2.webp','precision-pour.webp','cappuccino.webp','iced-matcha-latte.webp','cheesecake-slice.webp','pistachio-latte-v2.webp','iced-spanish-latte.webp','butter-croissant.webp','turkey-cheese-croissant.webp','halloumi-sandwich.webp'] as $image)$response->assertSee($image);
  $response->assertSee('Your summer code.')->assertSee('Try the Pistachio Latte')->assertSee('Coffee crafted with intention. Fresh bites made for every moment.')->assertSee('One unmistakable character.')->assertSee('data-src=',false);
 }
 public function test_admin_can_select_more_than_old_limits_and_hide_seasonal(): void {
  $this->seed();MenuItem::query()->update(['featured'=>true,'signature'=>true,'home_bites'=>true]);
  $count=MenuItem::count();$this->get('/')->assertViewHas('previewItems',fn($items)=>$items->count()===$count)->assertViewHas('featured',fn($items)=>$items->count()===$count)->assertViewHas('freshBites',fn($items)=>$items->count()===$count);
  SiteSetting::put('home_seasonal_item_id','');$this->get('/')->assertViewHas('seasonal',null)->assertDontSee('class="section seasonal-new"',false);
  $product=MenuItem::where('slug','cappuccino')->first();SiteSetting::put('home_seasonal_item_id',(string)$product->id);$this->get('/')->assertViewHas('seasonal',fn($item)=>$item->id===$product->id);
  $product->update(['available'=>false]);$this->get('/')->assertViewHas('seasonal',null);
 }
}
