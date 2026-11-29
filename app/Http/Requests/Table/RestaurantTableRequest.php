<?php

namespace App\Http\Requests\Table;

use App\Models\RestaurantTable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create / update a table.
 */
class RestaurantTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        $table = $this->route('table');

        return $table
            ? $this->user()->can('update', $table)
            : $this->user()->can('create', RestaurantTable::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'number' => strtoupper(trim((string) $this->number)),
            'area' => $this->area ? trim($this->area) : null,
            'is_active' => $this->boolean('is_active'),
            'sort_order' => $this->input('sort_order', 0) ?? 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'number' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9\-]+$/', Rule::unique('restaurant_tables', 'number')->ignore($this->route('table'))],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'area' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'number.regex' => 'Table number can contain only letters, digits and dash (e.g. T1, G-4).',
            'number.unique' => 'This table number already exists.',
        ];
    }
}
