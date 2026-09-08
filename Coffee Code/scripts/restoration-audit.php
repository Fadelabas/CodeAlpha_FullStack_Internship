<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{MenuItem,SiteSetting,BeanMomentImage};
use Illuminate\Support\Facades\DB;
$items=MenuItem::with('category')->orderBy('id')->get()->map(fn($i)=>['id'=>$i->id,'slug'=>$i->slug,'name'=>$i->name,'image_path'=>$i->image_path,'file_exists'=>is_file(public_path($i->image_path))||is_file(storage_path('app/public/'.$i->image_path)),'category'=>$i->category?->slug,'featured'=>$i->featured,'signature'=>$i->signature,'home_bites'=>$i->home_bites,'active'=>$i->active,'available'=>$i->available,'sort_order'=>$i->sort_order]);
$counts=[];foreach(['orders','order_items','menu_items','menu_categories','users','site_settings','gallery_items','testimonials','contact_messages'] as $table)$counts[$table]=DB::table($table)->count();
$data=['items'=>$items,'settings'=>array_intersect_key(SiteSetting::values(),array_flip(['hero_image','hero_mobile_image','hero_copy','hero_headline','hero_eyebrow','hero_cta_primary_label','hero_cta_secondary_label','signature_heading','signature_copy','home_seasonal_item_id'])),'bean_images'=>BeanMomentImage::get(['id','image_path','alt_text','active','sort_order'])->toArray(),'counts'=>$counts];
file_put_contents(base_path('.visual-qa-restoration/'.($argv[1]??'before').'.json'),json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
echo json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
