<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Enums\TableStatus;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Table bookings: clash check, table status sync, seating (links the dine-in order).
 */
class ReservationService
{
    /** Longest booking we look back for when checking overlaps. */
    protected const MAX_DURATION_MINUTES = 12 * 60;

    public function __construct(protected SettingService $settings, protected CustomerService $customers) {}

    public function defaultDuration(): int
    {
        return (int) $this->settings->get('reservation_duration_minutes', 90);
    }

    public function holdMinutes(): int
    {
        return (int) $this->settings->get('reservation_hold_minutes', 60);
    }

    public function graceMinutes(): int
    {
        return (int) $this->settings->get('reservation_grace_minutes', 20);
    }

    /**
     * @param  array{customer_name:string, customer_phone:string, guests:int, reserved_at:string, duration_minutes?:int|null, restaurant_table_id?:int|null, occasion?:string|null, notes?:string|null}  $data
     */
    public function book(array $data, User $user): Reservation
    {
        return DB::transaction(function () use ($data, $user) {
            $at = CarbonImmutable::parse($data['reserved_at']);
            $duration = (int) ($data['duration_minutes'] ?? 0) ?: $this->defaultDuration();

            $this->validateSlot($at, true);
            $table = $this->checkTable($data['restaurant_table_id'] ?? null, $at, $duration, (int) $data['guests']);

            $reservation = Reservation::create([
                'reservation_number' => $this->nextNumber($at),
                'customer_id' => $this->customers->findOrCreate($data['customer_phone'], $data['customer_name'])?->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'guests' => $data['guests'],
                'reserved_at' => $at,
                'duration_minutes' => $duration,
                'restaurant_table_id' => $table?->id,
                'status' => ReservationStatus::Booked,
                'occasion' => $data['occasion'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $this->syncTableStatuses();

            return $reservation;
        });
    }

    public function update(Reservation $reservation, array $data): Reservation
    {
        return DB::transaction(function () use ($reservation, $data) {
            $reservation = Reservation::lockForUpdate()->findOrFail($reservation->id);
            $this->ensureBooked($reservation);

            $at = CarbonImmutable::parse($data['reserved_at']);
            $duration = (int) ($data['duration_minutes'] ?? 0) ?: $reservation->duration_minutes;
            $oldTableId = $reservation->restaurant_table_id;

            // Past time allowed only if unchanged (e.g. editing notes of a late booking)
            $this->validateSlot($at, ! $at->equalTo($reservation->reserved_at));
            $table = $this->checkTable($data['restaurant_table_id'] ?? null, $at, $duration, (int) $data['guests'], $reservation->id);

            $reservation->update([
                'customer_id' => $this->customers->findOrCreate($data['customer_phone'], $data['customer_name'])?->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'guests' => $data['guests'],
                'reserved_at' => $at,
                'duration_minutes' => $duration,
                'restaurant_table_id' => $table?->id,
                'occasion' => $data['occasion'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($oldTableId && $oldTableId !== $table?->id) {
                $this->releaseTable($oldTableId);
            }
            $this->syncTableStatuses();

            return $reservation;
        });
    }

    public function cancel(Reservation $reservation, string $reason): void
    {
        $this->close($reservation, ReservationStatus::Cancelled, $reason);
    }

    public function noShow(Reservation $reservation): void
    {
        $this->close($reservation, ReservationStatus::NoShow, null);
    }

    /** Called when the dine-in order for this booking is placed. */
    public function markSeated(Reservation $reservation, Order $order): void
    {
        $this->ensureBooked($reservation);

        $reservation->update([
            'status' => ReservationStatus::Seated,
            'seated_at' => now(),
            'order_id' => $order->id,
            'restaurant_table_id' => $order->restaurant_table_id,
        ]);
    }

    /**
     * Every active table with availability for a slot.
     *
     * @return Collection<int, array{table: RestaurantTable, available: bool, reason: ?string}>
     */
    public function tablesForSlot(CarbonInterface $at, int $duration, int $guests, ?int $ignoreId = null): Collection
    {
        $at = CarbonImmutable::parse($at);
        $end = $at->addMinutes($duration);
        $clashes = $this->clashing($at, $end, null, $ignoreId)->groupBy('restaurant_table_id');

        return RestaurantTable::active()->ordered()->get()->map(function (RestaurantTable $table) use ($clashes, $guests) {
            $clash = $clashes->get($table->id)?->first();
            $reason = match (true) {
                $clash !== null => 'Booked '.$clash->reserved_at->format('h:i A').' – '.$clash->endsAt()->format('h:i A'),
                $guests > $table->capacity => "Only {$table->capacity} seats",
                default => null,
            };

            return ['table' => $table, 'available' => $reason === null, 'reason' => $reason];
        });
    }

    /**
     * Free tables with a booking starting within the hold window (or a late,
     * still-waiting booking) become "Reserved". Safe to run any time.
     */
    public function syncTableStatuses(): void
    {
        $now = CarbonImmutable::now();

        $tableIds = Reservation::booked()
            ->whereNotNull('restaurant_table_id')
            ->whereBetween('reserved_at', [$now->subMinutes(self::MAX_DURATION_MINUTES), $now->addMinutes($this->holdMinutes())])
            ->get()
            ->filter(fn (Reservation $r) => $r->endsAt()->isFuture())
            ->pluck('restaurant_table_id')
            ->unique();

        if ($tableIds->isNotEmpty()) {
            RestaurantTable::whereIn('id', $tableIds)
                ->where('status', TableStatus::Free)
                ->get()
                ->each(fn (RestaurantTable $t) => $t->update(['status' => TableStatus::Reserved]));
        }
    }

    /**
     * Upcoming booked reservations today, keyed by table id (first one per table).
     *
     * @return Collection<int, Reservation>
     */
    public function nextByTable(): Collection
    {
        return Reservation::booked()
            ->whereNotNull('restaurant_table_id')
            ->whereBetween('reserved_at', [now()->subMinutes(self::MAX_DURATION_MINUTES), now()->endOfDay()])
            ->orderBy('reserved_at')
            ->get()
            ->filter(fn (Reservation $r) => $r->endsAt()->isFuture())
            ->unique('restaurant_table_id')
            ->keyBy('restaurant_table_id');
    }

    protected function close(Reservation $reservation, ReservationStatus $status, ?string $reason): void
    {
        DB::transaction(function () use ($reservation, $status, $reason) {
            $reservation = Reservation::lockForUpdate()->findOrFail($reservation->id);
            $this->ensureBooked($reservation);

            $reservation->update(['status' => $status, 'cancelled_at' => now(), 'cancel_reason' => $reason]);

            if ($reservation->restaurant_table_id) {
                $this->releaseTable($reservation->restaurant_table_id);
            }
        });
    }

    /** Reserved table goes back to Free if nothing else holds it. */
    protected function releaseTable(int $tableId): void
    {
        $table = RestaurantTable::find($tableId);
        if (! $table || $table->status !== TableStatus::Reserved || $table->openOrder()->exists()) {
            return;
        }

        $now = CarbonImmutable::now();
        $stillHeld = Reservation::booked()
            ->where('restaurant_table_id', $tableId)
            ->whereBetween('reserved_at', [$now->subMinutes(self::MAX_DURATION_MINUTES), $now->addMinutes($this->holdMinutes())])
            ->get()
            ->contains(fn (Reservation $r) => $r->endsAt()->isFuture());

        if (! $stillHeld) {
            $table->update(['status' => TableStatus::Free]);
        }
    }

    protected function ensureBooked(Reservation $reservation): void
    {
        if (! $reservation->isBooked()) {
            throw ValidationException::withMessages(['reservation' => "Reservation is already {$reservation->status->label()}."]);
        }
    }

    protected function validateSlot(CarbonImmutable $at, bool $mustBeFuture): void
    {
        if ($mustBeFuture && $at->lessThan(now()->subMinutes(5))) {
            throw ValidationException::withMessages(['reserved_at' => 'Reservation time cannot be in the past.']);
        }

        $open = $at->setTimeFromTimeString((string) $this->settings->get('reservation_open_time', '00:00'));
        $close = $at->setTimeFromTimeString((string) $this->settings->get('reservation_close_time', '23:59'));
        if ($at->lessThan($open) || $at->greaterThan($close)) {
            throw ValidationException::withMessages([
                'reserved_at' => 'Bookings are taken between '.$open->format('h:i A').' and '.$close->format('h:i A').'.',
            ]);
        }
    }

    protected function checkTable(?int $tableId, CarbonImmutable $at, int $duration, int $guests, ?int $ignoreId = null): ?RestaurantTable
    {
        if (! $tableId) {
            return null;
        }

        $table = RestaurantTable::lockForUpdate()->findOrFail($tableId);
        if (! $table->is_active) {
            throw ValidationException::withMessages(['restaurant_table_id' => "Table {$table->number} is inactive."]);
        }
        if ($guests > $table->capacity) {
            throw ValidationException::withMessages(['restaurant_table_id' => "Table {$table->number} has only {$table->capacity} seats for {$guests} guests."]);
        }

        $clash = $this->clashing($at, $at->addMinutes($duration), $table->id, $ignoreId)->first();
        if ($clash) {
            throw ValidationException::withMessages([
                'restaurant_table_id' => "Table {$table->number} is already booked for {$clash->customer_name} at {$clash->reserved_at->format('h:i A')} (till {$clash->endsAt()->format('h:i A')}).",
            ]);
        }

        return $table;
    }

    /**
     * Booked reservations overlapping [start, end). Overlap end is checked in
     * PHP so the query works the same on MySQL and SQLite.
     *
     * @return Collection<int, Reservation>
     */
    protected function clashing(CarbonInterface $start, CarbonInterface $end, ?int $tableId, ?int $ignoreId): Collection
    {
        return Reservation::booked()
            ->whereNotNull('restaurant_table_id')
            ->when($tableId, fn ($q) => $q->where('restaurant_table_id', $tableId))
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('reserved_at', '<', $end)
            ->where('reserved_at', '>', CarbonImmutable::parse($start)->subMinutes(self::MAX_DURATION_MINUTES))
            ->orderBy('reserved_at')
            ->get()
            ->filter(fn (Reservation $r) => $r->endsAt()->greaterThan($start))
            ->values();
    }

    /** RSV-261129-01 (per arrival date). */
    protected function nextNumber(CarbonImmutable $at): string
    {
        $prefix = 'RSV-'.$at->format('ymd').'-';
        $last = Reservation::where('reservation_number', 'like', $prefix.'%')->lockForUpdate()->max('reservation_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
    }
}
