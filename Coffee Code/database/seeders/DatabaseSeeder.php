<?php

namespace Database\Seeders;

use App\Models\GalleryItem;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\SiteSetting;
use App\Models\StoryStage;
use App\Models\Testimonial;
use App\Models\CoffeeTable;
use App\Models\DeliveryArea;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['Table 01','01',1],['Table 02','02',2],['Table 03','03',3],['Table 07','07',7]] as [$name,$number,$sort]) CoffeeTable::updateOrCreate(['table_number'=>$number],['name'=>$name,'sort_order'=>$sort,'is_active'=>true]);
        foreach ([['Ferzol',2.00,10.00,20,35,1],['Zahle',3.00,12.00,25,40,2],['Taalabaya',4.00,15.00,30,45,3],['Chtaura',5.00,18.00,35,55,4]] as [$name,$fee,$minimum,$min,$max,$sort]) DeliveryArea::updateOrCreate(['name'=>$name],['fee'=>$fee,'minimum_order'=>$minimum,'estimated_min_minutes'=>$min,'estimated_max_minutes'=>$max,'sort_order'=>$sort,'is_active'=>true,'internal_note'=>'Editable local demo data; confirm pricing before production.']);
        $source = json_decode(file_get_contents(base_path('coffee-code-starter-assets/demo-menu.json')), true, flags: JSON_THROW_ON_ERROR);
        $featured = ['Coffee Code Signature', 'Iced Spanish Latte', 'Pistachio Latte', 'Iced Caramel Latte'];
        foreach ($source['categories'] as $categoryIndex => $data) {
            $category = MenuCategory::updateOrCreate(['slug' => $data['slug']], ['name' => $data['name'], 'sort_order' => $categoryIndex, 'active' => true]);
            foreach ($data['items'] as $itemIndex => $item) {
                $name = str_replace('CaffÃ¨', 'Caffè', $item['name']);
                MenuItem::updateOrCreate(['slug' => Str::slug($name)], [
                    'menu_category_id' => $category->id, 'name' => $name, 'description' => $item['description'], 'price' => $item['price'],
                    'signature' => in_array($name, $featured, true), 'home_bites' => in_array(Str::slug($name), ['butter-croissant','turkey-cheese-croissant','halloumi-sandwich'], true), 'badge' => $item['badge'] ?? null, 'featured' => in_array(Str::slug($name), ['cappuccino','iced-spanish-latte','pistachio-latte','iced-matcha-latte','butter-croissant','cheesecake-slice'], true), 'available' => true, 'active' => true,
                    'sort_order' => $itemIndex, 'image_path' => Str::slug($name) === 'pistachio-latte' ? 'images/menu/pistachio-latte-v2.webp' : 'images/menu/'.Str::slug($name).'.webp',
                ]);
            }
        }
        foreach ([
            ['Bean', 'Origin', 'Every cup starts with character — beans selected for balance, sweetness and clarity.', 'reference/drinks-3cups.jpg'],
            ['Grind', 'Precision', 'Dialled throughout the day so each extraction stays expressive and consistent.', 'reference/counter-barista.jpg'],
            ['Brew', 'Method', 'Time, temperature and technique aligned with intention.', 'reference/counter-barista.jpg'],
            ['Craft', 'Human touch', 'Measured by hand, finished with care and made for your moment.', 'reference/drinks-3cups.jpg'],
            ['Cup', 'Your ritual', 'The final code: thoughtful coffee, fresh bites and a warm place to pause.', 'reference/instagram-grid.jpg'],
        ] as $i => $stage) {
            StoryStage::updateOrCreate(['title' => $stage[0]], ['eyebrow' => $stage[1], 'body' => $stage[2], 'image_path' => $stage[3], 'sort_order' => $i, 'active' => true]);
        }
        foreach ([
            ['reference/counter-barista.jpg', 'Coffee Code barista working behind the warm wood counter', 'Craft behind the counter'],
            ['reference/drinks-3cups.jpg', 'Three signature iced drinks at Coffee Code', 'Signatures, served cold'],
            ['reference/instagram-grid.jpg', 'Coffee Code atmosphere and social moments', 'A glimpse inside Coffee Code'],
        ] as $i => $gallery) {
            GalleryItem::updateOrCreate(['image_path' => $gallery[0]], ['alt_text' => $gallery[1], 'caption' => $gallery[2], 'sort_order' => $i, 'active' => true]);
        }
        foreach ([
            ['Maya', 'A warm atmosphere and coffee made with real attention to detail.', 5],
            ['Karim', 'The iced Spanish latte has become part of my daily ritual.', 5],
            ['Lina', 'Coffee, fresh bites and a place that always feels considered.', 5],
        ] as $i => $review) {
            Testimonial::updateOrCreate(['customer_name' => $review[0]], ['status' => 'approved', 'quote' => $review[1], 'rating' => $review[2], 'sort_order' => $i, 'active' => true]);
        }
        $settings = [
            'home_seasonal_item_id' => (string) MenuItem::where('slug','pistachio-latte')->value('id'),
            'business_name' => 'Coffee Code', 'short_name' => 'C&C', 'tagline' => 'Precision in every cup', 'phone' => '+961 70 000 000',
            'whatsapp' => '+961 70 000 000', 'instagram' => 'coffee.code_cafe', 'address' => 'Ferzoul, Zahle, Lebanon',
            'opening_hours' => 'Open Daily — 7:00 AM to 12:00 AM', 'directions_url' => 'https://www.google.com/maps/search/?api=1&query=Ferzoul%2C+Zahle%2C+Lebanon',
            'hero_eyebrow' => 'COFFEE CODE · FERZOUL, ZAHLE', 'hero_headline' => 'Precision in Every Cup.',
            'hero_copy' => 'Coffee crafted with intention. Fresh bites made for every moment.',
            'hero_cta_primary_label' => 'Explore Menu', 'hero_cta_primary_url' => '/menu', 'hero_cta_secondary_label' => 'Visit Us', 'hero_cta_secondary_url' => '/visit-us',
            'hero_image' => 'images/brand/hero-coffee-code-v2.webp', 'logo' => 'reference/coffee-code-logo.png', 'favicon' => 'reference/coffee-code-logo-512.png',
            'signature_heading' => 'One unmistakable character.', 'signature_copy' => 'Four favourites. One unmistakable Coffee Code ritual.',
            'footer_copy' => 'Precision in every cup · Ferzoul, Zahle', 'seo_title' => 'Coffee Code | Specialty Coffee in Ferzoul, Zahle',
            'seo_description' => 'Coffee Code in Ferzoul, Zahle — carefully crafted coffee, signature drinks and fresh bites, open daily from 7 AM to midnight.',
        ];
        foreach ($settings as $key => $value) {
            SiteSetting::put($key, $value);
        }
    }
}
