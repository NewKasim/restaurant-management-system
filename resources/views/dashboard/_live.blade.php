{{--
    Live dashboard blocks. Rendered inside the page and re-fetched by
    the auto refresh (DashboardController@live). Each block is null when
    the user has no permission for it (see DashboardService::build).
--}}
@php
    $cur = setting('currency_symbol');
    $m = fn ($v) => $cur.number_format((float) $v, 0);
    ['sales' => $sales, 'paymentSplit' => $split, 'hourly' => $hourly, 'topItems' => $topItems,
     'tables' => $tables, 'orders' => $orders, 'kitchen' => $kitchen, 'staff' => $staff] = $data;
    $tileCount = ($sales ? 2 : 0) + ($orders ? 1 : 0) + ($tables ? 1 : 0) + ($kitchen ? 1 : 0);
    // full class names so Tailwind keeps them in the build
    $gridCols = match (true) { $tileCount >= 5 => 'lg:grid-cols-5', $tileCount === 4 => 'lg:grid-cols-4', default => 'sm:grid-cols-3' };
@endphp

{{-- KPI tiles --}}
<div class="grid grid-cols-2 {{ $gridCols }} gap-3">
    @if ($sales)
        <div class="bg-white shadow-sm rounded-lg p-4 min-w-0">
            <div class="text-xs text-gray-500">{{ __("Today's sale") }}</div>
            <div class="text-xl sm:text-3xl font-bold tabular-nums text-gray-900">{{ $m($sales['net']) }}</div>
            <div class="text-xs text-gray-600 mt-1">
                @if ($sales['change'] === null)
                    {{ __('Same time yesterday') }}: {{ $m($sales['yesterday']) }}
                @else
                    <span @class(['font-semibold', 'text-green-700' => $sales['change'] >= 0, 'text-red-700' => $sales['change'] < 0])>
                        {{ $sales['change'] >= 0 ? '▲' : '▼' }} {{ abs($sales['change']) }}%
                    </span>
                    {{ __('vs same time yesterday') }}
                @endif
            </div>
        </div>
        <div class="bg-white shadow-sm rounded-lg p-4 min-w-0">
            <div class="text-xs text-gray-500">{{ __('Collected today') }}</div>
            <div class="text-xl sm:text-3xl font-bold tabular-nums text-gray-900">{{ $m($sales['collected']) }}</div>
            <div class="text-xs text-gray-600 mt-1">
                {{ $sales['bills'] }} {{ __('bills') }} · {{ __('avg') }} {{ $m($sales['average']) }}
            </div>
        </div>
    @endif

    @if ($orders)
        <a href="{{ route('orders.index', ['status' => 'running']) }}" class="bg-white shadow-sm rounded-lg p-4 min-w-0 hover:ring-2 hover:ring-indigo-200">
            <div class="text-xs text-gray-500">{{ __('Active orders') }}</div>
            <div class="text-xl sm:text-3xl font-bold tabular-nums text-gray-900">{{ $orders['count'] }}</div>
            <div class="text-xs text-gray-600 mt-1 flex flex-wrap gap-x-2">
                @foreach (App\Enums\OrderType::cases() as $type)
                    <span>{{ $type->icon() }} {{ $orders['byType'][$type->value] }}</span>
                @endforeach
                @if ($orders['billed']) <span class="text-amber-700 font-semibold">· {{ $orders['billed'] }} {{ __('awaiting payment') }}</span> @endif
            </div>
        </a>
    @endif

    @if ($tables)
        <a href="{{ route('tables.index') }}" class="bg-white shadow-sm rounded-lg p-4 min-w-0 hover:ring-2 hover:ring-indigo-200">
            <div class="text-xs text-gray-500">{{ __('Occupied tables') }}</div>
            <div class="text-xl sm:text-3xl font-bold tabular-nums text-gray-900">{{ $tables['occupied'] }}<span class="text-base text-gray-400 font-semibold">/{{ $tables['total'] }}</span></div>
            <div class="mt-2 h-1.5 rounded-full bg-gray-100" role="img" aria-label="{{ $tables['occupancy'] }}% {{ __('occupied') }}">
                <div class="h-1.5 rounded-full bg-indigo-500" style="width: {{ $tables['occupancy'] }}%"></div>
            </div>
            <div class="text-xs text-gray-600 mt-1">{{ $tables['free'] }} {{ __('free') }} · {{ $tables['reserved'] }} {{ __('reserved') }} · 👥 {{ $tables['guests'] }}</div>
        </a>
    @endif

    @if ($kitchen)
        <a href="{{ Gate::allows('view-kitchen') ? route('kitchen.index') : route('orders.index', ['status' => 'running']) }}" @class(['bg-white shadow-sm rounded-lg p-4 min-w-0 hover:ring-2 hover:ring-indigo-200', 'col-span-2 sm:col-span-1' => $tileCount % 2 === 1])>
            <div class="text-xs text-gray-500">{{ __('Kitchen (KOT)') }}</div>
            <div class="mt-1 grid grid-cols-3 gap-1 text-center">
                <div><div class="text-xl sm:text-2xl font-bold tabular-nums">{{ $kitchen['pending'] }}</div><div class="text-[11px] text-gray-500">{{ __('New') }}</div></div>
                <div><div class="text-xl sm:text-2xl font-bold tabular-nums">{{ $kitchen['preparing'] }}</div><div class="text-[11px] text-gray-500">{{ __('Cooking') }}</div></div>
                <div><div class="text-xl sm:text-2xl font-bold tabular-nums">{{ $kitchen['ready']->count() }}</div><div class="text-[11px] text-gray-500">{{ __('Ready') }}</div></div>
            </div>
            @if ($kitchen['delayed'])
                <div class="text-xs font-semibold text-red-700 mt-1">⏱ {{ $kitchen['delayed'] }} {{ __('delayed') }} (&gt; {{ $kitchen['delay'] }} min)</div>
            @endif
        </a>
    @endif
