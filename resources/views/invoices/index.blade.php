<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Invoices') }}</h2>
    </x-slot>

    @php $cur = setting('currency_symbol'); @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 grid grid-cols-2 md:grid-cols-4 gap-3">
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Invoice no, name, phone') }}" class="col-span-2 md:col-span-1 border-gray-300 rounded-md shadow-sm text-sm">
                <select name="status" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="border-gray-300 rounded-md shadow-sm text-sm">
                <div class="flex gap-2">
                    <x-primary-button class="flex-1 justify-center">{{ __('Filter') }}</x-primary-button>
                    <a href="{{ route('invoices.index') }}" class="px-3 py-2 text-sm rounded-md border text-gray-700">{{ __('Reset') }}</a>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <table class="hidden md:table min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            @foreach (['Invoice', 'Date', 'Order', 'Customer', 'Taxable', 'GST', 'Total', 'Status'] as $h)
                                <th class="px-4 py-3 text-left font-medium text-gray-500">{{ __($h) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($invoices as $invoice)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-2 font-medium"><a href="{{ route('invoices.show', $invoice) }}" class="text-indigo-700">{{ $invoice->invoice_number }}</a>@if ($invoice->split_count > 1) <span class="text-xs text-gray-500">({{ $invoice->split_no }}/{{ $invoice->split_count }})</span>@endif</td>
                                <td class="px-4 py-2 text-gray-600">{{ $invoice->created_at->format('d M, h:i A') }}</td>
                                <td class="px-4 py-2"><a href="{{ route('orders.show', $invoice->order) }}" class="text-gray-700 underline">{{ $invoice->order->order_number }}</a></td>
                                <td class="px-4 py-2 text-gray-600">{{ $invoice->customer_name ?? '-' }}</td>
                                <td class="px-4 py-2">{{ $cur }}{{ number_format($invoice->taxable_amount, 2) }}</td>
                                <td class="px-4 py-2">{{ $cur }}{{ number_format($invoice->totalTax(), 2) }}</td>
                                <td class="px-4 py-2 font-semibold">{{ $cur }}{{ number_format($invoice->grand_total, 2) }}</td>
                                <td class="px-4 py-2"><span class="text-xs px-2 py-0.5 rounded {{ $invoice->status->badgeClasses() }}">{{ $invoice->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="p-6 text-center text-gray-500">{{ __('No invoices found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="md:hidden divide-y divide-gray-100">
                    @forelse ($invoices as $invoice)
                        <a href="{{ route('invoices.show', $invoice) }}" class="block p-4">
                            <div class="flex justify-between"><span class="font-medium">{{ $invoice->invoice_number }}</span><span class="font-semibold">{{ $cur }}{{ number_format($invoice->grand_total, 2) }}</span></div>
                            <div class="flex justify-between text-xs text-gray-500 mt-1"><span>{{ $invoice->created_at->format('d M, h:i A') }} · {{ $invoice->order->order_number }}</span><span class="px-2 rounded {{ $invoice->status->badgeClasses() }}">{{ $invoice->status->label() }}</span></div>
                        </a>
                    @empty
                        <p class="p-6 text-center text-gray-500">{{ __('No invoices found.') }}</p>
                    @endforelse
                </div>
            </div>
            <div>{{ $invoices->links() }}</div>
        </div>
    </div>
</x-app-layout>
