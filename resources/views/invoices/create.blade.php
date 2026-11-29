<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Generate Bill') }} · {{ $order->type->icon() }} {{ $order->headline() }}
            <span class="ms-2 text-sm font-normal text-gray-500">{{ $order->order_number }}</span>
        </h2>
    </x-slot>

    @php $cur = setting('currency_symbol'); @endphp

    <div class="py-6">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash />
            @if ($errors->any())
                <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-800">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif
            @if ($order->activeItems->contains(fn ($i) => $i->kot_status !== App\Enums\KotStatus::Served))
                <div class="mb-4 rounded-md bg-yellow-50 p-3 text-sm text-yellow-800">{{ __('Some items are not served yet. You can still bill.') }}</div>
            @endif

            <form method="POST" action="{{ route('orders.bill.store', $order) }}"
                  x-data="billing(@js(route('orders.bill.preview', $order)), @js($preview), @js($cur), @js($loyalty))"
                  @input.debounce.400ms="refresh()" @change="refresh()"
                  class="grid grid-cols-1 lg:grid-cols-5 gap-4">
                @csrf

                {{-- Options --}}
                <div class="lg:col-span-2 space-y-4">
                    <section class="bg-white shadow-sm rounded-lg p-4 space-y-3">
                        <h3 class="font-semibold text-gray-800">{{ __('Discount') }}</h3>
                        <div class="flex gap-2">
                            <select name="discount_type" class="border-gray-300 rounded-md shadow-sm text-sm">
                                <option value="percent" @selected(old('discount_type') !== 'flat')>%</option>
                                <option value="flat" @selected(old('discount_type') === 'flat')>{{ $cur }} {{ __('Flat') }}</option>
                            </select>
                            <x-text-input name="discount_value" type="number" step="0.01" min="0" class="flex-1 text-sm" :value="old('discount_value')" placeholder="0" />
                        </div>
                        @if ((float) setting('service_charge_rate') > 0)
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="apply_service_charge" value="1" class="rounded border-gray-300" @checked(old('apply_service_charge'))>
                                {{ __('Add service charge') }} ({{ setting('service_charge_rate') }}%)
                            </label>
                        @endif
                    </section>

                    <section class="bg-white shadow-sm rounded-lg p-4 space-y-3">
                        <h3 class="font-semibold text-gray-800">{{ __('Split bill') }}</h3>
                        <div class="grid grid-cols-3 gap-2 text-sm">
                            @foreach (['none' => 'No split', 'equal' => 'Equal', 'items' => 'By items'] as $value => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" name="split_mode" value="{{ $value }}" x-model="mode" class="sr-only peer">
                                    <span class="block text-center rounded-md border-2 py-2 peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:text-indigo-700">{{ __($label) }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div x-show="mode === 'equal'" x-cloak>
                            <x-input-label for="split_count" :value="__('Number of people')" />
                            <x-text-input id="split_count" name="split_count" type="number" min="2" max="20" class="mt-1 w-24 text-sm" :value="old('split_count', 2)" x-bind:disabled="mode !== 'equal'" />
                        </div>
                        <div x-show="mode === 'items'" x-cloak class="space-y-2">
                            <p class="text-xs text-gray-500">{{ __('Choose which bill each item goes to.') }}</p>
                            @foreach ($order->activeItems as $item)
                                <div class="flex items-center justify-between gap-2 text-sm">
                                    <span class="flex-1">{{ $item->quantity }}× {{ $item->item_name }}</span>
                                    <select name="item_splits[{{ $item->id }}]" class="border-gray-300 rounded-md shadow-sm text-sm py-1" x-bind:disabled="mode !== 'items'">
                                        @for ($b = 1; $b <= min(6, max(2, $order->activeItems->count())); $b++)
                                            <option value="{{ $b }}" @selected(old("item_splits.{$item->id}", $loop->index % 2 + 1) == $b)>{{ __('Bill') }} {{ $b }}</option>
                                        @endfor
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section class="bg-white shadow-sm rounded-lg p-4 space-y-3">
                        <h3 class="font-semibold text-gray-800">{{ __('Customer (optional)') }}</h3>
                        <x-text-input name="customer_name" class="block w-full text-sm" :value="old('customer_name', $order->customer_name)" placeholder="{{ __('Name') }}" />
                        <x-text-input name="customer_phone" type="tel" maxlength="10" class="block w-full text-sm" :value="old('customer_phone', $order->customer_phone)" placeholder="{{ __('Phone') }}" />
                        <x-text-input name="customer_gstin" maxlength="15" class="block w-full text-sm uppercase" :value="old('customer_gstin')" placeholder="{{ __('Customer GSTIN (B2B)') }}" />

                        {{-- Loyalty points --}}
                        <div x-show="loyalty" x-cloak class="rounded-md bg-indigo-50 p-3 text-sm space-y-2">
                            <div class="flex justify-between">
                                <span>⭐ <b x-text="loyalty?.name"></b></span>
                                <span><b x-text="loyalty?.points"></b> {{ __('points') }}</span>
                            </div>
                            <template x-if="loyalty && loyalty.max > 0">
                                <div class="flex items-center gap-2">
                                    <x-text-input name="redeem_points" type="number" min="0" step="1" class="w-28 text-sm" :value="old('redeem_points')" placeholder="0" x-ref="redeem" />
                                    <button type="button" class="text-xs text-indigo-700 underline" @click="$refs.redeem.value = loyalty.max; refresh()">{{ __('Use max') }} (<span x-text="loyalty.max"></span>)</button>
                                </div>
                            </template>
                            <p class="text-xs text-gray-600" x-show="loyalty && loyalty.max === 0">{{ __('Not enough points to redeem on this bill (min') }} <span x-text="loyalty?.min"></span>).</p>
                            <p class="text-xs text-gray-600" x-show="loyalty && loyalty.max > 0">1 {{ __('point') }} = <span x-text="money(loyalty?.point_value)"></span>. {{ __('Only on a single (not split) bill.') }}</p>
                        </div>
                    </section>
                </div>

                {{-- Preview --}}
                <div class="lg:col-span-3 space-y-3">
                    <p x-show="error" x-text="error" x-cloak class="rounded-md bg-red-50 p-3 text-sm text-red-800"></p>
                    <div class="grid gap-3" :class="bills.length > 1 ? 'sm:grid-cols-2' : ''" :style="loading ? 'opacity:.6' : ''">
                        <template x-for="bill in bills" :key="bill.split_no">
                            <div class="bg-white shadow-sm rounded-lg p-4 text-sm">
                                <div class="flex justify-between font-semibold text-gray-800 mb-2">
                                    <span x-text="bills.length > 1 ? 'Bill ' + bill.split_no + ' of ' + bill.split_count : 'Bill preview'"></span>
                                </div>
                                <ul class="divide-y divide-gray-100 mb-2">
                                    <template x-for="line in bill.lines" :key="line.order_item_id">
                                        <li class="flex justify-between py-1">
                                            <span><span x-text="qty(line.quantity)"></span>× <span x-text="line.item_name"></span></span>
                                            <span x-text="money(line.line_total)"></span>
                                        </li>
                                    </template>
                                </ul>
                                <dl class="space-y-1 border-t pt-2">
                                    <div class="flex justify-between"><dt>{{ __('Subtotal') }}</dt><dd x-text="money(bill.subtotal)"></dd></div>
                                    <div class="flex justify-between text-green-700" x-show="bill.discount_amount > 0"><dt>{{ __('Discount') }}</dt><dd x-text="'− ' + money(bill.discount_amount)"></dd></div>
                                    <div class="flex justify-between text-indigo-700" x-show="bill.loyalty_discount > 0"><dt x-text="'Loyalty (' + bill.loyalty_points_redeemed + ' pts)'"></dt><dd x-text="'− ' + money(bill.loyalty_discount)"></dd></div>
                                    <div class="flex justify-between" x-show="bill.service_charge_amount > 0"><dt x-text="'Service charge (' + bill.service_charge_rate + '%)'"></dt><dd x-text="money(bill.service_charge_amount)"></dd></div>
                                    <div class="flex justify-between text-gray-500"><dt>{{ __('Taxable value') }}</dt><dd x-text="money(bill.taxable_amount)"></dd></div>
                                    <div class="flex justify-between"><dt x-text="'CGST @ ' + bill.cgst_rate + '%'"></dt><dd x-text="money(bill.cgst_amount)"></dd></div>
                                    <div class="flex justify-between"><dt x-text="'SGST @ ' + bill.sgst_rate + '%'"></dt><dd x-text="money(bill.sgst_amount)"></dd></div>
                                    <div class="flex justify-between text-gray-500" x-show="bill.round_off != 0"><dt>{{ __('Round off') }}</dt><dd x-text="money(bill.round_off)"></dd></div>
                                    <div class="flex justify-between text-lg font-bold border-t pt-1"><dt>{{ __('Total') }}</dt><dd x-text="money(bill.grand_total)"></dd></div>
                                </dl>
                            </div>
                        </template>
                    </div>
                    <div class="bg-white shadow-sm rounded-lg p-4 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs text-gray-500">{{ __('Grand total') }}</div>
                            <div class="text-2xl font-bold" x-text="money(bills.reduce((t, b) => t + Number(b.grand_total), 0))"></div>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('orders.show', $order) }}" class="px-4 py-2 text-sm rounded-md border text-gray-700">{{ __('Back') }}</a>
                            <x-primary-button x-bind:disabled="!!error">{{ __('Generate bill') }}</x-primary-button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            function billing(url, initial, currency, loyalty) {
                return {
                    loyalty: loyalty,
                    mode: @js(old('split_mode', 'none')),
                    bills: initial,
                    error: '',
                    loading: false,
                    init() { this.$watch('mode', () => this.refresh()); if (this.mode !== 'none') this.refresh(); },
                    async refresh() {
                        this.loading = true;
                        try {
                            const res = await fetch(url, {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: new FormData(this.$root),
                            });
                            const data = await res.json();
                            if (res.ok) { this.bills = data.bills; this.loyalty = data.loyalty; this.error = ''; }
                            else { this.error = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Error'); }
                        } catch (e) { this.error = 'Could not calculate. Check connection.'; }
                        this.loading = false;
                    },
                    money(v) { v = Number(v); return (v < 0 ? '-' : '') + currency + Math.abs(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
                    qty(q) { q = Number(q); return Number.isInteger(q) ? q : q.toFixed(3).replace(/0+$/, ''); },
                };
            }
        </script>
    @endpush
</x-app-layout>
