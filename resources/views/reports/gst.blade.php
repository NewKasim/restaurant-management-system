<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('GST Report') }}</h2>
    </x-slot>

    @php $cur = setting('currency_symbol'); $m = fn ($v) => $cur.number_format((float) $v, 2); @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('reports._header')

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">{{ __('Taxable value') }}</div><div class="text-lg sm:text-2xl font-bold tabular-nums break-all">{{ $m($summary['taxable']) }}</div></div>
                <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">CGST</div><div class="text-lg sm:text-2xl font-bold tabular-nums break-all">{{ $m($summary['cgst']) }}</div></div>
                <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">SGST</div><div class="text-lg sm:text-2xl font-bold tabular-nums break-all">{{ $m($summary['sgst']) }}</div></div>
                <div class="bg-white shadow-sm rounded-lg p-4"><div class="text-xs text-gray-500">{{ __('Invoice value') }}</div><div class="text-lg sm:text-2xl font-bold tabular-nums break-all">{{ $m($summary['net']) }}</div><div class="text-xs text-gray-500">{{ $summary['bills'] }} {{ __('bills') }}</div></div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <h3 class="font-semibold text-gray-800 px-4 pt-4">{{ __('Rate-wise summary') }} <span class="text-xs font-normal text-gray-500">({{ __('restaurant service, SAC 996331') }})</span></h3>
                <table class="min-w-full text-sm mt-2">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-2 text-left">{{ __('GST rate') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Bills') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Taxable') }}</th>
                            <th class="px-4 py-2 text-right">CGST</th>
                            <th class="px-4 py-2 text-right">SGST</th>
                            <th class="px-4 py-2 text-right">{{ __('Invoice value') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($rates as $r)
                            <tr>
                                <td class="px-4 py-2">{{ rtrim(rtrim(number_format($r['rate'], 2), '0'), '.') }}% <span class="text-xs text-gray-500">({{ rtrim(rtrim(number_format($r['rate'] / 2, 2), '0'), '.') }}% + {{ rtrim(rtrim(number_format($r['rate'] / 2, 2), '0'), '.') }}%)</span></td>
                                <td class="px-4 py-2 text-right">{{ $r['bills'] }}</td>
                                <td class="px-4 py-2 text-right">{{ $m($r['taxable']) }}</td>
                                <td class="px-4 py-2 text-right">{{ $m($r['cgst']) }}</td>
                                <td class="px-4 py-2 text-right">{{ $m($r['sgst']) }}</td>
                                <td class="px-4 py-2 text-right font-semibold">{{ $m($r['total']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">{{ __('No bills in this period.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <h3 class="font-semibold text-gray-800 px-4 pt-4">{{ __('B2B bills (customer GSTIN)') }}</h3>
                <table class="min-w-full text-sm mt-2">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-2 text-left">{{ __('Invoice') }}</th>
                            <th class="px-4 py-2 text-left">{{ __('Date') }}</th>
                            <th class="px-4 py-2 text-left">{{ __('Customer / GSTIN') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Taxable') }}</th>
                            <th class="px-4 py-2 text-right">GST</th>
                            <th class="px-4 py-2 text-right">{{ __('Total') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($b2b as $inv)
                            <tr>
                                <td class="px-4 py-2"><a href="{{ route('invoices.show', $inv) }}" class="text-indigo-700">{{ $inv->invoice_number }}</a></td>
                                <td class="px-4 py-2 whitespace-nowrap">{{ $inv->created_at->format('d M Y') }}</td>
                                <td class="px-4 py-2">{{ $inv->customer_name }} <span class="block text-xs text-gray-500">{{ $inv->customer_gstin }}</span></td>
                                <td class="px-4 py-2 text-right">{{ $m($inv->taxable_amount) }}</td>
                                <td class="px-4 py-2 text-right">{{ $m((float) $inv->cgst_amount + (float) $inv->sgst_amount) }}</td>
                                <td class="px-4 py-2 text-right font-semibold">{{ $m($inv->grand_total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-4 text-center text-gray-500">{{ __('No B2B bills.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-gray-500">{{ __('CSV export has every bill (invoice-wise) for your CA / GST filing. Void bills are not counted.') }}</p>
        </div>
    </div>
</x-app-layout>
