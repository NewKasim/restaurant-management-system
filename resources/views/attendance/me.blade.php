<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('My Attendance') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />
            <x-clock-card />

            <form method="GET" class="flex items-center gap-2">
                <input type="month" name="month" value="{{ $month->format('Y-m') }}" max="{{ today()->format('Y-m') }}" class="border-gray-300 rounded-md shadow-sm text-sm">
                <x-primary-button>{{ __('Show') }}</x-primary-button>
            </form>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">{{ __('Days worked') }}</div><div class="text-2xl font-semibold">{{ $totals['days'] }}</div></div>
                <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">{{ __('Late days') }}</div><div class="text-2xl font-semibold text-amber-600">{{ $totals['late'] }}</div></div>
                <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">{{ __('Hours worked') }}</div><div class="text-2xl font-semibold">{{ App\Models\Attendance::hours($totals['worked']) }}</div></div>
                <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">{{ __('Overtime') }}</div><div class="text-2xl font-semibold text-green-700">{{ App\Models\Attendance::hours($totals['overtime']) }}</div></div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-2">{{ __('Date') }}</th>
                            <th class="px-4 py-2">{{ __('Status') }}</th>
                            <th class="px-4 py-2">{{ __('In – Out') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Worked') }}</th>
                            <th class="px-4 py-2 hidden sm:table-cell">{{ __('Notes') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($records as $r)
                            <tr>
                                <td class="px-4 py-2 whitespace-nowrap">{{ $r->date->format('D, d M') }}</td>
                                <td class="px-4 py-2"><x-attendance-badge :record="$r" /> @if ($r->late_minutes) <span class="text-xs text-amber-700">{{ $r->late_minutes }}m</span> @endif</td>
                                <td class="px-4 py-2 whitespace-nowrap">{{ $r->clock_in?->format('h:i A') ?? '—' }} – {{ $r->clock_out?->format('h:i A') ?? ($r->clock_in ? __('working') : '—') }}</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap">{{ App\Models\Attendance::hours($r->worked_minutes) }}</td>
                                <td class="px-4 py-2 text-gray-600 hidden sm:table-cell">{{ $r->notes }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">{{ __('No attendance this month.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
