<?php

namespace App\Http\Requests\Invoice;

use Illuminate\Foundation\Http\FormRequest;

class ShareInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('share', $this->route('invoice'));
    }

    protected function prepareForValidation(): void
    {
        // "98765 43210" / "+91-9876543210" -> "9876543210"
        if ($this->filled('phone')) {
            $digits = preg_replace('/\D/', '', (string) $this->input('phone'));
            $code = preg_replace('/\D/', '', (string) setting('whatsapp_country_code', '91'));
            if (strlen($digits) > 10 && str_starts_with($digits, $code)) {
                $digits = substr($digits, strlen($code));
            }
            if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
                $digits = substr($digits, 1);
            }
            $this->merge(['phone' => $digits]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // empty = WhatsApp lets staff pick the chat
            'phone' => ['nullable', 'regex:/^[6-9][0-9]{9}$/'],
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Enter a valid 10 digit mobile number.'];
    }
}
