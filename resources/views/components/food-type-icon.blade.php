@props(['type'])

{{-- Indian food mark: square border with a dot (green = veg, red = non-veg, yellow = egg) --}}
@php
    $type = $type instanceof \App\Enums\FoodType ? $type : \App\Enums\FoodType::from($type);
    $classes = [
        'green' => 'border-green-600 bg-green-600',
        'red' => 'border-red-600 bg-red-600',
        'yellow' => 'border-yellow-500 bg-yellow-500',
    ][$type->color()];
    [$border, $dot] = explode(' ', $classes);
@endphp

<span title="{{ $type->label() }}" {{ $attributes->merge(['class' => "inline-flex h-4 w-4 shrink-0 items-center justify-center border-2 {$border} bg-white"]) }}>
    <span class="h-2 w-2 rounded-full {{ $dot }}"></span>
</span>
