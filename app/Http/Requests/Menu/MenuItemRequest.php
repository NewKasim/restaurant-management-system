<?php

namespace App\Http\Requests\Menu;

use App\Enums\FoodType;
use App\Models\MenuItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Used for both create and update of a menu item.
 */
class MenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('item');

        return $item
            ? $this->user()->can('update', $item)
            : $this->user()->can('create', MenuItem::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->name),
            'is_available' => $this->boolean('is_available'),
            'sort_order' => $this->input('sort_order', 0) ?? 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'menu_category_id' => ['required', 'integer', Rule::exists('menu_categories', 'id')],
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('menu_items', 'name')
                    ->where('menu_category_id', $this->input('menu_category_id'))
                    ->whereNull('deleted_at')
                    ->ignore($this->route('item')),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999.99', 'decimal:0,2'],
            'food_type' => ['required', Rule::enum(FoodType::class)],
            'is_available' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'This item already exists in the selected category.',
            'menu_category_id.required' => 'Please choose a category.',
        ];
    }
}
