<?php

namespace App\Http\Requests\Staff;

use App\Enums\AttendanceStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Manager marks / corrects one staff member's attendance for one day.
 */
class MarkAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $staff = User::find($this->input('user_id'));

        return $staff ? $this->user()->can('markAttendance', $staff) : $this->user()->can('manage staff');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $present = $this->input('status') === AttendanceStatus::Present->value;

        return [
            'user_id' => ['required', Rule::exists('users', 'id')],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status' => ['required', Rule::in(array_map(fn ($s) => $s->value, AttendanceStatus::manual()))],
            'clock_in' => [$present ? 'required' : 'nullable', 'date_format:H:i'],
            'clock_out' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['clock_in.required' => 'In time is required for Present.'];
    }
}
