{{-- Clock in / out card for the logged-in staff member. --}}
@php
    $service = app(App\Services\AttendanceService::class);
    $me = auth()->user();
    $open = $service->openAttendance($me);
    $today = $me->attendances()->whereDate('date', today())->first();
@endphp
<div {{ $attributes->merge(['class' => 'bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap items-center justify-between gap-3']) }}>
    <div>
        <div class="text-sm text-gray-500">{{ __('My attendance') }} · {{ now()->format('d M, h:i A') }}</div>
        <div class="text-gray-900">
            @if ($open)
                {{ __('Clocked in at') }} <b>{{ $open->clock_in->format('h:i A') }}</b>
                @if ($open->late_minutes) <span class="text-amber-700 text-sm">({{ __('late') }} {{ $open->late_minutes }} min)</span> @endif
            @elseif ($today)
                <x-attendance-badge :record="$today" />
                @if ($today->clock_out) <span class="text-sm">{{ $today->clock_in->format('h:i A') }} – {{ $today->clock_out->format('h:i A') }} · {{ App\Models\Attendance::hours($today->worked_minutes) }}</span> @endif
            @else
                {{ __('Not clocked in yet') }}
                @if ($me->shift) <span class="text-sm text-gray-500">· {{ $me->shift->name }} {{ $me->shift->timing() }}</span> @endif
            @endif
        </div>
        <x-input-error :messages="$errors->get('attendance')" class="mt-1" />
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('my-attendance.index') }}" class="text-sm text-indigo-700">{{ __('History') }}</a>
        @if ($open)
            <form method="POST" action="{{ route('my-attendance.clock-out') }}">
                @csrf
                <button class="px-4 py-2 rounded-md bg-red-600 text-white text-sm font-semibold">{{ __('Clock out') }}</button>
            </form>
        @elseif (! $today)
            <form method="POST" action="{{ route('my-attendance.clock-in') }}">
                @csrf
                <button class="px-4 py-2 rounded-md bg-green-600 text-white text-sm font-semibold">{{ __('Clock in') }}</button>
            </form>
        @endif
    </div>
</div>
