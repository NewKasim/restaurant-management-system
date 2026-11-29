<?php

namespace App\Http\Requests\Order;

use Illuminate\Validation\Rule;

/**
 * Shared validation rules for the cart "items" array.
 */
trait OrderItemRules
{
    /**
     * @return array<string, mixed>
     */
    protected function itemRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.menu_item_id' => ['required', 'integer', 'distinct', Rule::exists('menu_items', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.notes' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function itemMessages(): array
    {
        return [
            'items.required' => 'Add at least one item to the order.',
            'items.min' => 'Add at least one item to the order.',
            'items.*.quantity.max' => 'Quantity cannot be more than 99.',
        ];
    }
}
