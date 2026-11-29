<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Staff') }}</h2>
            @can('createStaff', App\Models\User::class)
                <a href="{{ route('staff.create') }}" class="inline-flex items-center px-3 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">+ {{ __('Add staff') }}</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('staff._tabs')
            <x-flash />

            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 grid grid-cols-2 md:grid-cols-4 gap-3">
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Name / phone / email...') }}" class="col-span-2 md:col-span-1 border-gray-300 rounded-md shadow-sm text-sm">
                <select name="role" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">{{ __('All roles') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
                <select name="status" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">{{ __('Active') }}</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('Inactive') }}</option>
                </select>
                <div class="flex gap-2 col-span-2 md:col-span-1">
                    <x-primary-button class="flex-1 justify-center">{{ __('Filter') }}</x-primary-button>
                    <a href="{{ route('staff.index') }}" class="px-3 py-2 text-sm rounded-md border text-gray-700">{{ __('Reset') }}</a>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-2">{{ __('Name') }}</th>
                            <th class="px-4 py-2">{{ __('Role') }}</th>
                            <th class="px-4 py-2 hidden md:table-cell">{{ __('Phone') }}</th>
                            <th class="px-4 py-2 hidden md:table-cell">{{ __('Shift') }}</th>
                            <th class="px-4 py-2">{{ __('Today') }}</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($staff as $member)
                            <tr>
                                <td class="px-4 py-2">
                                    <div class="font-medium text-gray-900">{{ $member->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $member->designation ?: $member->email }}</div>
                                </td>
                                <td class="px-4 py-2"><x-role-badge :user="$member" /></td>
                                <td class="px-4 py-2 text-gray-600 hidden md:table-cell">{{ $member->phone ?: '—' }}</td>
                                <td class="px-4 py-2 text-gray-600 hidden md:table-cell">
                                    @if ($member->shift)
                                        {{ $member->shift->name }} <span class="text-xs text-gray-500">({{ $member->shift->timing() }})</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-2 whitespace-nowrap">
                                    <x-attendance-badge :record="$member->todayAttendance" />
                                    @if ($member->todayAttendance?->clock_in)
                                        <span class="text-xs text-gray-500">{{ $member->todayAttendance->clock_in->format('h:i A') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-right">
                                    @can('updateStaff', $member)
                                        <a href="{{ route('staff.edit', $member) }}" class="text-indigo-700">{{ __('Edit') }}</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">{{ __('No staff found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $staff->links() }}</div>
        </div>
    </div>
</x-app-layout>
