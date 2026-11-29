{{-- One KOT card. Expects $kot (App\Support\Kot). --}}
@php
    $status = $kot->status();
    $next = $status->next();
    $age = $kot->ageMinutes();
@endphp

<div class="bg-white rounded-lg shadow-sm overflow-hidden border" data-kot="{{ $kot->key() }}">
    <div class="{{ $status->headerClasses() }} text-white px-3 py-2 flex items-center justify-between">
        <div>
            <div class="font-bold">{{ $kot->order->type->icon() }} {{ $kot->order->headline() }}</div>
            <div class="text-xs opacity-90">{{ $kot->order->order_number }} · KOT #{{ $kot->batch }}</div>
        </div>
        <div @class(['text-right text-sm font-semibold', 'animate-pulse' => $age >= (int) setting('kitchen_delay_minutes', 15) && $status !== App\Enums\KotStatus::Ready])>
            {{ $age }} {{ __('min') }}
            <div class="text-xs font-normal opacity-90">{{ $kot->createdAt()->format('h:i A') }}</div>
        </div>
    </div>

    <ul class="divide-y divide-gray-100">
        @foreach ($kot->items as $item)
            <li class="px-3 py-2 flex items-start gap-2">
                <span class="text-lg font-bold w-8 shrink-0">{{ $item->quantity }}×</span>
                <div class="flex-1">
                    <div class="flex items-center gap-1 font-medium text-gray-900">
                        <x-food-type-icon :type="$item->food_type" /> {{ $item->item_name }}
                    </div>
                    @if ($item->notes)
                        <div class="text-sm italic text-red-700">“{{ $item->notes }}”</div>
                    @endif
                </div>
                @php $itemNext = $item->kot_status->next(); @endphp
                @if ($itemNext && $itemNext !== App\Enums\KotStatus::Served && $item->kot_status !== $status)
                    <span class="text-xs px-2 py-0.5 rounded {{ $item->kot_status->badgeClasses() }}">{{ $item->kot_status->label() }}</span>
                @elseif ($itemNext && $itemNext !== App\Enums\KotStatus::Served && $kot->items->count() > 1)
                    @can('update-kot', $itemNext)
                        <form method="POST" action="{{ route('kitchen.items.update', $item) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $itemNext->value }}">
                            <button class="text-xs px-2 py-1 rounded border text-gray-600 hover:bg-gray-50" title="{{ __('Only this item') }}">{{ $itemNext->label() }}</button>
                        </form>
                    @endcan
                @endif
            </li>
        @endforeach
    </ul>

    <div class="px-3 py-2 bg-gray-50 flex items-center justify-between gap-2">
        <a href="{{ route('kitchen.print', [$kot->order, $kot->batch]) }}" target="_blank" class="text-xs text-gray-600 underline">🖨 {{ __('Print') }}</a>
        @if ($next)
            @can('update-kot', $next)
                <form method="POST" action="{{ route('kitchen.batches.update', [$kot->order, $kot->batch]) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $next->value }}">
                    <button class="px-3 py-2 rounded-md text-sm font-semibold text-white {{ $next->headerClasses() }}">{{ $status->actionLabel() }}</button>
                </form>
            @endcan
        @endif
    </div>
</div>
