@props(['menu', 'submitLabel' => null, 'header' => null])

{{--
    POS component: menu (left) + cart (right). Use inside a <form>.
    Optional named slot "header" is shown at the top of the cart (order type, table, customer...).
    Cart lines are posted as items[i][menu_item_id|quantity|notes]; prices are recalculated on server.
--}}
@php
    $oldItems = collect(old('items', []))->map(fn ($i) => [
        'id' => (int) ($i['menu_item_id'] ?? 0),
        'qty' => (int) ($i['quantity'] ?? 1),
        'notes' => $i['notes'] ?? '',
    ])->values();
@endphp

<div x-data="pos(@js($menu), @js($oldItems), @js(setting('currency_symbol')))" class="grid grid-cols-1 lg:grid-cols-3 gap-4 pb-24 lg:pb-0">
    {{-- Menu --}}
    <div class="lg:col-span-2 space-y-3">
        <div class="bg-white shadow-sm rounded-lg p-3 space-y-3">
            <div class="flex gap-2">
                <input type="search" x-model="search" placeholder="{{ __('Search dish...') }}" class="flex-1 border-gray-300 rounded-md shadow-sm text-sm">
                <button type="button" @click="vegOnly = !vegOnly"
                        :class="vegOnly ? 'bg-green-600 text-white border-green-600' : 'bg-white text-gray-700'"
                        class="px-3 rounded-md border text-sm whitespace-nowrap">{{ __('Veg only') }}</button>
            </div>
            <div class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1">
                <button type="button" @click="category = null" :class="category === null ? 'bg-gray-800 text-white' : 'bg-gray-100 text-gray-700'" class="px-3 py-1.5 rounded-full text-sm whitespace-nowrap">{{ __('All') }}</button>
                <template x-for="c in menu" :key="c.id">
                    <button type="button" @click="category = c.id" :class="category === c.id ? 'bg-gray-800 text-white' : 'bg-gray-100 text-gray-700'" class="px-3 py-1.5 rounded-full text-sm whitespace-nowrap" x-text="c.name"></button>
                </template>
            </div>
        </div>

        <template x-for="c in visibleMenu" :key="c.id">
            <section>
                <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500" x-text="c.name"></h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-2">
                    <template x-for="item in c.items" :key="item.id">
                        <button type="button" @click="add(item)"
                                class="relative text-left bg-white rounded-lg shadow-sm p-3 border-2 hover:border-indigo-400 focus:outline-none focus:border-indigo-500"
                                :class="qtyOf(item.id) ? 'border-indigo-500' : 'border-transparent'">
                            <div class="flex items-start gap-2">
                                <span class="mt-1 inline-flex h-3.5 w-3.5 shrink-0 items-center justify-center border-2 bg-white"
                                      :class="{'border-green-600': item.type === 'veg', 'border-red-600': item.type === 'non_veg', 'border-yellow-500': item.type === 'egg'}">
                                    <span class="h-1.5 w-1.5 rounded-full" :class="{'bg-green-600': item.type === 'veg', 'bg-red-600': item.type === 'non_veg', 'bg-yellow-500': item.type === 'egg'}"></span>
                                </span>
                                <span class="text-sm font-medium text-gray-900 leading-tight" x-text="item.name"></span>
                            </div>
                            <div class="mt-1 text-sm text-gray-600" x-text="money(item.price)"></div>
                            <span x-show="qtyOf(item.id)" x-text="qtyOf(item.id)" class="absolute -top-2 -right-2 h-6 min-w-6 px-1 rounded-full bg-indigo-600 text-white text-xs flex items-center justify-center"></span>
                        </button>
                    </template>
                </div>
            </section>
        </template>
        <p x-show="visibleMenu.length === 0" class="p-6 text-center text-gray-500 bg-white rounded-lg">{{ __('No dishes match.') }}</p>
    </div>

    {{-- Cart --}}
    <div id="cart" class="order-first lg:order-none lg:sticky lg:top-4 self-start bg-white shadow-sm rounded-lg p-4 space-y-4">
        {{ $header ?? '' }}

        <div>
            <h3 class="font-semibold text-gray-800 mb-2">{{ __('Cart') }} <span class="text-gray-400" x-text="'(' + count + ')'"></span></h3>
            <x-input-error :messages="$errors->get('items')" class="mb-2" />
            @foreach ($errors->get('items.*') as $messages)
                <x-input-error :messages="$messages" class="mb-2" />
            @endforeach

            <p x-show="cart.length === 0" class="text-sm text-gray-500">{{ __('Tap dishes to add them.') }}</p>
            <ul class="divide-y divide-gray-100">
                <template x-for="(line, index) in cart" :key="line.id">
                    <li class="py-2 space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="flex-1 text-sm font-medium text-gray-900" x-text="line.name"></span>
                            <div class="flex items-center border rounded-md">
                                <button type="button" @click="dec(index)" class="px-2 py-0.5 text-lg leading-none" aria-label="Decrease">−</button>
                                <span class="w-6 text-center text-sm" x-text="line.qty"></span>
                                <button type="button" @click="inc(index)" class="px-2 py-0.5 text-lg leading-none" aria-label="Increase">+</button>
                            </div>
                            <span class="w-20 text-right text-sm" x-text="money(line.price * line.qty)"></span>
                        </div>
                        <input type="text" x-model="line.notes" maxlength="150" placeholder="{{ __('Note (e.g. less spicy)') }}" class="w-full border-gray-200 rounded text-xs py-1">

                        <input type="hidden" :name="`items[${index}][menu_item_id]`" :value="line.id">
                        <input type="hidden" :name="`items[${index}][quantity]`" :value="line.qty">
                        <input type="hidden" :name="`items[${index}][notes]`" :value="line.notes">
                    </li>
                </template>
            </ul>
        </div>

        <div class="flex items-center justify-between border-t pt-3">
            <span class="text-sm text-gray-600">{{ __('Subtotal (before tax)') }}</span>
            <span class="text-lg font-semibold" x-text="money(total)"></span>
        </div>

        <x-primary-button class="w-full justify-center py-3" x-bind:disabled="cart.length === 0">{{ $submitLabel ?? __('Place order') }}</x-primary-button>
    </div>

    {{-- Mobile sticky cart bar --}}
    <a href="#cart" x-show="cart.length" x-cloak class="lg:hidden fixed bottom-0 inset-x-0 z-20 bg-indigo-600 text-white px-4 py-3 flex items-center justify-between shadow-lg">
        <span x-text="count + ' item(s)'"></span>
        <span class="font-semibold" x-text="'View cart · ' + money(total)"></span>
    </a>
