<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuCategoryRequest;
use App\Models\MenuCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MenuCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', ['categories' => MenuCategory::withCount('items')->orderBy('sort_order')->get()]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new MenuCategory]);
    }

    public function store(MenuCategoryRequest $r): RedirectResponse
    {
        MenuCategory::create($r->safe()->merge(['active' => $r->boolean('active')])->all());

        return redirect()->route('admin.menu-categories.index')->with('success', 'Category created.');
    }

    public function edit(MenuCategory $menuCategory): View
    {
        return view('admin.categories.form', ['category' => $menuCategory]);
    }

    public function update(MenuCategoryRequest $r, MenuCategory $menuCategory): RedirectResponse
    {
        $menuCategory->update($r->safe()->merge(['active' => $r->boolean('active')])->all());

        return redirect()->route('admin.menu-categories.index')->with('success', 'Category updated.');
    }

    public function destroy(MenuCategory $menuCategory): RedirectResponse
    {
        if ($menuCategory->items()->exists()) {
            return back()->withErrors(['category' => 'Move or remove dependent menu items before deleting this category.']);
        }$menuCategory->delete();

        return back()->with('success', 'Category deleted.');
    }
}
