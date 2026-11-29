<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Monthly Sales') }} · {{ $label }}</h2>
    </x-slot>

    @php $cur = setting('currency_symbol'); $m = fn ($v) => $cur.number_format((float) $v, 2); @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('reports._header')

            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-3 flex flex-wrap items-center gap-2">
                <select name="fy" onchange="this.form.submit()" class="border-gray-300 rounded-md shadow-sm text-sm" aria-label="{{ __('Financial year') }}">
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($y === $fy)>FY {{ $y }}-{{ substr((string) ($y + 1), -2) }} ({{ __('Apr') }} {{ $y }} – {{ __('Mar') }} {{ $y + 1 }})</option>
                    @endforeach
                </select>
                <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="ms-auto px-3 py-1.5 rounded-md border text-sm text-gray-700 bg-white">⬇ CSV</a>
            </form>

            <x-bar-chart :title="__('Net sales by month')" :rows="$months->map(fn ($r) => ['label' => $r['month']->format('M y'), 'net' => $r['net'], 'bills' => $r['bills']])" label="label" value="net" detail="bills" :detail-label="__('bills')" />

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-2 text-left">{{ __('Month') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Bills') }}</th>
                            <th class="px-4 py-2 text-right hidden md:table-cell">{{ __('Taxable') }}</th>
                            <th class="px-4 py-2 text-right hidden md:table-cell">GST</th>
                            <th class="px-4 py-2 text-right">{{ __('Net sales') }}</th>
                            <th class="px-4 py-2 text-right hidden sm:table-cell">{{ __('Collected') }}</th>
                            <th class="px-4 py-2 text-right hidden sm:table-cell">{{ __('Avg bill') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($months as $r)
                            <tr @class(['text-gray-400' => ! $r['bills']])>
                                <td class="px-4 py-2">{{ $r['month']->format('F Y') }}</td>
                                <td class="px-4 py-2 text-right">{{ $r['bills'] }}</td>
                                <td class="px-4 py-2 text-right hidden md:table-cell">{{ $m($r['taxable']) }}</td>
                                <td class="px-4 py-2 text-right hidden md:table-cell">{{ $m($r['gst']) }}</td>
                                <td class="px-4 py-2 text-right font-semibold">{{ $m($r['net']) }}</td>
                                <td class="px-4 py-2 text-right hidden sm:table-cell">{{ $m($r['collected']) }}</td>
                                <td class="px-4 py-2 text-right hidden sm:table-cell">{{ $m($r['average']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td class="px-4 py-2">{{ __('Total') }}</td>
                            <td class="px-4 py-2 text-right">{{ $months->sum('bills') }}</td>
                            <td class="px-4 py-2 text-right hidden md:table-cell">{{ $m($months->sum('taxable')) }}</td>
                            <td class="px-4 py-2 text-right hidden md:table-cell">{{ $m($months->sum('gst')) }}</td>
                            <td class="px-4 py-2 text-right">{{ $m($months->sum('net')) }}</td>
                            <td class="px-4 py-2 text-right hidden sm:table-cell">{{ $m($months->sum('collected')) }}</td>
                            <td class="px-4 py-2 hidden sm:table-cell"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