</div>

@once
    @push('scripts')
        <script>
            function pos(menu, oldItems, currency) {
                const byId = {};
                menu.forEach(c => c.items.forEach(i => byId[i.id] = i));

                return {
                    menu,
                    currency,
                    search: '',
                    vegOnly: false,
                    category: null,
                    cart: oldItems.filter(o => byId[o.id]).map(o => ({ ...byId[o.id], qty: o.qty, notes: o.notes || '' })),

                    get visibleMenu() {
                        const s = this.search.trim().toLowerCase();
                        return this.menu
                            .filter(c => this.category === null || c.id === this.category)
                            .map(c => ({ ...c, items: c.items.filter(i =>
                                (!s || i.name.toLowerCase().includes(s)) && (!this.vegOnly || i.type === 'veg')) }))
                            .filter(c => c.items.length);
                    },
                    get total() { return this.cart.reduce((t, l) => t + l.price * l.qty, 0); },
                    get count() { return this.cart.reduce((t, l) => t + l.qty, 0); },
                    qtyOf(id) { return this.cart.find(l => l.id === id)?.qty || 0; },
                    add(item) {
                        const line = this.cart.find(l => l.id === item.id);
                        line ? (line.qty < 99 && line.qty++) : this.cart.push({ ...item, qty: 1, notes: '' });
                    },
                    inc(i) { if (this.cart[i].qty < 99) this.cart[i].qty++; },
                    dec(i) { this.cart[i].qty > 1 ? this.cart[i].qty-- : this.cart.splice(i, 1); },
                    money(v) { return this.currency + Number(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
                };
            }
        </script>
    @endpush
@endonce
