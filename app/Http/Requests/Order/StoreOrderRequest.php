<?php

namespace App\Http\Requests\Order;

use App\Enums\OrderType;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    use OrderItemRules;

    public function authorize(): bool
    {
        return $this->user()->can('create', Order::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(OrderType::class)],
            'restaurant_table_id' => [
                'nullable', 'required_if:type,dine_in', 'integer',
                Rule::exists('restaurant_tables', 'id')->where('is_active', true),
            ],
            'guests' => ['nullable', 'integer', 'min:1', 'max:50'],
            'customer_name' => ['nullable', 'required_if:type,delivery', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'required_if:type,delivery', 'regex:/^[6-9][0-9]{9}$/'],
            'delivery_address' => ['nullable', 'required_if:type,delivery', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'reservation_id' => ['nullable', 'integer', Rule::exists('reservations', 'id')->where('status', 'booked')],
            ...$this->itemRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'restaurant_table_id.required_if' => 'Please choose a table for dine-in.',
            'reservation_id.exists' => 'This reservation is no longer booked.',
            'customer_name.required_if' => 'Customer name is required for delivery.',
            'customer_phone.required_if' => 'Customer phone is required for delivery.',
            'delivery_address.required_if' => 'Delivery address is required.',
            'customer_phone.regex' => 'Enter a valid 10 digit Indian mobile number.',
            ...$this->itemMessages(),
        ];
    }
}
