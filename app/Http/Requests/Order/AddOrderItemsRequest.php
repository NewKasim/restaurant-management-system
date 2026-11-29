<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class AddOrderItemsRequest extends FormRequest
{
    use OrderItemRules;

    public function authorize(): bool
    {
        return $this->user()->can('addItems', $this->route('order'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->itemRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->itemMessages();
    }
}
