<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Item Sales') }}</h2>
    </x-slot>

    @php $cur = setting('currency_symbol'); $m = fn ($v) => $cur.number_format((float) $v, 2); $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.'); @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('reports._header')

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                {{-- Top 10 --}}
                <div class="bg-white shadow-sm rounded-lg p-4 lg:col-span-2">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-semibold text-gray-800">{{ __('Top 10 items') }}</h3>
                        <div class="flex gap-1 text-xs">
                            @foreach (['amount' => 'By amount', 'qty' => 'By quantity'] as $key => $label)
                                <a href="{{ request()->fullUrlWithQuery(['sort' => $key]) }}" @class(['px-2 py-1 rounded border', 'bg-gray-800 text-white border-gray-800' => $sort === $key])>{{ __($label) }}</a>
                            @endforeach
                        </div>
                    </div>
                    @php $top = $items->take(10); $max = max(1, (float) $top->max($sort)); @endphp
                    @forelse ($top as $i => $item)
                        <div class="py-1.5 text-sm">
                            <div class="flex justify-between gap-2">
                                <span class="flex items-center gap-1.5"><span class="w-5 text-gray-400">{{ $i + 1 }}</span><x-food-type-icon :type="App\Enums\FoodType::tryFrom($item->food_type) ?? App\Enums\FoodType::Veg" /> {{ $item->item_name }}</span>
                                <span class="whitespace-nowrap"><b>{{ $sort === 'qty' ? $q($item->qty) : $m($item->amount) }}</b> <span class="text-xs text-gray-500">{{ $sort === 'qty' ? $m($item->amount) : $q($item->qty).' '.__('sold') }}</span></span>
                            </div>
                            <div class="mt-1 ms-6 h-1.5 rounded-full bg-gray-100"><div class="h-1.5 rounded-full bg-indigo-500" style="width: {{ round((float) $item->{$sort} / $max * 100, 1) }}%"></div></div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">{{ __('No sales in this period.') }}</p>
                    @endforelse
                </div>

                {{-- Categories --}}
                <div class="bg-white shadow-sm rounded-lg p-4 text-sm">
                    <h3 class="font-semibold text-gray-800 mb-3">{{ __('By category') }}</h3>
                    @forelse ($categories as $c)
                        @php $share = $total > 0 ? round($c['amount'] / $total * 100, 1) : 0; @endphp
                        <div class="py-1.5">
                            <div class="flex justify-between"><span>{{ $c['category'] }}</span><span class="font-semibold">{{ $m($c['amount']) }} <span class="text-xs font-normal text-gray-500">({{ $share }}%)</span></span></div>
                            <div class="mt-1 h-1.5 rounded-full bg-gray-100"><div class="h-1.5 rounded-full bg-indigo-500" style="width: {{ $share }}%"></div></div>
                        </div>
                    @empty
                        <p class="text-gray-500">—</p>
                    @endforelse
                </div>
            </div>

            {{-- All items --}}
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-2 text-left">#</th>
                            <th class="px-4 py-2 text-left">{{ __('Item') }}</th>
                            <th class="px-4 py-2 text-left hidden sm:table-cell">{{ __('Category') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Qty') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Amount') }}</th>
                            <th class="px-4 py-2 text-right hidden sm:table-cell">{{ __('Share') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($items as $i => $item)
                            <tr>
                                <td class="px-4 py-2 text-gray-400">{{ $i + 1 }}</td>
                                <td class="px-4 py-2">{{ $item->item_name }}</td>
                                <td class="px-4 py-2 text-gray-600 hidden sm:table-cell">{{ $item->category ?? '—' }}</td>
                                <td class="px-4 py-2 text-right">{{ $q($item->qty) }}</td>
                                <td class="px-4 py-2 text-right font-semibold">{{ $m($item->amount) }}</td>
                                <td class="px-4 py-2 text-right text-gray-600 hidden sm:table-cell">{{ $total > 0 ? round($item->amount / $total * 100, 1) : 0 }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">{{ __('No sales in this period.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-gray-500">{{ __('Amounts are item prices on the bill, before bill-level discount and GST. Equal split bills show part quantities (e.g. 0.5).') }}</p>
        </div>
    </div>
</x-app-layout>
