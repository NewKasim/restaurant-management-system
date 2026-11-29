@props([
    'rows',                 // iterable of arrays
    'label',                // key for the x label (string)
    'value',                // key for the bar value (number)
    'title' => null,
    'money' => true,
    'detail' => null,       // optional key shown in tooltip, e.g. bills count
    'detailLabel' => '',
])
{{--
    Single-series bar chart, plain HTML/CSS (no JS library).
    One hue, thin bars with 4px rounded tops anchored to the baseline, 2px gaps,
    recessive gridline, hover tooltip, labels thinned when there are many bars.
    The table under each chart on the page is the accessible data view.
--}}
@php
    $rows = collect($rows)->values();
    $max = max(1, (float) $rows->max($value));
    $cur = setting('currency_symbol');
    $fmt = fn ($v) => $money ? $cur.number_format((float) $v, 0) : number_format((float) $v);
    $every = max(1, (int) ceil($rows->count() / 12)); // show at most ~12 x labels
@endphp
<figure {{ $attributes->merge(['class' => 'bg-white shadow-sm rounded-lg p-4 min-w-0']) }}>
    @if ($title)
        <figcaption class="flex flex-wrap items-baseline justify-between gap-x-2 mb-3">
            <span class="font-semibold text-gray-800">{{ $title }}</span>
            <span class="text-xs text-gray-500">{{ __('max') }} {{ $fmt($max) }}</span>
        </figcaption>
    @endif
    @if ($rows->isEmpty() || (float) $rows->sum($value) <= 0)
        <p class="h-40 flex items-center justify-center text-sm text-gray-400">{{ __('No sales in this period.') }}</p>
    @else
        <div class="relative h-44" role="img" aria-label="{{ $title }}">
            {{-- recessive gridlines --}}
            <div class="absolute inset-x-0 top-0 border-t border-dashed border-gray-200"></div>
            <div class="absolute inset-x-0 top-1/2 border-t border-dashed border-gray-100"></div>
            <div class="absolute inset-x-0 bottom-0 border-t border-gray-300"></div>
            <div class="absolute inset-0 flex items-end gap-[2px]">
                @foreach ($rows as $row)
                    @php $v = (float) $row[$value]; @endphp
                    <div class="group relative flex-1 min-w-0 h-full flex items-end justify-center" x-data="{ show: false }" @mouseenter="show = true" @mouseleave="show = false" @focus="show = true" @blur="show = false" tabindex="0">
                        <div class="w-full max-w-[28px] rounded-t-[4px] bg-indigo-500 group-hover:bg-indigo-700 group-focus:bg-indigo-700 transition-colors" style="height: {{ $v > 0 ? max(2, round($v / $max * 100, 2)) : 0 }}%"></div>
                        <div x-show="show" x-cloak class="absolute bottom-full mb-1 z-10 whitespace-nowrap rounded bg-gray-900 px-2 py-1 text-xs text-white shadow">
                            <div class="font-semibold">{{ $row[$label] }}</div>
                            <div>{{ $fmt($v) }}@if ($detail) · {{ $row[$detail] }} {{ $detailLabel }}@endif</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="flex gap-[2px] mt-1 overflow-hidden text-[10px] text-gray-500">
            @foreach ($rows as $i => $row)
                <div class="flex-1 min-w-0 text-center truncate">{{ $i % $every === 0 ? $row[$label] : '' }}</div>
            @endforeach
        </div>
    @endif
</figure>
