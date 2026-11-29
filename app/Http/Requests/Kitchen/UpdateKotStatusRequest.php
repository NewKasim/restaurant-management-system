<?php

namespace App\Http\Requests\Kitchen;

use App\Enums\KotStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateKotStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $to = KotStatus::tryFrom((string) $this->input('status'));

        // Unknown / backward status: let validation report it instead of a 403.
        if ($to === null || $to === KotStatus::Pending) {
            return true;
        }

        return Gate::allows('update-kot', $to);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(KotStatus::class)->except([KotStatus::Pending])],
        ];
    }

    public function target(): KotStatus
    {
        return KotStatus::from($this->validated('status'));
    }
}
