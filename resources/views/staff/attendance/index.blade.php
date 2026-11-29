<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Attendance') }} · {{ $date->format('D, d M Y') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('staff._tabs')
            <x-flash />
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <form method="GET" class="flex items-center gap-2">
                    <a href="{{ route('staff.attendance.index', ['date' => $date->subDay()->toDateString()]) }}" class="px-3 py-2 rounded-md border bg-white text-sm" aria-label="{{ __('Previous day') }}">&larr;</a>
                    <input type="date" name="date" value="{{ $date->toDateString() }}" max="{{ today()->toDateString() }}" onchange="this.form.submit()" class="border-gray-300 rounded-md shadow-sm text-sm">
                    @unless ($date->isToday())
                        <a href="{{ route('staff.attendance.index', ['date' => $date->addDay()->toDateString()]) }}" class="px-3 py-2 rounded-md border bg-white text-sm" aria-label="{{ __('Next day') }}">&rarr;</a>
                    @endunless
                </form>
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach (App\Enums\AttendanceStatus::cases() as $s)
                        <span class="px-2 py-1 rounded-full {{ $s->badgeClasses() }}">{{ $s->label() }}: {{ $counts[$s->value] }}</span>
                    @endforeach
                    <span class="px-2 py-1 rounded-full bg-gray-100 text-gray-600">{{ __('Not marked') }}: {{ $notMarked }}</span>
                </div>
            </div>

            <div class="space-y-2">
                @foreach ($staff as $member)
                    @php($record = $records->get($member->id))
                    <div class="bg-white shadow-sm rounded-lg p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-medium text-gray-900">{{ $member->name }}</span>
                                <x-role-badge :user="$member" />
                                <div class="text-xs text-gray-500">{{ $member->shift ? $member->shift->name.' · '.$member->shift->timing() : __('No fixed shift') }}</div>
                            </div>
                            <div class="text-right text-sm">
                                <x-attendance-badge :record="$record" />
                                @if ($record?->clock_in)
                                    <div class="text-xs text-gray-600">
                                        {{ $record->clock_in->format('h:i A') }} – {{ $record->clock_out?->format('h:i A') ?? __('working') }}
                                        @if ($record->late_minutes) · <span class="text-amber-700">{{ __('late') }} {{ $record->late_minutes }}m</span> @endif
                                        @if ($record->worked_minutes) · {{ App\Models\Attendance::hours($record->worked_minutes) }} @endif
                                        @if ($record->overtime_minutes) · <span class="text-green-700">OT {{ App\Models\Attendance::hours($record->overtime_minutes) }}</span> @endif
                                    </div>
                                @endif
                                @if ($record?->notes) <div class="text-xs text-gray-500">{{ $record->notes }}</div> @endif
                            </div>
                        </div>

                        @can('markAttendance', $member)
                            <form method="POST" action="{{ route('staff.attendance.store') }}" class="mt-2 grid grid-cols-2 sm:grid-cols-6 gap-2 items-end"
                                  x-data="{ status: '{{ $record && ! $record->status->isPresent() ? $record->status->value : 'present' }}' }">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $member->id }}">
                                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                                <select name="status" x-model="status" class="border-gray-300 rounded-md shadow-sm text-sm" aria-label="{{ __('Status') }}">
                                    @foreach ($statuses as $s)
                                        <option value="{{ $s->value }}">{{ $s->label() }}</option>
                                    @endforeach
                                </select>
                                <input type="time" name="clock_in" value="{{ $record?->clock_in?->format('H:i') ?? ($member->shift ? substr($member->shift->start_time, 0, 5) : '') }}" x-bind:disabled="status !== 'present'" class="border-gray-300 rounded-md shadow-sm text-sm disabled:opacity-40" aria-label="{{ __('In time') }}">
                                <input type="time" name="clock_out" value="{{ $record?->clock_out?->format('H:i') }}" x-bind:disabled="status !== 'present'" class="border-gray-300 rounded-md shadow-sm text-sm disabled:opacity-40" aria-label="{{ __('Out time') }}">
                                <input type="text" name="notes" value="{{ $record?->notes }}" placeholder="{{ __('Notes') }}" class="col-span-2 border-gray-300 rounded-md shadow-sm text-sm">
                                <button class="px-3 py-2 rounded-md bg-gray-800 text-white text-xs font-semibold uppercase">{{ $record ? __('Update') : __('Mark') }}</button>
                            </form>
                        @endcan
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
