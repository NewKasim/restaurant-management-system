<?php

namespace App\Http\Requests\Reservation;

use App\Enums\ReservationOccasion;
use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $reservation = $this->route('reservation');

        return $reservation ? $this->user()->can('update', $reservation) : $this->user()->can('create', Reservation::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_name' => trim((string) $this->customer_name),
            'customer_phone' => preg_replace('/\D/', '', (string) $this->customer_phone),
            'reserved_at' => $this->date && $this->time ? $this->date.' '.$this->time : null,
            'restaurant_table_id' => $this->restaurant_table_id ?: null,
            'occasion' => $this->occasion ?: null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'guests' => ['required', 'integer', 'min:1', 'max:50'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now()->addDays(90)->toDateString()],
            'time' => ['required', 'date_format:H:i'],
            'reserved_at' => ['required', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'min:30', 'max:480'],
            'restaurant_table_id' => ['nullable', 'integer', Rule::exists('restaurant_tables', 'id')],
            'occasion' => ['nullable', Rule::enum(ReservationOccasion::class)],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_phone.regex' => 'Enter a valid 10 digit Indian mobile number.',
            'date.before_or_equal' => 'Bookings can be taken up to 90 days ahead.',
        ];
    }
}
