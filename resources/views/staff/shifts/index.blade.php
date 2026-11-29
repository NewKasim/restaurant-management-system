<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Shifts') }}</h2>
            <a href="{{ route('staff.shifts.create') }}" class="inline-flex items-center px-3 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">+ {{ __('Add shift') }}</a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('staff._tabs')
            <x-flash />

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($shifts as $shift)
                    <div @class(['bg-white shadow-sm rounded-lg p-4 space-y-2', 'opacity-60' => ! $shift->is_active])>
                        <div class="flex items-center justify-between">
                            <h3 class="font-semibold text-gray-900">{{ $shift->name }}</h3>
                            <span class="text-xs text-gray-500">{{ $shift->users_count }} {{ __('staff') }}</span>
                        </div>
                        <div class="text-lg">{{ $shift->timing() }}</div>
                        <div class="text-xs text-gray-600">
                            {{ __('Duration') }} {{ App\Models\Attendance::hours($shift->durationMinutes()) }}
                            · {{ __('Grace') }} {{ $shift->grace_minutes }} {{ __('min') }}
                            · {{ __('Half day below') }} {{ App\Models\Attendance::hours($shift->half_day_minutes) }}
                        </div>
                        @unless ($shift->is_active) <div class="text-xs text-red-600">{{ __('Inactive') }}</div> @endunless
                        <div class="flex justify-end gap-3 text-sm">
                            <a href="{{ route('staff.shifts.edit', $shift) }}" class="text-indigo-700">{{ __('Edit') }}</a>
                            @can('delete', $shift)
                                <form method="POST" action="{{ route('staff.shifts.destroy', $shift) }}" onsubmit="return confirm('Delete {{ addslashes($shift->name) }} shift?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600">{{ __('Delete') }}</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @empty
                    <p class="col-span-full p-6 text-center text-gray-500 bg-white rounded-lg">{{ __('No shifts yet.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
