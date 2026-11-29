<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $reservation->exists ? __('Edit Booking').' '.$reservation->reservation_number : __('New Table Booking') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('tables._tabs')
            <x-flash />

            @if ($reservation->exists && ! $reservation->isBooked())
                <div class="rounded-md bg-gray-100 p-3 text-sm text-gray-700">{{ __('This booking is') }} {{ $reservation->status->label() }}. {{ __('It cannot be changed.') }}</div>
            @endif

            <form method="POST" action="{{ $reservation->exists ? route('reservations.update', $reservation) : route('reservations.store') }}"
                  class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6 space-y-4"
                  x-data="booking(@js(route('reservations.availability')), @js(route('customers.lookup')), @js($reservation->id))"
                  @change="check()">
                @csrf
                @if ($reservation->exists) @method('PUT') @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="customer_phone" :value="__('Mobile *')" />
                        <x-text-input id="customer_phone" name="customer_phone" type="tel" inputmode="numeric" maxlength="10" class="mt-1 block w-full" :value="old('customer_phone', $reservation->customer_phone)" x-ref="phone" @input.debounce.300ms="lookup()" required autofocus />
                        <p class="text-xs text-indigo-700 mt-1" x-show="customer" x-cloak>⭐ <span x-text="customer?.name"></span> · <span x-text="customer?.points"></span> pts · <span x-text="customer?.visits"></span> visits <span x-show="customer?.occasion" x-text="'· 🎉 ' + customer?.occasion"></span></p>
                        <x-input-error :messages="$errors->get('customer_phone')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="customer_name" :value="__('Name *')" />
                        <x-text-input id="customer_name" name="customer_name" class="mt-1 block w-full" :value="old('customer_name', $reservation->customer_name)" x-ref="name" required />
                        <x-input-error :messages="$errors->get('customer_name')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="date" :value="__('Date *')" />
                        <x-text-input id="date" name="date" type="date" class="mt-1 block w-full" :value="old('date', $reservation->reserved_at?->toDateString())" min="{{ today()->toDateString() }}" x-ref="date" required />
                        <x-input-error :messages="$errors->get('date')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="time" :value="__('Arrival time *')" />
                        <x-text-input id="time" name="time" type="time" step="900" class="mt-1 block w-full" :value="old('time', $reservation->reserved_at?->format('H:i'))" x-ref="time" required />
                        <p class="text-xs text-gray-500 mt-1">{{ __('Bookings') }} {{ \Illuminate\Support\Carbon::parse(setting('reservation_open_time'))->format('h:i A') }} – {{ \Illuminate\Support\Carbon::parse(setting('reservation_close_time'))->format('h:i A') }}</p>
                        <x-input-error :messages="$errors->get('reserved_at')" class="mt-1" />
                        <x-input-error :messages="$errors->get('time')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="guests" :value="__('Guests *')" />
                        <x-text-input id="guests" name="guests" type="number" min="1" max="50" class="mt-1 block w-full" :value="old('guests', $reservation->guests)" x-ref="guests" required />
                        <x-input-error :messages="$errors->get('guests')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="duration_minutes" :value="__('Duration (minutes)')" />
                        <x-text-input id="duration_minutes" name="duration_minutes" type="number" min="30" max="480" step="15" class="mt-1 block w-full" :value="old('duration_minutes', $reservation->duration_minutes)" x-ref="duration" />
                        <x-input-error :messages="$errors->get('duration_minutes')" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="restaurant_table_id" :value="__('Table')" />
                        <select id="restaurant_table_id" name="restaurant_table_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" x-ref="table">
                            <option value="">{{ __('Assign later') }}</option>
                            @foreach ($tables as $row)
                                <option value="{{ $row['table']->id }}" @selected((string) old('restaurant_table_id', $reservation->restaurant_table_id) === (string) $row['table']->id) @disabled(! $row['available'] && (int) old('restaurant_table_id', $reservation->restaurant_table_id) !== $row['table']->id)>
                                    {{ $row['table']->number }} ({{ $row['table']->capacity }} seats{{ $row['table']->area ? ', '.$row['table']->area : '' }}){{ $row['reason'] ? ' · '.$row['reason'] : '' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-500 mt-1"><span x-text="freeCount"></span> {{ __('tables free for this time and guests.') }}</p>
                        <x-input-error :messages="$errors->get('restaurant_table_id')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="occasion" :value="__('Occasion')" />
                        <select id="occasion" name="occasion" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">—</option>
                            @foreach ($occasions as $o)
                                <option value="{{ $o->value }}" @selected(old('occasion', $reservation->occasion?->value) === $o->value)>{{ $o->icon() }} {{ $o->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="notes" :value="__('Notes')" />
                        <x-text-input id="notes" name="notes" class="mt-1 block w-full" :value="old('notes', $reservation->notes)" placeholder="High chair, cake at 9 PM..." />
                        <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('reservations.index', ['date' => $reservation->reserved_at?->toDateString()]) }}" class="px-4 py-2 text-sm rounded-md border text-gray-700">{{ __('Back') }}</a>
                    @if (! $reservation->exists || $reservation->isBooked())
                        <x-primary-button>{{ $reservation->exists ? __('Save') : __('Book table') }}</x-primary-button>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            function booking(availabilityUrl, lookupUrl, ignoreId) {
                return {
                    customer: null,
                    freeCount: '—',
                    init() { this.countFree(); if (this.$refs.phone.value) this.lookup(); },
                    countFree() { this.freeCount = [...this.$refs.table.options].filter(o => o.value && !o.disabled).length; },
                    async lookup() {
                        const phone = this.$refs.phone.value.replace(/\D/g, '');
                        this.customer = null;
                        if (phone.length !== 10) return;
                        try {
                            const data = await (await fetch(lookupUrl + '?phone=' + phone, { headers: { Accept: 'application/json' } })).json();
                            this.customer = data.customer;
                            if (data.customer && !this.$refs.name.value) this.$refs.name.value = data.customer.name;
                        } catch (e) {}
                    },
                    async check() {
                        const p = new URLSearchParams({ date: this.$refs.date.value, time: this.$refs.time.value, guests: this.$refs.guests.value || 1 });
                        if (this.$refs.duration.value) p.set('duration_minutes', this.$refs.duration.value);
                        if (ignoreId) p.set('ignore', ignoreId);
                        if (!this.$refs.date.value || !this.$refs.time.value) return;
                        try {
                            const res = await fetch(availabilityUrl + '?' + p, { headers: { Accept: 'application/json' } });
                            if (!res.ok) return;
                            const data = await res.json();
                            const select = this.$refs.table, current = select.value;
                            data.tables.forEach(t => {
                                const opt = select.querySelector(`option[value="${t.id}"]`);
                                if (!opt) return;
                                opt.disabled = !t.available;
                                opt.textContent = t.label + (t.reason ? ' · ' + t.reason : '');
                            });
                            if (current && select.querySelector(`option[value="${current}"]`)?.disabled) select.value = '';
                            this.countFree();
                        } catch (e) {}
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
