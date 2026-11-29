@props(['user'])

@php
    $colors = [
        'owner' => 'bg-purple-100 text-purple-800',
        'manager' => 'bg-blue-100 text-blue-800',
        'waiter' => 'bg-green-100 text-green-800',
        'kitchen' => 'bg-orange-100 text-orange-800',
        'cashier' => 'bg-yellow-100 text-yellow-800',
    ];
    $role = $user->getRoleNames()->first();
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold '.($colors[$role] ?? 'bg-gray-100 text-gray-800')]) }}>
    {{ $user->roleLabel() }}
</span>
