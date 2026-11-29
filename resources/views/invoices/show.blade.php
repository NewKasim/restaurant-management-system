<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Invoice') }} {{ $invoice->invoice_number }}
                <span class="ms-2 text-xs px-2 py-1 rounded {{ $invoice->status->badgeClasses() }}">{{ $invoice->status->label() }}</span>
            </h2>
            <div class="flex flex-wrap gap-2 text-sm">
                @can('create', [App\Models\Payment::class, $invoice])
                    <a href="{{ route('payments.create', $invoice) }}" class="px-3 py-2 rounded-md bg-green-600 text-white">💰 {{ __('Pay') }}</a>
                @endcan
                <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="px-3 py-2 rounded-md bg-gray-800 text-white">🖨 {{ __('Print (80mm)') }}</a>
                <a href="{{ route('invoices.pdf', $invoice) }}" class="px-3 py-2 rounded-md bg-indigo-600 text-white">⬇ {{ __('PDF') }}</a>
                <a href="{{ route('orders.show', $invoice->order) }}" class="px-3 py-2 rounded-md border text-gray-700">{{ __('Order') }}</a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3">
            @can('share', $invoice)
                <div class="bg-white shadow-sm rounded-lg p-3 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm text-gray-700">📲 {{ __('Send this bill to the guest') }}</span>
                    <x-whatsapp-share :invoice="$invoice" />
                </div>
            @endcan
            <div class="bg-white shadow-sm rounded-lg p-4 sm:p-8 overflow-x-auto">
                @include('invoices._document')
            </div>
        </div>
    </div>
</x-app-layout>
