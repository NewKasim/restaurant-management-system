<?php

namespace App\Http\Requests\Staff;

use App\Enums\Role;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Create / update a staff login (user + role + shift).
 */
class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $staff = $this->route('staff');

        return $staff
            ? $this->user()->can('updateStaff', $staff)
            : $this->user()->can('createStaff', User::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->name),
            'email' => strtolower(trim((string) $this->email)),
            'phone' => $this->phone ? preg_replace('/\D/', '', $this->phone) : null,
            'designation' => $this->designation ? trim($this->designation) : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $staff = $this->route('staff');
        $roles = array_map(fn (Role $r) => $r->value, app(UserPolicy::class)->assignableRoles($this->user()));

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($staff)],
            'phone' => ['nullable', 'digits:10', Rule::unique('users', 'phone')->ignore($staff)],
            'role' => ['required', Rule::in($roles)],
            'designation' => ['nullable', 'string', 'max:50'],
            'joining_date' => ['nullable', 'date', 'before_or_equal:today'],
            'shift_id' => ['nullable', Rule::exists('shifts', 'id')->where('is_active', true)],
            'password' => [$staff ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'is_active' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $staff = $this->route('staff');
                if ($staff && $staff->is($this->user())) {
                    if (! $this->boolean('is_active')) {
                        $validator->errors()->add('is_active', 'You cannot deactivate your own account.');
                    }
                    if ($this->input('role') !== $staff->primaryRole()?->value) {
                        $validator->errors()->add('role', 'You cannot change your own role.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'role.in' => 'You cannot give this role.',
            'phone.digits' => 'Enter a 10 digit mobile number.',
        ];
    }
}
