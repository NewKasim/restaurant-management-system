<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Take Payment') }} · {{ $invoice->invoice_number }}
            @if ($invoice->split_count > 1)<span class="text-sm font-normal text-gray-500">({{ $invoice->split_no }}/{{ $invoice->split_count }})</span>@endif
        </h2>
    </x-slot>

    @php $cur = setting('currency_symbol'); @endphp

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash />
            @if ($errors->any())
                <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-800">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                {{-- Bill summary --}}
                <div class="md:col-span-2 space-y-3">
                    <div class="bg-white shadow-sm rounded-lg p-4 text-sm space-y-1">
                        <div class="text-gray-500">{{ $invoice->order->type->icon() }} {{ $invoice->order->headline() }} · {{ $invoice->order->order_number }}</div>
                        <div class="flex justify-between"><span>{{ __('Bill total') }}</span><span class="font-semibold">{{ $cur }}{{ number_format($invoice->grand_total, 2) }}</span></div>
                        <div class="flex justify-between text-green-700"><span>{{ __('Paid') }}</span><span>{{ $cur }}{{ number_format($invoice->paid_amount, 2) }}</span></div>
                        <div class="flex justify-between text-lg font-bold border-t pt-2"><span>{{ __('Balance') }}</span><span>{{ $cur }}{{ number_format($balance, 2) }}</span></div>
                    </div>

                    @if ($invoice->validPayments->isNotEmpty())
                        <div class="bg-white shadow-sm rounded-lg p-4 text-sm">
                            <h3 class="font-semibold text-gray-800 mb-2">{{ __('Received') }}</h3>
                            @foreach ($invoice->validPayments as $p)
                                <div class="flex justify-between py-1">
                                    <span>{{ $p->method->icon() }} {{ $p->method->label() }} @if ($p->reference)<span class="text-xs text-gray-500">{{ $p->reference }}</span>@endif</span>
                                    <span>{{ $cur }}{{ number_format($p->amount, 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <a href="{{ route('invoices.show', $invoice) }}" class="block text-center text-sm text-gray-600 underline">{{ __('View bill') }}</a>
                </div>

                {{-- Payment form --}}
                <form method="POST" action="{{ route('payments.store', $invoice) }}"
                      x-data="{ method: @js(old('method', 'cash')), amount: @js((float) old('amount', $balance)), tendered: @js(old('tendered_amount')), balance: {{ $balance }},
                                get change() { const t = parseFloat(this.tendered); return t > this.amount ? (t - this.amount) : 0 },
                                qrUrl() { return @js(route('payments.upi-qr', $invoice)) + '?amount=' + (this.amount || 0) } }"
                      class="md:col-span-3 bg-white shadow-sm rounded-lg p-4 space-y-4">
                    @csrf

                    <div class="grid grid-cols-3 gap-2">
                        @foreach ($methods as $m)
                            <label class="cursor-pointer">
                                <input type="radio" name="method" value="{{ $m->value }}" x-model="method" class="sr-only peer">
                                <span class="block text-center rounded-md border-2 py-3 text-sm font-medium peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:text-indigo-700">{{ $m->icon() }} {{ $m->label() }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div>
                        <x-input-label for="amount" :value="__('Amount').' ('.$cur.')'" />
                        <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" :max="$balance" class="mt-1 block w-full text-lg" x-model.number="amount" required />
                        <p class="mt-1 text-xs text-gray-500">{{ __('Less than balance = part payment. Rest can be paid by another method.') }}</p>
                    </div>

                    {{-- Cash --}}
                    <div x-show="method === 'cash'" class="space-y-2">
                        <x-input-label for="tendered_amount" :value="__('Cash received from customer')" />
                        <x-text-input id="tendered_amount" name="tendered_amount" type="number" step="0.01" min="0" class="block w-full text-lg" x-model="tendered" x-bind:disabled="method !== 'cash'" />
                        <div class="flex flex-wrap gap-2">
                            @foreach ([100, 200, 500, 2000] as $note)
                                <button type="button" @click="tendered = (Math.ceil(amount / {{ $note }}) * {{ $note }})" class="px-3 py-1 rounded-md border text-sm">{{ $cur }}{{ $note }}</button>
                            @endforeach
                            <button type="button" @click="tendered = amount" class="px-3 py-1 rounded-md border text-sm">{{ __('Exact') }}</button>
                        </div>
                        <div class="rounded-md bg-green-50 p-3 text-green-800 flex justify-between" x-show="change > 0">
                            <span>{{ __('Return change') }}</span>
                            <span class="text-xl font-bold" x-text="@js($cur) + change.toFixed(2)"></span>
                        </div>
                    </div>

                    {{-- UPI --}}
                    <div x-show="method === 'upi'" x-cloak class="space-y-2">
                        @if ($upiQr)
                            <div class="flex flex-col items-center gap-2">
                                <img :src="qrUrl()" alt="UPI QR" class="w-56 h-56 border rounded-lg" x-show="amount != {{ $balance }}">
                                <div class="w-56 h-56 border rounded-lg [&_svg]:w-full [&_svg]:h-full" x-show="amount == {{ $balance }}">{!! $upiQr !!}</div>
                                <div class="text-sm text-gray-600">{{ __('Scan with any UPI app') }} · <span class="font-semibold">{{ setting('upi_id') }}</span></div>
                                <div class="text-lg font-bold" x-text="@js($cur) + Number(amount || 0).toFixed(2)"></div>
                            </div>
                        @else
                            <div class="rounded-md bg-yellow-50 p-3 text-sm text-yellow-800">
                                {{ __('UPI ID is not set. Add it in Settings to show a QR code.') }}
                            </div>
                        @endif
                        <x-input-label for="upi_reference" :value="__('UTR / transaction ID (optional)')" />
                        <x-text-input id="upi_reference" name="reference" class="block w-full" maxlength="50" x-bind:disabled="method !== 'upi'" :value="old('reference')" placeholder="e.g. 432198765432" />
                    </div>

                    {{-- Card --}}
                    <div x-show="method === 'card'" x-cloak class="space-y-2">
                        <x-input-label for="card_reference" :value="__('Card last 4 digits / approval code (optional)')" />
                        <x-text-input id="card_reference" name="reference" class="block w-full" maxlength="50" x-bind:disabled="method !== 'card'" :value="old('reference')" placeholder="e.g. 4321 APR778" />
                    </div>

                    <x-text-input name="notes" class="block w-full text-sm" :value="old('notes')" placeholder="{{ __('Note (optional)') }}" />

                    <x-primary-button class="w-full justify-center py-3 bg-green-600 hover:bg-green-700 text-sm">
                        ✓ {{ __('Payment received') }}
                    </x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
