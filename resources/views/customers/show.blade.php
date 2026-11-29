<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $customer->name }}</h2>
            @can('update', $customer)
                <a href="{{ route('customers.edit', $customer) }}" class="text-sm text-indigo-700">{{ __('Edit') }}</a>
            @endcan
        </div>
    </x-slot>

    @php $cur = setting('currency_symbol'); @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <a href="{{ route('customers.index') }}" class="text-sm text-gray-600">&larr; {{ __('All customers') }}</a>
            <x-flash />

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                {{-- Profile --}}
                <div class="bg-white shadow-sm rounded-lg p-4 space-y-2 text-sm">
                    <div class="text-lg"><a href="tel:{{ $customer->phone }}" class="text-indigo-700">📞 {{ $customer->phone }}</a></div>
                    @if ($customer->email)<div>✉ {{ $customer->email }}</div>@endif
                    @if ($customer->birthday)<div>🎂 {{ __('Birthday') }}: {{ $customer->birthday->format('d M') }}</div>@endif
                    @if ($customer->anniversary)<div>💍 {{ __('Anniversary') }}: {{ $customer->anniversary->format('d M') }}</div>@endif
                    @if ($occasion = $customer->upcomingOccasion())<div class="font-semibold text-pink-700">🎉 {{ $occasion }}</div>@endif
                    @if ($customer->address)<div class="text-gray-600">📍 {{ $customer->address }}</div>@endif
                    @if ($customer->notes)<div class="rounded bg-yellow-50 p-2 text-yellow-900">{{ $customer->notes }}</div>@endif
                    <div class="text-xs text-gray-500">{{ __('Customer since') }} {{ $customer->created_at->format('d M Y') }}</div>
                </div>

                {{-- Stats --}}
                <div class="grid grid-cols-2 gap-3 lg:col-span-2">
                    <div class="bg-indigo-600 text-white shadow-sm rounded-lg p-4">
                        <div class="text-xs opacity-80">{{ __('Loyalty points') }}</div>
                        <div class="text-3xl font-bold">{{ number_format($customer->loyalty_points) }}</div>
                        <div class="text-xs opacity-80">= {{ $cur }}{{ number_format($customer->loyalty_points * $pointValue, 2) }}</div>
                    </div>
                    <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">{{ __('Visits') }}</div><div class="text-3xl font-semibold">{{ $customer->visits }}</div></div>
                    <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">{{ __('Total spent') }}</div><div class="text-2xl font-semibold">{{ $cur }}{{ number_format((float) $customer->total_spent, 2) }}</div></div>
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <div class="text-xs text-gray-500">{{ __('Average bill') }}</div>
                        <div class="text-2xl font-semibold">{{ $cur }}{{ number_format($customer->visits ? (float) $customer->total_spent / $customer->visits : 0, 2) }}</div>
                    </div>
                </div>
            </div>

            @if ($favourites->isNotEmpty())
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <h3 class="font-semibold text-gray-800 mb-2">{{ __('Favourite items') }}</h3>
                    <div class="flex flex-wrap gap-2 text-sm">
                        @foreach ($favourites as $fav)
                            <span class="px-2 py-1 rounded bg-gray-100">{{ $fav->item_name }} × {{ (int) $fav->qty }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($reservations->isNotEmpty())
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <h3 class="font-semibold text-gray-800 mb-2">{{ __('Reservations') }}</h3>
                    <div class="flex flex-wrap gap-2 text-sm">
                        @foreach ($reservations as $r)
                            <a href="{{ route('reservations.edit', $r) }}" class="px-2 py-1 rounded border">
                                {{ $r->reserved_at->format('d M, h:i A') }} · 👥 {{ $r->guests }}
                                <span class="px-1.5 rounded text-xs {{ $r->status->badgeClasses() }}">{{ $r->status->label() }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                {{-- Order history --}}
                <div>
                    <h3 class="font-semibold text-gray-800 mb-2">{{ __('Order history') }}</h3>
                    <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-left text-gray-600">
                                <tr><th class="px-3 py-2">{{ __('Order') }}</th><th class="px-3 py-2">{{ __('Date') }}</th><th class="px-3 py-2">{{ __('Status') }}</th><th class="px-3 py-2 text-right">{{ __('Bill') }}</th></tr>
                            </thead>
                            <tbody class="divide-y">
                                @forelse ($orders as $order)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <a href="{{ route('orders.show', $order) }}" class="text-indigo-700">{{ $order->order_number }}</a>
                                            <div class="text-xs text-gray-500">{{ $order->type->icon() }} {{ $order->type->label() }}{{ $order->restaurantTable ? ' · '.$order->restaurantTable->number : '' }} · {{ $order->active_items_count }} {{ __('items') }}</div>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap text-gray-600">{{ $order->created_at->format('d M Y') }}</td>
                                        <td class="px-3 py-2"><span class="px-2 py-0.5 rounded text-xs {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span></td>
                                        <td class="px-3 py-2 text-right whitespace-nowrap">
                                            @foreach ($order->activeInvoices as $inv)
                                                <a href="{{ route('invoices.show', $inv) }}" class="block text-indigo-700">{{ $cur }}{{ number_format($inv->grand_total, 2) }}</a>
                                            @endforeach
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-3 py-6 text-center text-gray-500">{{ __('No orders yet.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-2">{{ $orders->links() }}</div>
                </div>

                {{-- Loyalty --}}
                <div class="space-y-3">
                    <h3 class="font-semibold text-gray-800">{{ __('Loyalty points history') }}</h3>
                    @can('adjustPoints', $customer)
                        <form method="POST" action="{{ route('customers.points', $customer) }}" class="bg-white shadow-sm rounded-lg p-3 grid grid-cols-3 gap-2 items-start">
                            @csrf
                            <div>
                                <x-text-input name="points" type="number" step="1" class="block w-full text-sm" :value="old('points')" placeholder="+50 / -20" aria-label="{{ __('Points') }}" />
                                <x-input-error :messages="$errors->get('points')" class="mt-1" />
                            </div>
                            <div>
                                <x-text-input name="reason" class="block w-full text-sm" :value="old('reason')" placeholder="{{ __('Reason') }}" />
                                <x-input-error :messages="$errors->get('reason')" class="mt-1" />
                            </div>
                            <button class="px-3 py-2 rounded-md bg-gray-800 text-white text-xs font-semibold uppercase">{{ __('Adjust') }}</button>
                        </form>
                    @endcan
                    <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-left text-gray-600">
                                <tr><th class="px-3 py-2">{{ __('Date') }}</th><th class="px-3 py-2">{{ __('Type') }}</th><th class="px-3 py-2 text-right">{{ __('Points') }}</th><th class="px-3 py-2 text-right">{{ __('Balance') }}</th><th class="px-3 py-2 hidden sm:table-cell">{{ __('Details') }}</th></tr>
                            </thead>
                            <tbody class="divide-y">
                                @forelse ($ledger as $tx)
                                    <tr>
                                        <td class="px-3 py-2 whitespace-nowrap text-gray-600">{{ $tx->created_at->format('d M, h:i A') }}</td>
                                        <td class="px-3 py-2"><span class="px-2 py-0.5 rounded text-xs {{ $tx->type->badgeClasses() }}">{{ $tx->type->label() }}</span></td>
                                        <td @class(['px-3 py-2 text-right font-semibold', 'text-green-700' => $tx->points > 0, 'text-red-700' => $tx->points < 0])>{{ $tx->points > 0 ? '+' : '' }}{{ $tx->points }}</td>
                                        <td class="px-3 py-2 text-right">{{ $tx->balance_after }}</td>
                                        <td class="px-3 py-2 text-gray-600 hidden sm:table-cell">{{ $tx->notes }}@if ($tx->user) <span class="text-xs">· {{ $tx->user->name }}</span>@endif</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-3 py-6 text-center text-gray-500">{{ __('No points yet.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
