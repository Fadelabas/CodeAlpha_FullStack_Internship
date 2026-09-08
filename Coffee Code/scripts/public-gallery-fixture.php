<?php
require __DIR__.'/home-qa-bootstrap.php';
for($i=0;$i<16;$i++) App\Models\GalleryItem::firstOrCreate(['alt_text'=>'Progressive gallery QA '.$i],['image_path'=>$i%2?'images/menu/cappuccino.webp':'images/brand/precision-pour.webp','caption'=>'Coffee details','active'=>true,'sort_order'=>100+$i]);