</div>

{{-- Ready to serve (waiter / manager) --}}
@if ($kitchen && $kitchen['ready']->isNotEmpty() && Gate::allows('update-kot', App\Enums\KotStatus::Served))
    <section class="bg-green-50 border border-green-200 rounded-lg p-4">
        <h3 class="font-semibold text-green-800 mb-2">🔔 {{ __('Ready to serve') }} ({{ $kitchen['ready']->count() }})</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
            @foreach ($kitchen['ready'] as $kot)
                <div class="bg-white rounded-md p-3 flex items-center justify-between gap-2">
                    <a href="{{ route('orders.show', $kot->order) }}" class="text-sm min-w-0">
                        <span class="font-semibold">{{ $kot->order->headline() }}</span> · KOT #{{ $kot->batch }}
                        <div class="text-xs text-gray-500 truncate">{{ $kot->items->map(fn ($i) => $i->quantity.'× '.$i->item_name)->join(', ') }}</div>
                    </a>
                    <form method="POST" action="{{ route('kitchen.batches.update', [$kot->order, $kot->batch]) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="served">
                        <button class="px-3 py-1.5 rounded-md text-xs font-semibold text-white bg-green-600 whitespace-nowrap">✓ {{ __('Served') }}</button>
                    </form>
                </div>
            @endforeach
        </div>
    </section>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    {{-- Running orders list --}}
    @if ($orders)
        <section class="bg-white shadow-sm rounded-lg lg:col-span-2 min-w-0">
            <div class="flex items-center justify-between px-4 pt-4 pb-2">
                <h3 class="font-semibold text-gray-800">{{ __('Running orders') }}</h3>
                <div class="flex gap-3 text-sm">
                    @can('create', App\Models\Order::class)
                        <a href="{{ route('orders.create') }}" class="text-indigo-700">+ {{ __('New order') }}</a>
                    @endcan
                    <a href="{{ route('orders.index', ['status' => 'running']) }}" class="text-gray-600">{{ __('View all') }}</a>
                </div>
            </div>
            @forelse ($orders['list'] as $order)
                <a href="{{ route('orders.show', $order) }}" class="flex items-center justify-between gap-2 px-4 py-2 border-t text-sm hover:bg-gray-50">
                    <div class="min-w-0">
                        <span class="font-semibold">{{ $order->type->icon() }} {{ $order->headline() }}</span>
                        <span class="text-xs text-gray-500">· {{ $order->order_number }} · {{ $order->created_at->diffForHumans(short: true) }}</span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs px-2 py-0.5 rounded {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span>
                        <span class="font-semibold tabular-nums">{{ $m($order->subtotal) }}</span>
                    </div>
                </a>
            @empty
                <p class="px-4 pb-4 text-sm text-gray-500">{{ __('No running orders right now.') }}</p>
            @endforelse
            @if ($orders['count'] > $orders['list']->count())
                <p class="px-4 py-2 border-t text-xs text-gray-500">+ {{ $orders['count'] - $orders['list']->count() }} {{ __('more') }}</p>
            @endif
        </section>
    @endif

    {{-- Payment split + staff --}}
    @if ($split || $staff)
        <div class="space-y-4 min-w-0">
            @if ($split)
                <section class="bg-white shadow-sm rounded-lg p-4">
                    <div class="flex items-baseline justify-between mb-2">
                        <h3 class="font-semibold text-gray-800">{{ __('Collection by mode') }}</h3>
                        @if ($sales['due'] > 0)
                            <a href="{{ route('invoices.index') }}" class="text-xs text-amber-700 font-semibold">{{ __('Due') }} {{ $m($sales['due']) }}</a>
                        @endif
                    </div>
                    @php $total = max(1, (float) $split->sum('amount')); @endphp
                    @foreach ($split as $row)
                        <div class="py-1.5">
                            <div class="flex justify-between text-sm">
                                <span>{{ $row['method']->icon() }} {{ $row['method']->label() }} <span class="text-xs text-gray-500">({{ $row['count'] }})</span></span>
                                <span class="font-semibold tabular-nums">{{ $m($row['amount']) }}</span>
                            </div>
                            <div class="mt-1 h-1.5 rounded-full bg-gray-100"><div class="h-1.5 rounded-full bg-indigo-500" style="width: {{ round($row['amount'] / $total * 100, 1) }}%"></div></div>
                        </div>
                    @endforeach
                    @if ($sales['unpaidBills'])
                        <p class="mt-2 text-xs text-gray-600">🧾 {{ $sales['unpaidBills'] }} {{ __('bill(s) waiting for payment') }}</p>
                    @endif
                </section>
            @endif
            @if ($staff)
                <a href="{{ route('staff.attendance.index') }}" class="block bg-white shadow-sm rounded-lg p-4 hover:ring-2 hover:ring-indigo-200">
                    <div class="text-xs text-gray-500">{{ __('Staff on duty now') }}</div>
                    <div class="text-2xl font-bold tabular-nums">{{ $staff['present'] }}<span class="text-base text-gray-400 font-semibold">/{{ $staff['total'] }}</span></div>
                </a>
            @endif
        </div>
    @endif
</div>

{{-- Owner / Manager: today's hourly sale + top items --}}
@if ($hourly || $topItems)
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        @if ($hourly)
            <x-bar-chart class="lg:col-span-2" :rows="$hourly" label="hour" value="net" :title="__('Sale by hour (today)')" detail="bills" :detail-label="__('bills')" />
        @endif
        @if ($topItems)
            <section class="bg-white shadow-sm rounded-lg p-4 min-w-0">
                <div class="flex items-baseline justify-between mb-2">
                    <h3 class="font-semibold text-gray-800">{{ __('Top items today') }}</h3>
                    <a href="{{ route('reports.items', ['preset' => 'today']) }}" class="text-xs text-indigo-700">{{ __('Report') }}</a>
                </div>
                @forelse ($topItems as $i => $item)
                    <div class="flex items-center justify-between gap-2 py-1.5 border-t first:border-t-0 text-sm">
                        <span class="truncate">{{ $i + 1 }}. @if ($item->food_type)<x-food-type-icon :type="$item->food_type" />@endif {{ $item->item_name }}</span>
                        <span class="shrink-0 tabular-nums"><b>{{ rtrim(rtrim(number_format($item->qty, 2), '0'), '.') }}</b> <span class="text-xs text-gray-500">· {{ $m($item->amount) }}</span></span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">{{ __('No sales yet today.') }}</p>
                @endforelse
            </section>
        @endif
    </div>
@endif

<p class="text-right text-[11px] text-gray-400">{{ __('Updated') }} {{ $data['updatedAt']->format('h:i:s A') }}</p>
