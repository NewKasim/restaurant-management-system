<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Sales Report') }}</h2>
    </x-slot>

    @php $cur = setting('currency_symbol'); $m = fn ($v) => $cur.number_format((float) $v, 2); @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('reports._header')

            {{-- Headline numbers --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <div class="text-xs text-gray-500">{{ __('Net sales (incl. GST)') }}</div>
                    <div class="text-lg sm:text-2xl font-bold tabular-nums break-all">{{ $m($summary['net']) }}</div>
                    <div class="text-xs text-gray-500">{{ $summary['bills'] }} {{ __('bills') }} · {{ $summary['orders'] }} {{ __('orders') }}</div>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <div class="text-xs text-gray-500">{{ __('Collected') }}</div>
                    <div class="text-lg sm:text-2xl font-bold tabular-nums break-all">{{ $m($summary['collected']) }}</div>
                    <div class="text-xs text-gray-500">{{ __('Due') }}: {{ $m($summary['outstanding']) }}</div>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <div class="text-xs text-gray-500">{{ __('Average bill') }}</div>
                    <div class="text-lg sm:text-2xl font-bold tabular-nums break-all">{{ $m($summary['average']) }}</div>
                    <div class="text-xs text-gray-500">{{ $summary['guests'] }} {{ __('guests (dine-in)') }}</div>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <div class="text-xs text-gray-500">{{ __('GST collected') }}</div>
                    <div class="text-lg sm:text-2xl font-bold tabular-nums break-all">{{ $m($summary['cgst'] + $summary['sgst']) }}</div>
                    <div class="text-xs text-gray-500">{{ __('Taxable') }}: {{ $m($summary['taxable']) }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <x-bar-chart class="lg:col-span-2" :title="__('Net sales by day')" :rows="$daily->map(fn ($d) => ['label' => $d['date']->format('d M'), 'net' => $d['net'], 'bills' => $d['bills']])" label="label" value="net" detail="bills" :detail-label="__('bills')" />

                {{-- Bill breakup --}}
                <div class="bg-white shadow-sm rounded-lg p-4 text-sm">
                    <h3 class="font-semibold text-gray-800 mb-2">{{ __('How net sales is made') }}</h3>
                    <dl class="space-y-1">
                        <div class="flex justify-between"><dt>{{ __('Items total') }}</dt><dd>{{ $m($summary['gross']) }}</dd></div>
                        <div class="flex justify-between text-green-700"><dt>− {{ __('Discount') }}</dt><dd>{{ $m($summary['discount']) }}</dd></div>
                        <div class="flex justify-between text-indigo-700"><dt>− {{ __('Loyalty points') }}</dt><dd>{{ $m($summary['loyalty']) }}</dd></div>
                        <div class="flex justify-between"><dt>+ {{ __('Service charge') }}</dt><dd>{{ $m($summary['service']) }}</dd></div>
                        <div class="flex justify-between border-t pt-1 text-gray-600"><dt>= {{ __('Taxable value') }}</dt><dd>{{ $m($summary['taxable']) }}</dd></div>
                        <div class="flex justify-between"><dt>+ CGST</dt><dd>{{ $m($summary['cgst']) }}</dd></div>
                        <div class="flex justify-between"><dt>+ SGST</dt><dd>{{ $m($summary['sgst']) }}</dd></div>
                        <div class="flex justify-between"><dt>± {{ __('Round off') }}</dt><dd>{{ $m($summary['round_off']) }}</dd></div>
                        <div class="flex justify-between border-t pt-1 font-bold"><dt>= {{ __('Net sales') }}</dt><dd>{{ $m($summary['net']) }}</dd></div>
                    </dl>
                    @if ($summary['void_count'])
                        <p class="mt-3 text-xs text-red-600">{{ $summary['void_count'] }} {{ __('void bills') }} ({{ $m($summary['void_amount']) }}) {{ __('not counted.') }}</p>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                {{-- Order types --}}
                <div class="bg-white shadow-sm rounded-lg p-4 text-sm">
                    <h3 class="font-semibold text-gray-800 mb-3">{{ __('Order type') }}</h3>
                    <div class="space-y-3">
                        @foreach ($types as $t)
                            <div>
                                <div class="flex justify-between"><span>{{ $t['type']->icon() }} {{ $t['type']->label() }} · {{ $t['orders'] }}</span><span class="font-semibold">{{ $m($t['net']) }} <span class="text-xs font-normal text-gray-500">({{ $t['share'] }}%)</span></span></div>
                                <div class="mt-1 h-2 rounded-full bg-gray-100"><div class="h-2 rounded-full bg-indigo-500" style="width: {{ $t['share'] }}%"></div></div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <x-bar-chart class="lg:col-span-2" :title="__('Peak hours (net sales by bill time)')" :rows="$hourly" label="label" value="net" detail="bills" :detail-label="__('bills')" />
            </div>

            {{-- Day-wise table (data view) --}}
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-2 text-left">{{ __('Date') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Bills') }}</th>
                            <th class="px-4 py-2 text-right hidden sm:table-cell">{{ __('Discount') }}</th>
                            <th class="px-4 py-2 text-right hidden md:table-cell">{{ __('Taxable') }}</th>
                            <th class="px-4 py-2 text-right hidden md:table-cell">GST</th>
                            <th class="px-4 py-2 text-right">{{ __('Net sales') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Collected') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($daily->reverse() as $d)
                            <tr @class(['text-gray-400' => ! $d['bills']])>
                                <td class="px-4 py-2 whitespace-nowrap">{{ $d['date']->format('D, d M') }}</td>
                                <td class="px-4 py-2 text-right">{{ $d['bills'] }}</td>
                                <td class="px-4 py-2 text-right hidden sm:table-cell">{{ $m($d['discount']) }}</td>
                                <td class="px-4 py-2 text-right hidden md:table-cell">{{ $m($d['taxable']) }}</td>
                                <td class="px-4 py-2 text-right hidden md:table-cell">{{ $m($d['gst']) }}</td>
                                <td class="px-4 py-2 text-right font-semibold">{{ $m($d['net']) }}</td>
                                <td class="px-4 py-2 text-right">{{ $m($d['collected']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td class="px-4 py-2">{{ __('Total') }}</td>
                            <td class="px-4 py-2 text-right">{{ $summary['bills'] }}</td>
                            <td class="px-4 py-2 text-right hidden sm:table-cell">{{ $m($summary['discount'] + $summary['loyalty']) }}</td>
                            <td class="px-4 py-2 text-right hidden md:table-cell">{{ $m($summary['taxable']) }}</td>
                            <td class="px-4 py-2 text-right hidden md:table-cell">{{ $m($summary['cgst'] + $summary['sgst']) }}</td>
                            <td class="px-4 py-2 text-right">{{ $m($summary['net']) }}</td>
                            <td class="px-4 py-2 text-right">{{ $m($summary['collected']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
