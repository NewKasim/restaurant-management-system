@props(['ingredient'])
@php
    $status = $ingredient->stockStatus();
    $classes = ['ok' => 'bg-green-100 text-green-800', 'low' => 'bg-amber-100 text-amber-800', 'out' => 'bg-red-100 text-red-800'][$status];
    $label = ['ok' => 'OK', 'low' => 'Low', 'out' => 'Out'][$status];
@endphp
<span {{ $attributes->merge(['class' => "px-2 py-0.5 rounded-full text-xs font-semibold {$classes}"]) }}>{{ $label }}</span>
