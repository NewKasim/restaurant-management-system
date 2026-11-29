<?php

namespace App\Http\Controllers;

use App\Enums\ReservationOccasion;
use App\Enums\ReservationStatus;
use App\Http\Requests\Reservation\CancelReservationRequest;
use App\Http\Requests\Reservation\ReservationRequest;
use App\Models\Reservation;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(protected ReservationService $reservations) {}

    /**
     * Day view: bookings for a date grouped by hour, with counts.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Reservation::class);

        $this->reservations->syncTableStatuses();

        $date = rescue(fn () => CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->input('date')), null, false) ?: CarbonImmutable::today();
        $status = ReservationStatus::tryFrom((string) $request->input('status'));
        $search = trim((string) $request->input('search'));

        $all = Reservation::onDate($date)->with(['restaurantTable', 'order', 'customer'])->orderBy('reserved_at')->get();

        $list = $all
            ->when($status, fn ($c) => $c->where('status', $status))
            ->when($search !== '', fn ($c) => $c->filter(fn (Reservation $r) => str_contains(strtolower($r->customer_name), strtolower($search)) || str_contains($r->customer_phone, $search) || str_contains($r->reservation_number, strtoupper($search))));

        return view('reservations.index', [
            'date' => $date,
            'groups' => $list->groupBy(fn (Reservation $r) => $r->reserved_at->format('h A')),
            'counts' => collect(ReservationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $all->where('status', $s)->count()]),
            'guests' => $all->whereIn('status', [ReservationStatus::Booked, ReservationStatus::Seated])->sum('guests'),
            'filters' => ['status' => $status?->value, 'search' => $search],
            'statuses' => ReservationStatus::cases(),
            'grace' => $this->reservations->graceMinutes(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Reservation::class);

        $date = $request->input('date', today()->toDateString());
        $reservation = new Reservation([
            'reserved_at' => CarbonImmutable::parse($date)->setTime(20, 0),
            'guests' => 2,
            'duration_minutes' => $this->reservations->defaultDuration(),
            'customer_phone' => $request->input('phone'),
            'restaurant_table_id' => $request->integer('table') ?: null,
        ]);

        return $this->form($reservation);
    }

    public function store(ReservationRequest $request): RedirectResponse
    {
        $reservation = $this->reservations->book($request->validated(), $request->user());

        return redirect()->route('reservations.index', ['date' => $reservation->reserved_at->toDateString()])
            ->with('status', "Booked {$reservation->reservation_number}: {$reservation->customer_name}, {$reservation->guests} guests at {$reservation->reserved_at->format('d M, h:i A')}".($reservation->restaurantTable ? ", table {$reservation->restaurantTable->number}." : '. Assign a table later.'));
    }

    public function show(Reservation $reservation): RedirectResponse
    {
        return redirect()->route('reservations.edit', $reservation);
    }

    public function edit(Reservation $reservation): View
    {
        Gate::authorize('viewAny', Reservation::class);

        return $this->form($reservation);
    }

    public function update(ReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        $reservation = $this->reservations->update($reservation, $request->validated());

        return redirect()->route('reservations.index', ['date' => $reservation->reserved_at->toDateString()])
            ->with('status', "{$reservation->reservation_number} updated.");
    }

    public function cancel(CancelReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        $this->reservations->cancel($reservation, $request->validated('cancel_reason'));

        return back()->with('status', "{$reservation->reservation_number} cancelled.");
    }

    public function noShow(Reservation $reservation): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        $this->reservations->noShow($reservation);

        return back()->with('status', "{$reservation->reservation_number} marked as no show.");
    }

    /** Open the order screen for this booking (table + customer pre-filled). */
    public function seat(Reservation $reservation): RedirectResponse
    {
        Gate::authorize('seat', $reservation);

        return redirect()->route('orders.create', ['type' => 'dine_in', 'reservation' => $reservation->id]);
    }

    /** JSON: tables with availability for the chosen slot (used by the booking form). */
    public function availability(Request $request): JsonResponse
    {
        Gate::authorize('create', Reservation::class);

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:50'],
            'duration_minutes' => ['nullable', 'integer', 'min:30', 'max:480'],
            'ignore' => ['nullable', 'integer'],
        ]);

        $tables = $this->reservations->tablesForSlot(
            CarbonImmutable::parse($validated['date'].' '.$validated['time']),
            (int) ($validated['duration_minutes'] ?? $this->reservations->defaultDuration()),
            (int) ($validated['guests'] ?? 1),
            $validated['ignore'] ?? null,
        );

        return response()->json(['tables' => $tables->map(fn ($row) => [
            'id' => $row['table']->id,
            'label' => $row['table']->number.' ('.$row['table']->capacity.' seats'.($row['table']->area ? ', '.$row['table']->area : '').')',
            'available' => $row['available'],
            'reason' => $row['reason'],
        ])->values()]);
    }

    protected function form(Reservation $reservation): View
    {
        return view('reservations.form', [
            'reservation' => $reservation,
            'occasions' => ReservationOccasion::cases(),
            'tables' => $this->reservations->tablesForSlot(
                $reservation->reserved_at,
                $reservation->duration_minutes,
                $reservation->guests,
                $reservation->id,
            ),
        ]);
    }
}
