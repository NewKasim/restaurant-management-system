{{-- Restaurant logo from settings; falls back to an initial badge. --}}
@if ($url = setting()->logoUrl())
    <img src="{{ $url }}" alt="{{ setting('restaurant_name') }}" {{ $attributes->merge(['class' => 'object-contain']) }}>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center justify-center rounded-lg bg-indigo-600 text-white font-bold aspect-square']) }}>
        {{ mb_strtoupper(mb_substr(setting('restaurant_name', 'R'), 0, 1)) }}
    </span>
@endif
