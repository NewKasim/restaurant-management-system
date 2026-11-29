<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Payments') }}</h2>
    </x-slot>

    @php $cur = setting('currency_symbol'); @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap gap-3 items-end">
                <div>
                    <x-input-label for="date" :value="__('Date')" />
                    <input id="date" type="date" name="date" value="{{ $date->toDateString() }}" class="mt-1 border-gray-300 rounded-md shadow-sm text-sm">
                </div>
                <div>
                    <x-input-label for="method" :value="__('Method')" />
                    <select id="method" name="method" class="mt-1 border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($methods as $m)
                            <option value="{{ $m->value }}" @selected($method === $m->value)>{{ $m->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <x-primary-button>{{ __('Show') }}</x-primary-button>
            </form>

            {{-- Day summary (cash drawer closing) --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                @foreach ($methods as $m)
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <div class="text-sm text-gray-500">{{ $m->icon() }} {{ $m->label() }}</div>
                        <div class="text-xl font-bold">{{ $cur }}{{ number_format($summary[$m->value]->total ?? 0, 2) }}</div>
                        <div class="text-xs text-gray-500">{{ $summary[$m->value]->count ?? 0 }} {{ __('payments') }}</div>
                    </div>
                @endforeach
                <div class="bg-gray-800 text-white shadow-sm rounded-lg p-4">
                    <div class="text-sm opacity-80">{{ __('Total') }} · {{ $date->format('d M Y') }}</div>
                    <div class="text-xl font-bold">{{ $cur }}{{ number_format($summary->sum('total'), 2) }}</div>
                    <div class="text-xs opacity-80">{{ $summary->sum('count') }} {{ __('payments') }}</div>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg divide-y divide-gray-100">
                @forelse ($payments as $payment)
                    <div @class(['p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm', 'opacity-50' => $payment->isVoid()])>
                        <div>
                            <div class="font-medium">
                                {{ $payment->method->icon() }} {{ $payment->method->label() }} · {{ $cur }}{{ number_format($payment->amount, 2) }}
                                @if ($payment->isVoid())<span class="ms-1 text-xs px-1.5 rounded bg-gray-200">{{ __('Void') }}</span>@endif
                            </div>
                            <div class="text-xs text-gray-500">
                                {{ $payment->created_at->format('h:i A') }} ·
                                <a href="{{ route('invoices.show', $payment->invoice) }}" class="underline">{{ $payment->invoice->invoice_number }}</a> ·
                                {{ $payment->invoice->order->headline() }} · {{ __('by') }} {{ $payment->receiver->name }}
                                @if ($payment->reference) · {{ __('Ref') }} {{ $payment->reference }}@endif
                                @if ((float) $payment->change_amount > 0) · {{ __('change') }} {{ $cur }}{{ number_format($payment->change_amount, 2) }}@endif
                                @if ($payment->isVoid()) · {{ $payment->void_reason }}@endif
                            </div>
                        </div>
                        @can('void', $payment)
                            <form method="POST" action="{{ route('payments.void', $payment) }}" x-data="{ open: false }" class="flex items-center gap-2">
                                @csrf
                                <button type="button" @click="open = !open" class="text-xs text-red-600 underline">{{ __('Void') }}</button>
                                <template x-if="open">
                                    <span class="flex gap-2">
                                        <input name="void_reason" required minlength="3" placeholder="{{ __('Reason') }}" class="border-gray-300 rounded-md text-xs py-1">
                                        <button class="text-xs px-2 py-1 rounded bg-red-600 text-white">{{ __('Confirm') }}</button>
                                    </span>
                                </template>
                            </form>
                        @endcan
                    </div>
                @empty
                    <p class="p-6 text-center text-gray-500">{{ __('No payments on this day.') }}</p>
                @endforelse
            </div>
            <div>{{ $payments->links() }}</div>
        </div>
    </div>
</x-app-layout>
