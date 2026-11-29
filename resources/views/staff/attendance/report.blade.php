<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Attendance Report') }} · {{ $month->format('F Y') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('staff._tabs')

            <form method="GET" class="flex items-center gap-2">
                <input type="month" name="month" value="{{ $month->format('Y-m') }}" max="{{ today()->format('Y-m') }}" class="border-gray-300 rounded-md shadow-sm text-sm">
                <x-primary-button>{{ __('Show') }}</x-primary-button>
                <span class="text-sm text-gray-500">{{ $days }} {{ __('days counted') }}</span>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-2 text-left">{{ __('Staff') }}</th>
                            <th class="px-3 py-2">{{ __('Present') }}</th>
                            <th class="px-3 py-2">{{ __('Late') }}</th>
                            <th class="px-3 py-2">{{ __('Half day') }}</th>
                            <th class="px-3 py-2">{{ __('Absent') }}</th>
                            <th class="px-3 py-2">{{ __('Leave') }}</th>
                            <th class="px-3 py-2">{{ __('Not marked') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('Worked') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('Overtime') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('Late total') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-center">
                        @foreach ($rows as $row)
                            <tr>
                                <td class="px-4 py-2 text-left">
                                    <div class="font-medium text-gray-900">{{ $row['user']->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $row['user']->roleLabel() }}</div>
                                </td>
                                <td class="px-3 py-2 text-green-700 font-semibold">{{ $row['present'] }}</td>
                                <td class="px-3 py-2 text-amber-700">{{ $row['late'] }}</td>
                                <td class="px-3 py-2 text-orange-700">{{ $row['half_day'] }}</td>
                                <td class="px-3 py-2 text-red-700">{{ $row['absent'] }}</td>
                                <td class="px-3 py-2 text-blue-700">{{ $row['leave'] }}</td>
                                <td class="px-3 py-2 text-gray-500">{{ $row['not_marked'] }}</td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ App\Models\Attendance::hours($row['worked_minutes']) }}</td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ App\Models\Attendance::hours($row['overtime_minutes']) }}</td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ $row['late_minutes'] ? $row['late_minutes'].' min' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-gray-500">{{ __('Present = on time. Late and Half day also count as days worked.') }}</p>
        </div>
    </div>
</x-app-layout>
