<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $order->type->icon() }} {{ $order->headline() }}
                <span class="ms-2 text-sm font-normal text-gray-500">{{ $order->order_number }}</span>
            </h2>
            <span class="text-xs px-2 py-1 rounded {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                {{-- Items --}}
                <div class="md:col-span-2 bg-white shadow-sm rounded-lg">
                    <div class="flex items-center justify-between p-4 border-b">
                        <h3 class="font-semibold text-gray-800">{{ __('Items') }}</h3>
                        @can('addItems', $order)
                            <a href="{{ route('orders.add-items', $order) }}" class="px-3 py-1.5 text-sm rounded-md bg-indigo-600 text-white">+ {{ __('Add items') }}</a>
                        @endcan
                    </div>

                    @foreach ($order->items->groupBy('batch') as $batch => $items)
                        @php
                            $active = $items->reject->isCancelled();
                            $readyCount = $active->filter(fn ($i) => $i->kot_status === App\Enums\KotStatus::Ready)->count();
                        @endphp
                        <div class="px-4 pt-3 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                                {{ __('KOT') }} #{{ $batch }} · {{ $items->first()->created_at->format('h:i A') }}
                                @if ($active->isNotEmpty())
                                    · <a href="{{ route('kitchen.print', [$order, $batch]) }}" target="_blank" class="underline normal-case">🖨 {{ __('print') }}</a>
                                @endif
                            </span>
                            @if ($order->isOpen() && $readyCount)
                                @can('update-kot', App\Enums\KotStatus::Served)
                                    <form method="POST" action="{{ route('kitchen.batches.update', [$order, $batch]) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="served">
                                        <button class="px-3 py-1 rounded-md text-xs font-semibold text-white bg-green-600">✓ {{ __('Mark served') }} ({{ $readyCount }})</button>
                                    </form>
                                @endcan
                            @endif
                        </div>
                        <ul class="divide-y divide-gray-100">
                            @foreach ($items as $item)
                                <li @class(['flex items-start gap-3 px-4 py-2', 'opacity-50 line-through' => $item->isCancelled()])>
                                    <x-food-type-icon :type="$item->food_type" class="mt-1" />
                                    <div class="flex-1">
                                        <div class="text-sm font-medium text-gray-900">{{ $item->item_name }}</div>
                                        <div class="text-xs text-gray-500">
                                            {{ $item->quantity }} × {{ setting('currency_symbol') }}{{ number_format($item->unit_price, 2) }}
                                            @if ($item->notes) · <span class="italic">{{ $item->notes }}</span> @endif
                                            @unless ($item->isCancelled()) · <span class="px-1.5 rounded {{ $item->kot_status->badgeClasses() }}">{{ $item->kot_status->label() }}</span> @endunless
                                        </div>
                                    </div>
                                    <div class="text-sm font-medium">{{ setting('currency_symbol') }}{{ number_format($item->line_total, 2) }}</div>
                                    @can('cancelItem', $order)
                                        @if ($item->isCancellable())
                                            <form method="POST" action="{{ route('orders.items.cancel', [$order, $item]) }}" onsubmit="return confirm('Remove {{ addslashes($item->item_name) }}?')">
                                                @csrf @method('PATCH')
                                                <button class="text-xs text-red-600" title="{{ __('Remove') }}">✕</button>
                                            </form>
                                        @endif
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    @endforeach

                    <div class="flex items-center justify-between p-4 border-t">
                        <span class="text-sm text-gray-600">{{ __('Subtotal (before tax)') }}</span>
                        <span class="text-xl font-semibold">{{ setting('currency_symbol') }}{{ number_format($order->subtotal, 2) }}</span>
                    </div>
                </div>

                {{-- Details + actions --}}
                <div class="space-y-4">
                    <div class="bg-white shadow-sm rounded-lg p-4 text-sm space-y-1">
                        <div><span class="text-gray-500">{{ __('Type') }}:</span> {{ $order->type->label() }}</div>
                        @if ($order->restaurantTable)
                            <div><span class="text-gray-500">{{ __('Table') }}:</span> {{ $order->restaurantTable->number }} ({{ $order->restaurantTable->area }})</div>
                        @endif
                        @if ($order->guests)<div><span class="text-gray-500">{{ __('Guests') }}:</span> {{ $order->guests }}</div>@endif
                        @if ($order->customer_name)<div><span class="text-gray-500">{{ __('Customer') }}:</span>
                            @if ($order->customer && auth()->user()->can('view', $order->customer))
                                <a href="{{ route('customers.show', $order->customer) }}" class="text-indigo-700">{{ $order->customer_name }}</a> <span class="text-xs text-indigo-700">⭐ {{ $order->customer->loyalty_points }}</span>
                            @else
                                {{ $order->customer_name }}
                            @endif
                        </div>@endif
                        @if ($order->customer_phone)<div><span class="text-gray-500">{{ __('Phone') }}:</span> <a href="tel:{{ $order->customer_phone }}" class="text-indigo-700">{{ $order->customer_phone }}</a></div>@endif
                        @if ($order->delivery_address)<div><span class="text-gray-500">{{ __('Address') }}:</span> {{ $order->delivery_address }}</div>@endif
                        @if ($order->notes)<div><span class="text-gray-500">{{ __('Note') }}:</span> {{ $order->notes }}</div>@endif
                        <div><span class="text-gray-500">{{ __('Created') }}:</span> {{ $order->created_at->format('d M Y, h:i A') }} {{ __('by') }} {{ $order->creator->name }}</div>
                        @if ($order->completed_at)<div><span class="text-gray-500">{{ __('Completed') }}:</span> {{ $order->completed_at->format('d M Y, h:i A') }}</div>@endif
                        @if ($order->cancelled_at)
                            <div class="text-red-700"><span class="text-gray-500">{{ __('Cancelled') }}:</span> {{ $order->cancelled_at->format('d M Y, h:i A') }} · {{ $order->cancel_reason }}</div>
                        @endif
                    </div>

                    {{-- Billing --}}
                    @can('bill', $order)
                        <a href="{{ route('orders.bill.create', $order) }}" class="flex w-full justify-center items-center px-4 py-3 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">🧾 {{ __('Generate bill') }}</a>
                    @endcan

                    @if ($order->activeInvoices->isNotEmpty())
                        <div class="bg-white shadow-sm rounded-lg p-4 space-y-2">
                            <h3 class="font-semibold text-gray-800">{{ __('Bill') }}</h3>
                            @foreach ($order->activeInvoices as $invoice)
                                <div class="flex items-center justify-between gap-2 text-sm border rounded-md p-2">
                                    <div>
                                        <a href="{{ route('invoices.show', $invoice) }}" class="font-medium text-indigo-700">{{ $invoice->invoice_number }}</a>
                                        @if ($invoice->split_count > 1)<span class="text-xs text-gray-500">({{ $invoice->split_no }}/{{ $invoice->split_count }})</span>@endif
                                        <div class="text-xs"><span class="px-1.5 rounded {{ $invoice->status->badgeClasses() }}">{{ $invoice->status->label() }}</span></div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-semibold">{{ setting('currency_symbol') }}{{ number_format($invoice->grand_total, 2) }}</div>
                                        @if ((float) $invoice->paid_amount > 0 && $invoice->isPayable())
                                            <div class="text-xs text-orange-700">{{ __('Due') }} {{ setting('currency_symbol') }}{{ number_format($invoice->balance(), 2) }}</div>
                                        @endif
                                        <div class="text-xs space-x-1">
                                            <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="underline">{{ __('Print') }}</a>
                                            <a href="{{ route('invoices.pdf', $invoice) }}" class="underline">PDF</a>
                                        </div>
                                    </div>
                                </div>
                                <x-whatsapp-share :invoice="$invoice" compact class="justify-end" />
                                @can('create', [App\Models\Payment::class, $invoice])
                                    <a href="{{ route('payments.create', $invoice) }}" class="flex w-full justify-center items-center px-4 py-2.5 bg-green-600 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700">
                                        💰 {{ __('Pay') }} {{ setting('currency_symbol') }}{{ number_format($invoice->balance(), 2) }}
                                    </a>
                                @endcan
                            @endforeach
                            @if ($order->activeInvoices->count() > 1)
                                <div class="flex justify-between text-sm font-semibold pt-1">
                                    <span>{{ __('Total') }}</span><span>{{ setting('currency_symbol') }}{{ number_format($order->activeInvoices->sum('grand_total'), 2) }}</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    @can('complete', $order)
                        <form method="POST" action="{{ route('orders.complete', $order) }}" onsubmit="return confirm('Payment received? Complete this order?')">
                            @csrf
                            <x-primary-button class="w-full justify-center py-3 bg-green-600 hover:bg-green-700">✓ {{ __('Complete order') }}</x-primary-button>
                        </form>
                    @endcan

                    @can('voidBill', $order)
                        <form method="POST" action="{{ route('orders.bill.void', $order) }}" x-data="{ open: {{ $errors->has('void_reason') ? 'true' : 'false' }} }" class="bg-white shadow-sm rounded-lg p-4">
                            @csrf
                            <button type="button" @click="open = !open" class="text-sm text-red-600 underline">{{ __('Void bill (edit order)') }}</button>
                            <div x-show="open" x-cloak class="mt-2 space-y-2">
                                <x-text-input name="void_reason" class="block w-full text-sm" placeholder="{{ __('Reason (required)') }}" :value="old('void_reason')" />
                                <x-input-error :messages="$errors->get('void_reason')" />
                                <x-danger-button class="w-full justify-center">{{ __('Confirm void') }}</x-danger-button>
                            </div>
                        </form>
                    @endcan

                    @can('cancel', $order)
                        <form method="POST" action="{{ route('orders.cancel', $order) }}" x-data="{ open: {{ $errors->has('cancel_reason') ? 'true' : 'false' }} }" class="bg-white shadow-sm rounded-lg p-4">
                            @csrf
                            <button type="button" @click="open = !open" class="text-sm text-red-600 underline">{{ __('Cancel order') }}</button>
                            <div x-show="open" x-cloak class="mt-2 space-y-2">
                                <x-text-input name="cancel_reason" class="block w-full text-sm" placeholder="{{ __('Reason (required)') }}" :value="old('cancel_reason')" />
                                <x-input-error :messages="$errors->get('cancel_reason')" />
                                <x-danger-button class="w-full justify-center">{{ __('Confirm cancel') }}</x-danger-button>
                            </div>
                        </form>
                    @endcan

                    <a href="{{ route('orders.index') }}" class="block text-center text-sm text-gray-600 underline">{{ __('All orders') }}</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
