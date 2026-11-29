<?php

namespace App\Http\Requests\Staff;

use App\Models\Shift;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shift = $this->route('shift');

        return $shift ? $this->user()->can('update', $shift) : $this->user()->can('create', Shift::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->name),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('shifts', 'name')->ignore($this->route('shift'))],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'grace_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'half_day_minutes' => ['required', 'integer', 'min:30', 'max:720'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['end_time.different' => 'End time must be different from start time.'];
    }
}
