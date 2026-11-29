<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Customers') }}</h2>
            @can('create', App\Models\Customer::class)
                <a href="{{ route('customers.create') }}" class="inline-flex items-center px-3 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">+ {{ __('Add customer') }}</a>
            @endcan
        </div>
    </x-slot>

    @php $cur = setting('currency_symbol'); @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />

            <div class="grid grid-cols-3 gap-3">
                <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">{{ __('Customers') }}</div><div class="text-2xl font-semibold">{{ $summary['total'] }}</div></div>
                <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">{{ __('New this month') }}</div><div class="text-2xl font-semibold">{{ $summary['new_this_month'] }}</div></div>
                <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">{{ __('Points outstanding') }}</div><div class="text-2xl font-semibold text-indigo-700">{{ number_format($summary['points']) }}</div></div>
            </div>

            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 grid grid-cols-2 md:grid-cols-4 gap-3">
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Name / phone / email...') }}" class="col-span-2 border-gray-300 rounded-md shadow-sm text-sm">
                <select name="sort" class="border-gray-300 rounded-md shadow-sm text-sm" aria-label="{{ __('Sort') }}">
                    @foreach (['recent' => 'Recent visit', 'points' => 'Most points', 'spent' => 'Top spenders', 'visits' => 'Most visits', 'name' => 'Name'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <x-primary-button class="flex-1 justify-center">{{ __('Filter') }}</x-primary-button>
                    <a href="{{ route('customers.index') }}" class="px-3 py-2 text-sm rounded-md border text-gray-700">{{ __('Reset') }}</a>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-2">{{ __('Customer') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Points') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Visits') }}</th>
                            <th class="px-4 py-2 text-right hidden sm:table-cell">{{ __('Total spent') }}</th>
                            <th class="px-4 py-2 hidden md:table-cell">{{ __('Last visit') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($customers as $c)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-2">
                                    <a href="{{ route('customers.show', $c) }}" class="font-medium text-indigo-700">{{ $c->name }}</a>
                                    <div class="text-xs text-gray-500">{{ $c->phone }}
                                        @if ($occasion = $c->upcomingOccasion()) · <span class="text-pink-700 font-semibold">🎉 {{ $occasion }}</span> @endif
                                    </div>
                                </td>
                                <td class="px-4 py-2 text-right font-semibold text-indigo-700">{{ number_format($c->loyalty_points) }}</td>
                                <td class="px-4 py-2 text-right">{{ $c->visits }}</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap hidden sm:table-cell">{{ $cur }}{{ number_format((float) $c->total_spent, 2) }}</td>
                                <td class="px-4 py-2 text-gray-600 hidden md:table-cell">{{ $c->last_visit_at ? \Illuminate\Support\Carbon::parse($c->last_visit_at)->format('d M Y') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">{{ __('No customers found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $customers->links() }}</div>
        </div>
    </div>
</x-app-layout>
