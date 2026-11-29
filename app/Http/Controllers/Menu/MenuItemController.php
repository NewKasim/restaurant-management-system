<?php

namespace App\Http\Controllers\Menu;

use App\Enums\FoodType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\MenuItemRequest;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MenuItemController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', MenuItem::class);

        $filters = $request->only(['search', 'category', 'type', 'available']);

        $items = MenuItem::with('category')
            ->filter($filters)
            ->join('menu_categories', 'menu_categories.id', '=', 'menu_items.menu_category_id')
            ->orderBy('menu_categories.sort_order')
            ->orderBy('menu_items.sort_order')
            ->orderBy('menu_items.name')
            ->select('menu_items.*')
            ->paginate(24)
            ->withQueryString();

        return view('menu.items.index', [
            'items' => $items,
            'filters' => $filters,
            'categories' => MenuCategory::ordered()->get(['id', 'name']),
            'foodTypes' => FoodType::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', MenuItem::class);

        return $this->form(new MenuItem(['is_available' => true, 'food_type' => FoodType::Veg]));
    }

    public function store(MenuItemRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['image', 'remove_image']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('menu', 'public');
        }

        MenuItem::create($data);

        return redirect()->route('menu.items.index')->with('status', 'Menu item created.');
    }

    public function edit(MenuItem $item): View
    {
        Gate::authorize('update', $item);

        return $this->form($item);
    }

    public function update(MenuItemRequest $request, MenuItem $item): RedirectResponse
    {
        $data = $request->safe()->except(['image', 'remove_image']);
        $oldImage = $item->image_path;

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('menu', 'public');
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }

        $item->update($data);

        if ($oldImage && $oldImage !== $item->image_path) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('menu.items.index')->with('status', 'Menu item updated.');
    }

    /**
     * Soft delete: keeps the row for old orders/bills. Image is kept too.
     */
    public function destroy(MenuItem $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        $item->delete();

        return redirect()->route('menu.items.index')->with('status', 'Menu item deleted.');
    }

    public function toggleAvailability(Request $request, MenuItem $item): RedirectResponse
    {
        Gate::authorize('toggleAvailability', $item);

        $item->update(['is_available' => ! $item->is_available]);

        $message = $item->name.' is now '.($item->is_available ? 'available' : 'unavailable').'.';

        return back()->with('status', $message);
    }

    protected function form(MenuItem $item): View
    {
        return view('menu.items.form', [
            'item' => $item,
            'categories' => MenuCategory::ordered()->get(['id', 'name']),
            'foodTypes' => FoodType::cases(),
        ]);
    }
}
