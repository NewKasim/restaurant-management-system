<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Reservations') }} · {{ $date->format('D, d M Y') }}</h2>
            @can('create', App\Models\Reservation::class)
                <a href="{{ route('reservations.create', ['date' => $date->toDateString()]) }}" class="inline-flex items-center px-3 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">+ {{ __('New booking') }}</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('tables._tabs')
            <x-flash />
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('reservations.index', ['date' => $date->subDay()->toDateString()]) }}" class="px-3 py-2 rounded-md border bg-white text-sm" aria-label="{{ __('Previous day') }}">&larr;</a>
                    <input type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <a href="{{ route('reservations.index', ['date' => $date->addDay()->toDateString()]) }}" class="px-3 py-2 rounded-md border bg-white text-sm" aria-label="{{ __('Next day') }}">&rarr;</a>
                    @unless ($date->isToday())
                        <a href="{{ route('reservations.index') }}" class="text-sm text-indigo-700">{{ __('Today') }}</a>
                    @endunless
                    <select name="status" onchange="this.form.submit()" class="border-gray-300 rounded-md shadow-sm text-sm" aria-label="{{ __('Status') }}">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($statuses as $s)
                            <option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Name / phone / RSV no.') }}" class="border-gray-300 rounded-md shadow-sm text-sm">
                </form>
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach ($statuses as $s)
                        <span class="px-2 py-1 rounded-full {{ $s->badgeClasses() }}">{{ $s->label() }}: {{ $counts[$s->value] }}</span>
                    @endforeach
                    <span class="px-2 py-1 rounded-full bg-indigo-100 text-indigo-800">👥 {{ $guests }} {{ __('guests') }}</span>
                </div>
            </div>

            @forelse ($groups as $hour => $items)
                <div>
                    <h3 class="text-sm font-semibold text-gray-500 mb-2">🕗 {{ $hour }}</h3>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($items as $r)
                            <div x-data="{ cancel: false }" @class(['bg-white shadow-sm rounded-lg p-4 space-y-2 border-l-4', 'border-yellow-400' => $r->isBooked() && ! $r->isLate($grace), 'border-red-500' => $r->isLate($grace), 'border-green-500' => $r->status->value === 'seated', 'border-gray-300 opacity-70' => in_array($r->status->value, ['cancelled', 'no_show'])])>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="font-semibold text-gray-900">{{ $r->reserved_at->format('h:i A') }} · {{ $r->customer_name }}</div>
                                        <div class="text-xs text-gray-500">{{ $r->reservation_number }} · <a href="tel:{{ $r->customer_phone }}" class="text-indigo-700">{{ $r->customer_phone }}</a></div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $r->status->badgeClasses() }}">{{ $r->status->label() }}</span>
                                </div>
                                <div class="text-sm text-gray-700 flex flex-wrap gap-x-3">
                                    <span>👥 {{ $r->guests }}</span>
                                    <span>🍽 {{ $r->restaurantTable ? __('Table').' '.$r->restaurantTable->number : __('No table yet') }}</span>
                                    <span>⏱ {{ __('till') }} {{ $r->endsAt()->format('h:i A') }}</span>
                                    @if ($r->occasion)<span>{{ $r->occasion->icon() }} {{ $r->occasion->label() }}</span>@endif
                                    @if ($r->customer && $r->customer->loyalty_points)<span class="text-indigo-700">⭐ {{ $r->customer->loyalty_points }}</span>@endif
                                </div>
                                @if ($r->notes)<div class="text-xs rounded bg-yellow-50 p-1.5 text-yellow-900">{{ $r->notes }}</div>@endif
                                @if ($r->isLate($grace))<div class="text-xs font-semibold text-red-600">{{ __('Late by') }} {{ $r->reserved_at->diffForHumans(now(), true) }}</div>@endif
                                @if ($r->order)<a href="{{ route('orders.show', $r->order) }}" class="text-xs text-indigo-700">{{ __('Order') }} {{ $r->order->order_number }} · {{ __('seated') }} {{ $r->seated_at?->format('h:i A') }}</a>@endif
                                @if ($r->cancel_reason)<div class="text-xs text-gray-500">{{ __('Reason') }}: {{ $r->cancel_reason }}</div>@endif

                                @can('update', $r)
                                    <div class="flex flex-wrap items-center gap-3 pt-1 text-sm">
                                        @can('seat', $r)
                                            <a href="{{ route('reservations.seat', $r) }}" class="px-3 py-1.5 rounded-md bg-green-600 text-white text-xs font-semibold">{{ __('Seat') }}</a>
                                        @endcan
                                        <a href="{{ route('reservations.edit', $r) }}" class="text-indigo-700">{{ __('Edit') }}</a>
                                        @if ($r->reserved_at->isPast())
                                            <form method="POST" action="{{ route('reservations.no-show', $r) }}" onsubmit="return confirm('Mark {{ addslashes($r->customer_name) }} as no show?')">
                                                @csrf
                                                <button class="text-red-600">{{ __('No show') }}</button>
                                            </form>
                                        @endif
                                        <button type="button" class="text-gray-600" @click="cancel = !cancel">{{ __('Cancel') }}</button>
                                    </div>
                                    <form x-show="cancel" x-cloak method="POST" action="{{ route('reservations.cancel', $r) }}" class="flex gap-2">
                                        @csrf
                                        <input name="cancel_reason" required minlength="3" placeholder="{{ __('Reason') }}" class="flex-1 border-gray-300 rounded-md shadow-sm text-sm">
                                        <button class="px-3 py-1.5 rounded-md bg-red-600 text-white text-xs font-semibold">{{ __('Cancel booking') }}</button>
                                    </form>
                                @endcan
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="p-6 text-center text-gray-500 bg-white rounded-lg">{{ __('No reservations for this day.') }}</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
