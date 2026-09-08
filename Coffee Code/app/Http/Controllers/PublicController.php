<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use App\Models\BeanMomentImage;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\SiteSetting;
use App\Models\StoryStage;
use App\Models\Testimonial;
use App\Models\CoffeeTable;
use App\Models\DeliveryArea;
use Illuminate\View\View;

class PublicController extends Controller
{
    private function shared(): array
    {
        return [
            'settings' => SiteSetting::values(),
            'searchItems' => MenuItem::with('category')->where('active', true)->where('available', true)->orderBy('sort_order')->get()->map(fn (MenuItem $item) => [
                'id' => $item->id, 'name' => $item->name, 'category' => $item->category?->name ?? '',
                'description' => $item->description ?? '', 'price' => (float) $item->price, 'image' => $item->image_url,
            ]), 'activeTables' => CoffeeTable::where('is_active',true)->orderBy('sort_order')->get(),
            'deliveryAreas' => DeliveryArea::where('is_active',true)->orderBy('sort_order')->get(),
            'scannedTable' => session('coffee_table_id') ? CoffeeTable::where('is_active',true)->find(session('coffee_table_id')) : null,
        ];
    }

    public function home(): View
    {
        $publishedItems = fn ($query) => $query->where('active', true)->where('available', true)->orderBy('sort_order');
        $beanImages = BeanMomentImage::where('active', true)->orderBy('sort_order')->orderBy('id')->get();
        if ($beanImages->isEmpty()) {
            $beanImages = collect(config('website.bean_moment_demo_images'))->map(fn ($image) => (object) [
                'image_url' => asset($image['path']), 'alt_text' => $image['alt_text'],
            ]);
        }

        return view('public.home', $this->shared() + [
            'beanImages' => $beanImages,
            'freshBites' => MenuItem::whereHas('category', fn ($q) => $q->where('active', true))->where('home_bites', true)->where('available', true)->where('active', true)->orderBy('sort_order')->get(),
            'featured' => MenuItem::with('category')->where('active', true)->where('available', true)->where('signature', true)->whereHas('category', fn ($q) => $q->where('active', true))->orderBy('sort_order')->get(),
            'categories' => MenuCategory::with(['items' => $publishedItems])->where('active', true)->orderBy('sort_order')->get(),
            'previewItems' => MenuItem::with('category')->where('active', true)->where('available', true)->where('featured', true)->whereHas('category', fn ($q) => $q->where('active', true))->orderBy(MenuCategory::select('sort_order')->whereColumn('menu_categories.id', 'menu_items.menu_category_id'))->orderBy('sort_order')->orderBy('id')->get(),
            'seasonal' => MenuItem::whereKey(SiteSetting::values()['home_seasonal_item_id'] ?? null)->where('active', true)->where('available', true)->whereHas('category', fn ($q) => $q->where('active', true))->first(),
            'testimonials' => Testimonial::where('status', 'approved')->where('active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function menu(): View
    {
        return view('public.menu', $this->shared() + ['categories' => MenuCategory::with(['items' => fn ($q) => $q->where('active', true)->orderBy('sort_order')])->where('active', true)->orderBy('sort_order')->get()]);
    }

    public function story(): View
    {
        return view('public.story', $this->shared() + ['stages' => StoryStage::where('active', true)->orderBy('sort_order')->get()]);
    }

    public function gallery(): View
    {
        return view('public.gallery', $this->shared() + ['gallery' => GalleryItem::where('active', true)->orderBy('sort_order')->orderBy('id')->paginate(12)]);
    }

    public function visit(): View
    {
        return view('public.visit', $this->shared());
    }

    public function contact(): View
    {
        return view('public.contact', $this->shared());
    }
}
