<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Add items') }} · {{ $order->order_number }}
        </h2>
    </x-slot>

    <div class="py-4 sm:py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash />

            <form method="POST" action="{{ route('orders.items.store', $order) }}">
                @csrf
                <x-order-pos :menu="$menu" :submit-label="__('Add to order')">
                    <x-slot name="header">
                        <div class="flex items-center justify-between rounded-md bg-gray-50 p-3 text-sm">
                            <span>{{ $order->type->icon() }} <span class="font-semibold">{{ $order->headline() }}</span></span>
                            <a href="{{ route('orders.show', $order) }}" class="text-indigo-700 underline">{{ __('Back to order') }}</a>
                        </div>
                    </x-slot>
                </x-order-pos>
            </form>
        </div>
    </div>
</x-app-layout>
