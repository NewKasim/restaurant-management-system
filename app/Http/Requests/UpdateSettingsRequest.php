<?php

namespace App\Http\Requests;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /** Indian GSTIN: 2 digit state code + PAN + entity no. + Z + checksum. */
    /** UPI VPA: handle@bank */
    public const UPI_REGEX = '/^[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}$/';

    public const GSTIN_REGEX = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/';

    public function authorize(): bool
    {
        return $this->user()->can('update', Setting::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'gstin' => $this->gstin ? strtoupper(trim($this->gstin)) : null,
        ]);
        if ($this->has('loyalty_enabled')) {
            $this->merge(['loyalty_enabled' => $this->boolean('loyalty_enabled') ? '1' : '0']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'restaurant_name' => ['required', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'regex:/^[6-9][0-9]{9}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'pincode' => ['nullable', 'digits:6'],
            'gstin' => ['nullable', 'string', 'size:15', 'regex:'.self::GSTIN_REGEX],
            'fssai_number' => ['nullable', 'digits:14'],
            'gst_rate' => ['required', 'numeric', 'min:0', 'max:28'],
            'service_charge_rate' => ['required', 'numeric', 'min:0', 'max:20'],
            'currency_symbol' => ['required', 'string', 'max:5'],
            'invoice_prefix' => ['required', 'string', 'max:5', 'alpha_num'], // GST invoice no. max 16 chars
            'invoice_footer' => ['nullable', 'string', 'max:255'],
            'upi_id' => ['nullable', 'string', 'max:100', 'regex:'.self::UPI_REGEX],
            'upi_payee_name' => ['nullable', 'string', 'max:50'],
            'loyalty_enabled' => ['sometimes', 'required', 'in:0,1'],
            'loyalty_points_per_100' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100'],
            'loyalty_point_value' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:100'],
            'loyalty_min_redeem' => ['sometimes', 'required', 'integer', 'min:0', 'max:100000'],
            'loyalty_max_redeem_percent' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100'],
            'reservation_duration_minutes' => ['sometimes', 'required', 'integer', 'min:30', 'max:480'],
            'reservation_hold_minutes' => ['sometimes', 'required', 'integer', 'min:0', 'max:240'],
            'reservation_grace_minutes' => ['sometimes', 'required', 'integer', 'min:0', 'max:120'],
            'reservation_open_time' => ['sometimes', 'required', 'date_format:H:i'],
            'reservation_close_time' => ['sometimes', 'required', 'date_format:H:i', 'after:reservation_open_time'],
            'kitchen_delay_minutes' => ['sometimes', 'required', 'integer', 'min:1', 'max:120'],
            'dashboard_refresh_seconds' => ['sometimes', 'required', 'integer', 'in:0,15,30,60,120,300'],
            'whatsapp_country_code' => ['sometimes', 'required', 'digits_between:1,3'],
            'whatsapp_link_days' => ['sometimes', 'required', 'integer', 'min:0', 'max:90'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid 10 digit Indian mobile number.',
            'gstin.regex' => 'Enter a valid 15 character GSTIN (e.g. 27ABCDE1234F1Z5).',
            'gstin.size' => 'GSTIN must be exactly 15 characters.',
            'upi_id.regex' => 'Enter a valid UPI ID (e.g. spicegarden@okicici).',
        ];
    }
}
