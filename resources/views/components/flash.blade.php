{{-- Success / error flash messages --}}
@if (session('status'))
    <div {{ $attributes->merge(['class' => 'mb-4 rounded-md bg-green-50 p-3 text-sm text-green-800']) }}>{{ session('status') }}</div>
@endif
@if (session('error'))
    <div {{ $attributes->merge(['class' => 'mb-4 rounded-md bg-red-50 p-3 text-sm text-red-800']) }}>{{ session('error') }}</div>
@endif
