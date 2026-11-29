<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Users & Roles') }}</h2>
    </x-slot>

    <div class="py-6 sm:py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                {{-- Desktop table --}}
                <table class="hidden md:table min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">{{ __('Name') }}</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">{{ __('Email') }}</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">{{ __('Phone') }}</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">{{ __('Role') }}</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($users as $user)
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $user->name }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $user->email }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $user->phone ?? '-' }}</td>
                                <td class="px-4 py-3"><x-role-badge :user="$user" /></td>
                                <td class="px-4 py-3">
                                    <span @class(['text-xs font-semibold', 'text-green-700' => $user->is_active, 'text-red-600' => ! $user->is_active])>
                                        {{ $user->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- Mobile cards --}}
                <div class="md:hidden divide-y divide-gray-100">
                    @foreach ($users as $user)
                        <div class="p-4 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-medium text-gray-900">{{ $user->name }}</span>
                                <x-role-badge :user="$user" />
                            </div>
                            <div class="text-sm text-gray-600">{{ $user->email }}</div>
                            <div class="text-sm text-gray-600">{{ $user->phone ?? '-' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-4">{{ $users->links() }}</div>
        </div>
    </div>
</x-app-layout>
