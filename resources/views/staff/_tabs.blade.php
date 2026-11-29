<div class="flex flex-wrap gap-2 text-sm">
    @foreach ([
        ['staff.index', 'staff.index', 'Staff', 'staff.create|staff.edit'],
        ['staff.attendance.index', 'staff.attendance.index', 'Attendance', ''],
        ['staff.attendance.report', 'staff.attendance.report', 'Monthly report', ''],
        ['staff.shifts.index', 'staff.shifts.*', 'Shifts', ''],
    ] as [$route, $pattern, $label, $extra])
        @php($active = request()->routeIs($pattern) || ($extra && request()->routeIs(...explode('|', $extra))))
        <a href="{{ route($route) }}" @class(['px-3 py-1.5 rounded-md', 'bg-indigo-600 text-white' => $active, 'bg-white text-gray-700 border' => ! $active])>{{ __($label) }}</a>
    @endforeach
</div>
