<?php

namespace App\Http\Controllers\Menu;

use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\MenuCategoryRequest;
use App\Models\MenuCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MenuCategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', MenuCategory::class);

        $categories = MenuCategory::withCount('items')->ordered()->get();

        return view('menu.categories.index', compact('categories'));
    }

    public function create(): View
    {
        Gate::authorize('create', MenuCategory::class);

        return view('menu.categories.form', ['category' => new MenuCategory(['is_active' => true])]);
    }

    public function store(MenuCategoryRequest $request): RedirectResponse
    {
        MenuCategory::create($request->validated());

        return redirect()->route('menu.categories.index')->with('status', 'Category created.');
    }

    public function edit(MenuCategory $category): View
    {
        Gate::authorize('update', $category);

        return view('menu.categories.form', compact('category'));
    }

    public function update(MenuCategoryRequest $request, MenuCategory $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('menu.categories.index')->with('status', 'Category updated.');
    }

    public function destroy(MenuCategory $category): RedirectResponse
    {
        Gate::authorize('update', $category); // 403 for roles that cannot manage menu

        if (! Gate::allows('delete', $category)) {
            return back()->with('error', 'Category has items. Move or delete the items first.');
        }

        $category->delete();

        return redirect()->route('menu.categories.index')->with('status', 'Category deleted.');
    }
}
