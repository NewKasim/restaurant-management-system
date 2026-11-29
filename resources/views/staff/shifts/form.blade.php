<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $shift->exists ? __('Edit Shift') : __('New Shift') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <form method="POST" action="{{ $shift->exists ? route('staff.shifts.update', $shift) : route('staff.shifts.store') }}" class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6 space-y-4">
                @csrf
                @if ($shift->exists) @method('PUT') @endif

                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <x-input-label for="name" :value="__('Shift name *')" />
                        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $shift->name)" placeholder="Morning" required autofocus />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="start_time" :value="__('Start time *')" />
                        <x-text-input id="start_time" name="start_time" type="time" class="mt-1 block w-full" :value="old('start_time', $shift->start_time ? substr($shift->start_time, 0, 5) : '')" required />
                        <x-input-error :messages="$errors->get('start_time')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="end_time" :value="__('End time *')" />
                        <x-text-input id="end_time" name="end_time" type="time" class="mt-1 block w-full" :value="old('end_time', $shift->end_time ? substr($shift->end_time, 0, 5) : '')" required />
                        <p class="text-xs text-gray-500 mt-1">{{ __('Earlier than start = ends next day (night shift).') }}</p>
                        <x-input-error :messages="$errors->get('end_time')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="grace_minutes" :value="__('Grace minutes *')" />
                        <x-text-input id="grace_minutes" name="grace_minutes" type="number" min="0" max="120" class="mt-1 block w-full" :value="old('grace_minutes', $shift->grace_minutes)" required />
                        <p class="text-xs text-gray-500 mt-1">{{ __('Late only after start + grace.') }}</p>
                        <x-input-error :messages="$errors->get('grace_minutes')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="half_day_minutes" :value="__('Half day below (minutes) *')" />
                        <x-text-input id="half_day_minutes" name="half_day_minutes" type="number" min="30" max="720" class="mt-1 block w-full" :value="old('half_day_minutes', $shift->half_day_minutes)" required />
                        <x-input-error :messages="$errors->get('half_day_minutes')" class="mt-1" />
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked(old('is_active', $shift->is_active))>
                    {{ __('Active') }}
                </label>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('staff.shifts.index') }}" class="px-4 py-2 text-sm rounded-md border text-gray-700">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
