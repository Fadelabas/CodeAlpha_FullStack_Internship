<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  // Original teaser came from these slugs; featured previously meant signatures.
  DB::table('menu_items')->whereIn('slug',['cappuccino','iced-spanish-latte','pistachio-latte','iced-matcha-latte','butter-croissant','cheesecake-slice'])->update(['featured'=>true]);
  DB::table('menu_items')->whereIn('slug',['coffee-code-signature','iced-caramel-latte'])->update(['featured'=>false]);
  DB::table('menu_items')->whereIn('slug',['coffee-code-signature','pistachio-latte','iced-caramel-latte','iced-spanish-latte'])->update(['signature'=>true]);
  DB::table('menu_items')->whereIn('slug',['butter-croissant','turkey-cheese-croissant','halloumi-sandwich'])->update(['home_bites'=>true]);
  // Chicken Wrap was not in the original first-three Fresh Bites composition.
  DB::table('menu_items')->where('slug','chicken-wrap')->update(['home_bites'=>false]);
  $id=DB::table('menu_items')->where('slug','pistachio-latte')->value('id');
  if($id) DB::table('site_settings')->updateOrInsert(['key'=>'home_seasonal_item_id'],['value'=>(string)$id,'type'=>'text']);
  // Restore original published copy only where the dormant seed copy resurfaced.
  foreach([
   'hero_copy'=>['Fresh bites, signature drinks and carefully crafted coffee — every day from 7 AM until midnight.','Coffee crafted with intention. Fresh bites made for every moment.'],
   'hero_cta_secondary_label'=>['Visit Coffee Code','Visit Us'],
   'signature_heading'=>['Signatures, precisely made.','One unmistakable character.'],
  ] as $key=>[$old,$restored]) DB::table('site_settings')->where('key',$key)->where('value',$old)->update(['value'=>$restored]);
 }
 public function down(): void {
  // Data restoration is intentionally retained; do not undo later Admin choices.
 }
};
