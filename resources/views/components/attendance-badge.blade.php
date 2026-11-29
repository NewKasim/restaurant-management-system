@props(['record' => null])
@if ($record)
    <span {{ $attributes->merge(['class' => 'px-2 py-0.5 rounded-full text-xs font-semibold '.$record->status->badgeClasses()]) }}>{{ $record->status->label() }}</span>
@else
    <span {{ $attributes->merge(['class' => 'px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-500']) }}>{{ __('Not marked') }}</span>
@endif
