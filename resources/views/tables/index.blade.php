<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Tables') }}</h2>
            @can('create', App\Models\RestaurantTable::class)
                <a href="{{ route('tables.create') }}" class="inline-flex items-center px-3 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">+ {{ __('Add table') }}</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('tables._tabs')
            <x-flash />

            {{-- Status summary (click to filter) --}}
            <div class="grid grid-cols-3 gap-3">
                @foreach ($statuses as $status)
                    <a href="{{ route('tables.index', array_filter(['status' => ($filters['status'] ?? '') === $status->value ? null : $status->value, 'area' => $filters['area'] ?? null])) }}"
                       @class(['rounded-lg border-2 p-3 sm:p-4 text-center', $status->classes(), 'ring-2 ring-offset-1 ring-gray-800' => ($filters['status'] ?? '') === $status->value])>
                        <div class="text-2xl font-bold">{{ $counts[$status->value] ?? 0 }}</div>
                        <div class="text-xs sm:text-sm font-medium">{{ $status->label() }}</div>
                    </a>
                @endforeach
            </div>

            {{-- Area filter --}}
            @if ($areas->isNotEmpty())
                <div class="flex flex-wrap gap-2 text-sm">
                    <a href="{{ route('tables.index', array_filter(['status' => $filters['status'] ?? null])) }}"
                       @class(['px-3 py-1.5 rounded-full border', 'bg-gray-800 text-white' => empty($filters['area']), 'bg-white text-gray-700' => ! empty($filters['area'])])>{{ __('All areas') }}</a>
                    @foreach ($areas as $area)
                        <a href="{{ route('tables.index', array_filter(['area' => $area, 'status' => $filters['status'] ?? null])) }}"
                           @class(['px-3 py-1.5 rounded-full border', 'bg-gray-800 text-white' => ($filters['area'] ?? '') === $area, 'bg-white text-gray-700' => ($filters['area'] ?? '') !== $area])>{{ $area }}</a>
                    @endforeach
                </div>
            @endif

            {{-- Floor --}}
            @forelse ($tables as $area => $areaTables)
                <section>
                    <h3 class="mb-2 text-sm font-semibold uppercase tracking-wide text-gray-500">{{ $area }}</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                        @foreach ($areaTables as $table)
                            <div x-data="{ open: false }" @class(['relative rounded-lg border-2 p-3 flex flex-col gap-1', $table->status->classes(), 'opacity-50' => ! $table->is_active])>
                                <div class="flex items-start justify-between">
                                    <span class="text-xl font-bold">{{ $table->number }}</span>
                                    <span class="text-xs">👤 {{ $table->capacity }}</span>
                                </div>
                                <div class="flex items-center gap-1 text-xs font-medium">
                                    <span class="h-2 w-2 rounded-full {{ $table->status->dot() }}"></span>
                                    {{ $table->is_active ? $table->status->label() : __('Inactive') }}
                                </div>
                                @if ($table->status_changed_at && ! $table->isFree())
                                    <div class="text-[11px] opacity-75">{{ __('since') }} {{ $table->status_changed_at->diffForHumans(short: true) }}</div>
                                @endif
                                @if ($next = $upcoming->get($table->id))
                                    @can('viewAny', App\Models\Reservation::class)
                                        <a href="{{ route('reservations.index') }}" class="text-[11px] font-semibold text-yellow-800 bg-yellow-100 rounded px-1">📅 {{ $next->reserved_at->format('h:i A') }} · {{ \Illuminate\Support\Str::limit($next->customer_name, 12) }} ({{ $next->guests }})</a>
                                    @else
                                        <div class="text-[11px] font-semibold text-yellow-800">📅 {{ $next->reserved_at->format('h:i A') }}</div>
                                    @endcan
                                @endif

                                @can('create', App\Models\Order::class)
                                    @if ($table->is_active)
                                        @if ($table->openOrder)
                                            <a href="{{ route('orders.show', $table->openOrder) }}" class="mt-1 text-xs font-semibold underline">
                                                {{ $table->openOrder->order_number }} · {{ setting('currency_symbol') }}{{ number_format($table->openOrder->subtotal, 0) }}
                                            </a>
                                        @elseif ($table->status->value !== 'occupied')
                                            <a href="{{ route('orders.create', ['type' => 'dine_in', 'table' => $table->id]) }}" class="mt-1 text-xs font-semibold underline">+ {{ __('New order') }}</a>
                                        @endif
                                    @endif
                                @endcan
                                <div class="mt-2 flex items-center justify-between gap-1">
                                    @can('changeStatus', $table)
                                        <button type="button" @click="open = !open" class="text-xs px-2 py-1 rounded bg-white/80 border border-current">{{ __('Change') }} ▾</button>
                                    @endcan
                                    @can('update', $table)
                                        <a href="{{ route('tables.edit', $table) }}" class="text-xs underline">{{ __('Edit') }}</a>
                                    @endcan
                                </div>

                                @can('changeStatus', $table)
                                    <div x-show="open" x-cloak @click.outside="open = false" x-transition
                                         class="absolute left-2 right-2 top-full z-10 mt-1 rounded-md bg-white shadow-lg border text-gray-800 overflow-hidden">
                                        @foreach ($statuses as $status)
                                            @continue($status === $table->status)
                                            <form method="POST" action="{{ route('tables.status', $table) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $status->value }}">
                                                <button class="w-full flex items-center gap-2 px-3 py-2 text-sm hover:bg-gray-50">
                                                    <span class="h-2 w-2 rounded-full {{ $status->dot() }}"></span> {{ __('Mark') }} {{ $status->label() }}
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                @endcan
                            </div>
                        @endforeach
                    </div>
                </section>
            @empty
                <p class="p-6 text-center text-gray-500 bg-white rounded-lg">{{ __('No tables found.') }}</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
