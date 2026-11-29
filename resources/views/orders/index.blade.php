<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Orders') }}</h2>
            @can('create', App\Models\Order::class)
                <a href="{{ route('orders.create') }}" class="inline-flex items-center px-3 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">+ {{ __('New order') }}</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            {{-- Food ready in kitchen, waiting to be served --}}
            @if ($readyTickets->isNotEmpty())
                <section class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <h3 class="font-semibold text-green-800 mb-2">🔔 {{ __('Ready to serve') }} ({{ $readyTickets->count() }})</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                        @foreach ($readyTickets as $kot)
                            <div class="bg-white rounded-md p-3 flex items-center justify-between gap-2">
                                <a href="{{ route('orders.show', $kot->order) }}" class="text-sm">
                                    <span class="font-semibold">{{ $kot->order->headline() }}</span> · KOT #{{ $kot->batch }}
                                    <div class="text-xs text-gray-500">{{ $kot->items->map(fn ($i) => $i->quantity.'× '.$i->item_name)->join(', ') }}</div>
                                </a>
                                @can('update-kot', App\Enums\KotStatus::Served)
                                    <form method="POST" action="{{ route('kitchen.batches.update', [$kot->order, $kot->batch]) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="served">
                                        <button class="px-3 py-1.5 rounded-md text-xs font-semibold text-white bg-green-600 whitespace-nowrap">✓ {{ __('Served') }}</button>
                                    </form>
                                @endcan
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 grid grid-cols-2 md:grid-cols-5 gap-3">
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Order no, name, phone') }}" class="col-span-2 md:col-span-1 border-gray-300 rounded-md shadow-sm text-sm">
                <select name="status" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="running" @selected(($filters['status'] ?? '') === 'running')>{{ __('Running (open + billed)') }}</option>
                    <option value="" @selected(($filters['status'] ?? '') === '')>{{ __('All statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <select name="type" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">{{ __('All types') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="border-gray-300 rounded-md shadow-sm text-sm">
                <div class="flex gap-2">
                    <x-primary-button class="flex-1 justify-center">{{ __('Filter') }}</x-primary-button>
                    <a href="{{ route('orders.index') }}" class="px-3 py-2 text-sm rounded-md border text-gray-700">{{ __('Reset') }}</a>
                </div>
            </form>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @forelse ($orders as $order)
                    <a href="{{ route('orders.show', $order) }}" class="block bg-white shadow-sm rounded-lg p-4 hover:ring-2 hover:ring-indigo-300">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-gray-900">{{ $order->type->icon() }} {{ $order->headline() }}</span>
                            <span class="text-xs px-2 py-0.5 rounded {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span>
                        </div>
                        <div class="mt-1 text-xs text-gray-500">{{ $order->order_number }} · {{ $order->created_at->format('d M, h:i A') }} · {{ $order->created_at->diffForHumans(short: true) }}</div>
                        <div class="mt-2 flex items-center justify-between text-sm">
                            <span class="text-xs px-2 py-0.5 rounded {{ $order->type->badgeClasses() }}">{{ $order->type->label() }}</span>
                            <span class="text-gray-600">{{ $order->active_items_count }} {{ __('items') }} · <span class="font-semibold text-gray-900">{{ setting('currency_symbol') }}{{ number_format($order->subtotal, 2) }}</span></span>
                        </div>
                        <div class="mt-1 text-xs text-gray-400">{{ __('by') }} {{ $order->creator->name }}</div>
                    </a>
                @empty
                    <p class="col-span-full p-6 text-center text-gray-500 bg-white rounded-lg">{{ __('No orders found.') }}</p>
                @endforelse
            </div>

            <div>{{ $orders->links() }}</div>
        </div>
    </div>
</x-app-layout>
