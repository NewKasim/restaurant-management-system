<?php

namespace App\Http\Requests\Inventory;

use App\Enums\StockMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Manual stock entry: purchase, usage, wastage or physical-count adjustment.
 */
class StockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('recordMovement', [
            $this->route('ingredient'),
            StockMovementType::tryFrom((string) $this->input('type')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isAdjustment = $this->input('type') === StockMovementType::Adjustment->value;

        return [
            'type' => ['required', Rule::in(array_map(fn ($t) => $t->value, StockMovementType::manual()))],
            // Adjustment = physical count (can be 0); others = amount moved (> 0)
            'quantity' => ['required', 'numeric', $isAdjustment ? 'min:0' : 'gt:0', 'max:999999'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'notes' => [$isAdjustment || $this->input('type') === StockMovementType::Wastage->value ? 'required' : 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['notes.required' => 'Please write a reason for wastage / adjustment.'];
    }

    public function type(): StockMovementType
    {
        return StockMovementType::from($this->validated('type'));
    }
}
