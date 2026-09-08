<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuItemRequest;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuItemController extends Controller
{
    public function __construct(private MediaService $media) {}

    public function index(Request $request): View
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer', 'exists:menu_categories,id'],
            'availability' => ['nullable', Rule::in(['available', 'unavailable'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $items = MenuItem::with('category')
            ->when($request->string('q')->trim()->toString(), function (Builder $query, string $term): void {
                $escaped = addcslashes($term, '%_\\');
                $query->where('name', 'like', "%{$escaped}%");
            })
            ->when($request->integer('category'), fn (Builder $query, int $category) => $query->where('menu_category_id', $category))
            ->when($request->input('availability') === 'available', fn (Builder $query) => $query->where('available', true))
            ->when($request->input('availability') === 'unavailable', fn (Builder $query) => $query->where('available', false))
            ->orderBy('sort_order')->orderBy('name')->paginate(18)->withQueryString();

        return view('admin.items.index', ['items' => $items, 'categories' => MenuCategory::orderBy('sort_order')->get()]);
    }

    public function create(): View
    {
        return view('admin.items.form', ['item' => new MenuItem, 'categories' => MenuCategory::orderBy('sort_order')->get()]);
    }

    public function store(MenuItemRequest $r): RedirectResponse
    {
        $data = $this->data($r);
        if ($r->hasFile('image')) {
            $data['image_path'] = $this->media->storeImage($r->file('image'), 'menu');
        }MenuItem::create($data);

        return redirect()->route('admin.menu-items.index')->with('success', 'Menu item created.');
    }

    public function edit(MenuItem $menuItem): View
    {
        return view('admin.items.form', ['item' => $menuItem, 'categories' => MenuCategory::orderBy('sort_order')->get()]);
    }

    public function update(MenuItemRequest $r, MenuItem $menuItem): RedirectResponse
    {
        $data = $this->data($r);
        if ($r->hasFile('image')) {
            $new = $this->media->storeImage($r->file('image'), 'menu');
            $this->media->deleteOwned($menuItem->image_path, 'menu');
            $data['image_path'] = $new;
        }$menuItem->update($data);

        return redirect()->route('admin.menu-items.index')->with('success', 'Menu item updated.');
    }

    public function destroy(MenuItem $menuItem): RedirectResponse
    {
        $this->media->deleteOwned($menuItem->image_path, 'menu');
        $menuItem->delete();

        return back()->with('success', 'Menu item deleted.');
    }

    public function availability(MenuItem $menuItem): RedirectResponse
    {
        $menuItem->update(['available' => ! $menuItem->available]);

        return back()->with('success', $menuItem->available ? 'Menu item is now available.' : 'Menu item is now unavailable.');
    }

    private function data(MenuItemRequest $r): array
    {
        return $r->safe()->except('image') + ['signature' => $r->boolean('signature'), 'home_bites' => $r->boolean('home_bites'), 'featured' => $r->boolean('featured'), 'available' => $r->boolean('available'), 'active' => $r->boolean('active')];
    }
}
