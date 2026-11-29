<?php

namespace App\Http\Requests\Billing;

use App\Enums\DiscountType;
use App\Http\Requests\UpdateSettingsRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Used for both live preview and final bill generation.
 */
class GenerateBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('bill', $this->route('order'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'apply_service_charge' => $this->boolean('apply_service_charge'),
            'split_mode' => $this->input('split_mode', 'none'),
            'customer_gstin' => $this->customer_gstin ? strtoupper(trim($this->customer_gstin)) : null,
            'discount_type' => $this->filled('discount_value') && (float) $this->discount_value > 0 ? $this->discount_type : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'discount_type' => ['nullable', Rule::enum(DiscountType::class)],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:1000000', 'decimal:0,2'],
            'apply_service_charge' => ['boolean'],
            'split_mode' => ['required', Rule::in(['none', 'equal', 'items'])],
            'split_count' => ['nullable', 'required_if:split_mode,equal', 'integer', 'min:2', 'max:20'],
            'item_splits' => ['nullable', 'required_if:split_mode,items', 'array'],
            'item_splits.*' => ['integer', 'min:1', 'max:20'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'regex:/^[6-9][0-9]{9}$/'],
            'redeem_points' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'customer_gstin' => ['nullable', 'size:15', 'regex:'.UpdateSettingsRequest::GSTIN_REGEX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_phone.regex' => 'Enter a valid 10 digit Indian mobile number.',
            'customer_gstin.regex' => 'Enter a valid 15 character GSTIN.',
            'split_count.required_if' => 'Enter number of people for equal split.',
        ];
    }
}
