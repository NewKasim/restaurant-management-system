<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $staff->exists ? __('Edit').' '.$staff->name : __('Add Staff') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />

            <form method="POST" action="{{ $staff->exists ? route('staff.update', $staff) : route('staff.store') }}" class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6 space-y-4">
                @csrf
                @if ($staff->exists) @method('PUT') @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="name" :value="__('Full name *')" />
                        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $staff->name)" required autofocus />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="phone" :value="__('Mobile')" />
                        <x-text-input id="phone" name="phone" inputmode="numeric" maxlength="10" class="mt-1 block w-full" :value="old('phone', $staff->phone)" placeholder="98xxxxxx10" />
                        <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="email" :value="__('Login email *')" />
                        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $staff->email)" required />
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="role" :value="__('Role *')" />
                        <select id="role" name="role" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                            <option value="">{{ __('Select') }}</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected(old('role', $staff->primaryRole()?->value) === $role->value)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('role')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="designation" :value="__('Designation')" />
                        <x-text-input id="designation" name="designation" class="mt-1 block w-full" :value="old('designation', $staff->designation)" placeholder="Head Chef, Captain..." />
                        <x-input-error :messages="$errors->get('designation')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="shift_id" :value="__('Shift')" />
                        <select id="shift_id" name="shift_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">{{ __('No fixed shift') }}</option>
                            @foreach ($shifts as $shift)
                                <option value="{{ $shift->id }}" @selected((string) old('shift_id', $staff->shift_id) === (string) $shift->id)>{{ $shift->name }} ({{ $shift->timing() }})</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('shift_id')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="joining_date" :value="__('Joining date')" />
                        <x-text-input id="joining_date" name="joining_date" type="date" class="mt-1 block w-full" :value="old('joining_date', $staff->joining_date?->toDateString())" />
                        <x-input-error :messages="$errors->get('joining_date')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="password" :value="$staff->exists ? __('New password (optional)') : __('Password *')" />
                        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" :required="! $staff->exists" />
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="password_confirmation" :value="__('Confirm password')" />
                        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked(old('is_active', $staff->is_active))>
                    {{ __('Active (can log in)') }}
                </label>
                <x-input-error :messages="$errors->get('is_active')" />

                <div class="flex justify-end gap-2">
                    <a href="{{ route('staff.index') }}" class="px-4 py-2 text-sm rounded-md border text-gray-700">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
