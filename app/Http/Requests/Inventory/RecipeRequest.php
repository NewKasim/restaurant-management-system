<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Recipe (bill of materials) for one plate/portion of a menu item.
 */
class RecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('item'));
    }

    protected function prepareForValidation(): void
    {
        // Drop empty rows added in the UI
        $this->merge([
            'lines' => collect($this->input('lines', []))
                ->filter(fn ($l) => filled($l['ingredient_id'] ?? null) || filled($l['quantity'] ?? null))
                ->values()
                ->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lines' => ['array', 'max:50'],
            'lines.*.ingredient_id' => ['required', 'integer', 'distinct', 'exists:ingredients,id'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'lines.*.ingredient_id.distinct' => 'Same raw material is added twice.',
            'lines.*.ingredient_id.required' => 'Select a raw material.',
            'lines.*.quantity.gt' => 'Quantity must be more than 0.',
        ];
    }
}
