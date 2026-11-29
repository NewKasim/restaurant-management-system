<?php

namespace App\Http\Requests\Inventory;

use App\Enums\StockUnit;
use App\Models\Ingredient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create / update a raw material. Opening stock is accepted only on create
 * (it is recorded as a purchase so the ledger stays complete).
 */
class IngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ingredient = $this->route('ingredient');

        return $ingredient
            ? $this->user()->can('update', $ingredient)
            : $this->user()->can('create', Ingredient::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->name),
            'supplier' => $this->supplier ? trim($this->supplier) : null,
            'is_active' => $this->boolean('is_active'),
            'cost_per_unit' => $this->input('cost_per_unit') ?: 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:100', Rule::unique('ingredients', 'name')->ignore($this->route('ingredient'))],
            'unit' => ['required', Rule::enum(StockUnit::class)],
            'min_stock' => ['required', 'numeric', 'min:0', 'max:999999'],
            'cost_per_unit' => ['required', 'numeric', 'min:0', 'max:999999'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'is_active' => ['boolean'],
        ];

        if (! $this->route('ingredient')) {
            $rules['opening_stock'] = ['nullable', 'numeric', 'min:0', 'max:999999'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['name.unique' => 'This raw material already exists.'];
    }
}
