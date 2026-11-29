<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Payment Summary') }}</h2>
    </x-slot>

    @php $cur = setting('currency_symbol'); $m = fn ($v) => $cur.number_format((float) $v, 2); @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('reports._header')

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <div class="text-xs text-gray-500">{{ __('Total collected') }}</div>
                    <div class="text-lg sm:text-2xl font-bold tabular-nums break-all">{{ $m($total) }}</div>
                    <div class="text-xs text-gray-500">{{ $methods->sum('count') }} {{ __('payments') }}</div>
                </div>
                @foreach ($methods as $row)
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <div class="text-xs text-gray-500">{{ $row['method']->label() }}</div>
                        <div class="text-lg sm:text-2xl font-bold tabular-nums break-all">{{ $m($row['amount']) }}</div>
                        <div class="text-xs text-gray-500">{{ $row['count'] }} {{ __('payments') }} · {{ $row['share'] }}%</div>
                        <div class="mt-2 h-1.5 rounded-full bg-gray-100"><div class="h-1.5 rounded-full bg-indigo-500" style="width: {{ $row['share'] }}%"></div></div>
                    </div>
                @endforeach
            </div>

            <x-bar-chart :title="__('Collected by day')" :rows="$days->map(fn ($d) => ['label' => $d['date']->format('d M'), 'total' => $d['total']])" label="label" value="total" />

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-2 text-left">{{ __('Date') }}</th>
                            @foreach ($methods as $row)
                                <th class="px-4 py-2 text-right">{{ $row['method']->label() }}</th>
                            @endforeach
                            <th class="px-4 py-2 text-right">{{ __('Total') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($days->reverse() as $d)
                            <tr @class(['text-gray-400' => ! $d['total']])>
                                <td class="px-4 py-2 whitespace-nowrap">{{ $d['date']->format('D, d M') }}</td>
                                @foreach ($methods as $row)
                                    <td class="px-4 py-2 text-right">{{ $m($d[$row['method']->value]) }}</td>
                                @endforeach
                                <td class="px-4 py-2 text-right font-semibold">{{ $m($d['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td class="px-4 py-2">{{ __('Total') }}</td>
                            @foreach ($methods as $row)
                                <td class="px-4 py-2 text-right">{{ $m($row['amount']) }}</td>
                            @endforeach
                            <td class="px-4 py-2 text-right">{{ $m($total) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="text-xs text-gray-500">{{ __('By payment time. Voided payments are not counted.') }}</p>
        </div>
    </div>
</x-app-layout>
