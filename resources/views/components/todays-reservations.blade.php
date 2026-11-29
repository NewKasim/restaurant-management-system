{{-- Upcoming bookings for today (dashboard). --}}
@can('viewAny', App\Models\Reservation::class)
    @php
        $grace = (int) setting('reservation_grace_minutes', 20);
        $todayBookings = App\Models\Reservation::booked()->onDate(today())->with('restaurantTable')->orderBy('reserved_at')->limit(6)->get();
    @endphp
    <div {{ $attributes->merge(['class' => 'bg-white shadow-sm sm:rounded-lg p-4']) }}>
        <div class="flex items-center justify-between mb-2">
            <h3 class="font-semibold text-gray-800">📅 {{ __("Today's reservations") }}</h3>
            <div class="flex gap-3 text-sm">
                <a href="{{ route('reservations.create') }}" class="text-indigo-700">+ {{ __('Book') }}</a>
                <a href="{{ route('reservations.index') }}" class="text-gray-600">{{ __('View all') }}</a>
            </div>
        </div>
        @forelse ($todayBookings as $r)
            <div class="flex items-center justify-between gap-2 py-1.5 border-t text-sm">
                <div>
                    <span class="font-semibold">{{ $r->reserved_at->format('h:i A') }}</span>
                    · {{ $r->customer_name }} · 👥 {{ $r->guests }}
                    · {{ $r->restaurantTable ? $r->restaurantTable->number : __('no table') }}
                    @if ($r->occasion) {{ $r->occasion->icon() }} @endif
                    @if ($r->isLate($grace)) <span class="text-xs font-semibold text-red-600">{{ __('late') }}</span> @endif
                </div>
                @can('seat', $r)
                    <a href="{{ route('reservations.seat', $r) }}" class="px-2 py-1 rounded bg-green-600 text-white text-xs font-semibold">{{ __('Seat') }}</a>
                @endcan
            </div>
        @empty
            <p class="text-sm text-gray-500">{{ __('No more bookings today.') }}</p>
        @endforelse
    </div>
@endcan
