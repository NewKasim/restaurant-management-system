<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\KotStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\TableStatus;
use App\Models\Attendance;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Support\Kot;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Live numbers for the dashboard. Every block is built only when the
 * user is allowed to see it, so a waiter never loads sales figures.
 */
class DashboardService
{
    public function __construct(
        protected ReportService $reports,
        protected KitchenService $kitchen,
    ) {}

    /** @return array<string, mixed> */
    public function build(User $user): array
    {
        $canSales = $user->can('view reports') || $user->can('manage billing');
        $canFloor = $user->can('manage orders') || $user->can('manage tables');
        $canKitchen = $user->can('view kitchen') || $user->can('manage orders');

        return [
            'sales' => $canSales ? $this->sales() : null,
            'paymentSplit' => $canSales ? $this->paymentSplit() : null,
            'hourly' => $user->can('view reports') ? $this->hourly() : null,
            'topItems' => $user->can('view reports') ? $this->topItems() : null,
            'tables' => $canFloor ? $this->tables() : null,
            'orders' => $canFloor ? $this->activeOrders() : null,
            'kitchen' => $canKitchen ? $this->kitchen() : null,
            'staff' => $user->can('manage staff') ? $this->staffOnDuty() : null,
            'updatedAt' => now(),
        ];
    }

    /**
     * Today's sale vs yesterday up to the same time of day.
     *
     * @return array<string, float|int|null>
     */
    public function sales(): array
    {
        $now = CarbonImmutable::now();
        $today = $this->reports->invoices($now->startOfDay(), $now);
        $payments = $this->reports->payments($now->startOfDay(), $now);
        $yesterday = $this->reports->invoices($now->subDay()->startOfDay(), $now->subDay());

        $net = round((float) $today->sum('grand_total'), 2);
        $prev = round((float) $yesterday->sum('grand_total'), 2);

        return [
            'net' => $net,
            'bills' => $today->count(),
            'average' => $today->count() ? round($net / $today->count(), 2) : 0.0,
            'collected' => round((float) $payments->sum('amount'), 2),
            'due' => round((float) $today->sum(fn (Invoice $i) => max(0, (float) $i->grand_total - (float) $i->paid_amount)), 2),
            'yesterday' => $prev,
            // null when there is nothing to compare with (avoids a fake +100%)
            'change' => $prev > 0 ? round(($net - $prev) / $prev * 100, 1) : null,
            'unpaidBills' => Invoice::whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::Partial])->count(),
        ];
    }

    /** @return Collection<int, array{method: PaymentMethod, amount: float, count: int}> */
    public function paymentSplit(): Collection
    {
        $payments = $this->reports->payments(CarbonImmutable::today(), CarbonImmutable::now());

        return collect(PaymentMethod::cases())->map(fn (PaymentMethod $m) => [
            'method' => $m,
            'amount' => round((float) $payments->where('method', $m)->sum('amount'), 2),
            'count' => $payments->where('method', $m)->count(),
        ]);
    }

    /** Sales per hour today, from the first to the current hour. */
    public function hourly(): Collection
    {
        $now = CarbonImmutable::now();
        $byHour = $this->reports->invoices($now->startOfDay(), $now)->groupBy(fn (Invoice $i) => (int) $i->created_at->format('G'));
        $first = $byHour->keys()->min() ?? (int) $now->format('G');

        return collect(range(min($first, (int) $now->format('G')), (int) $now->format('G')))->map(fn (int $h) => [
            'hour' => CarbonImmutable::today()->setTime($h, 0)->format('g A'),
            'net' => round((float) $byHour->get($h, collect())->sum('grand_total'), 2),
            'bills' => $byHour->get($h, collect())->count(),
        ]);
    }

    public function topItems(int $limit = 5): Collection
    {
        return $this->reports->items(CarbonImmutable::today(), CarbonImmutable::now())
            ->sortByDesc('qty')->take($limit)->values();
    }

    /** @return array<string, int> */
    public function tables(): array
    {
        $counts = RestaurantTable::active()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $all = (int) $counts->sum();
        $occupied = (int) $counts->get(TableStatus::Occupied->value, 0);

        return [
            'total' => $all,
            'occupied' => $occupied,
            'free' => (int) $counts->get(TableStatus::Free->value, 0),
            'reserved' => (int) $counts->get(TableStatus::Reserved->value, 0),
            'occupancy' => $all ? (int) round($occupied / $all * 100) : 0,
            'guests' => (int) Order::where('status', OrderStatus::Open)->where('type', OrderType::DineIn)->sum('guests'),
        ];
    }

    /** @return array{list: Collection<int, Order>, count: int, billed: int, byType: Collection<string, int>} */
    public function activeOrders(int $limit = 8): array
    {
        $running = Order::running()->with('restaurantTable')->latest()->get();

        return [
            'count' => $running->count(),
            'billed' => $running->where('status', OrderStatus::Billed)->count(),
            'byType' => collect(OrderType::cases())->mapWithKeys(fn (OrderType $t) => [$t->value => $running->where('type', $t)->count()]),
            'value' => round((float) $running->sum('subtotal'), 2),
            'list' => $running->take($limit),
        ];
    }

    /** @return array<string, mixed> */
    public function kitchen(): array
    {
        $delay = (int) setting('kitchen_delay_minutes', 15);
        $tickets = $this->kitchen->tickets();

        return [
            'pending' => $tickets->filter(fn (Kot $k) => $k->status() === KotStatus::Pending)->count(),
            'preparing' => $tickets->filter(fn (Kot $k) => $k->status() === KotStatus::Preparing)->count(),
            'ready' => $tickets->filter(fn (Kot $k) => $k->status() === KotStatus::Ready)->values(),
            'delayed' => $tickets->filter(fn (Kot $k) => $k->status() !== KotStatus::Ready && $k->ageMinutes() >= $delay)->count(),
            'delay' => $delay,
        ];
    }

    /** @return array{present: int, total: int} */
    public function staffOnDuty(): array
    {
        return [
            'present' => Attendance::whereDate('date', today())->whereNotNull('clock_in')->whereNull('clock_out')->count(),
            'total' => User::where('is_active', true)->count(),
        ];
    }
}
