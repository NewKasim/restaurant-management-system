<?php

namespace App\Http\Requests\Payment;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [Payment::class, $this->route('invoice')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $balance = $this->route('invoice')->balance();

        return [
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.$balance, 'decimal:0,2'],
            'tendered_amount' => ['nullable', 'numeric', 'gte:amount', 'max:1000000', 'decimal:0,2'],
            // UPI: 12 digit UTR (optional); Card: last 4 digits / approval code (optional)
            'reference' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\- ]+$/'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.max' => 'Amount cannot be more than the balance (:max).',
            'tendered_amount.gte' => 'Cash received is less than the amount.',
            'reference.regex' => 'Reference can contain only letters, digits, space and dash.',
        ];
    }
}
