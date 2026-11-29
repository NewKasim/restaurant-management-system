<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sales reports. Every report counts only non-void bills (and non-void payments),
 * dated by bill / payment time in the app timezone (IST).
 * Grouping is done in PHP so results are identical on MySQL and SQLite.
 */
class ReportService
{
    public const PRESETS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'this_week' => 'This week',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'last_30' => 'Last 30 days',
        'custom' => 'Custom',
    ];

    /**
     * Resolve a preset or custom from/to into a date range (max 366 days).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: string}
     */
    public function range(?string $preset, ?string $from, ?string $to): array
    {
        $today = CarbonImmutable::today();
        $parse = fn (?string $d) => rescue(fn () => CarbonImmutable::createFromFormat('!Y-m-d', (string) $d), null, false) ?: null;

        [$start, $end, $key] = match ($preset) {
            'yesterday' => [$today->subDay(), $today->subDay(), 'yesterday'],
            'this_week' => [$today->startOfWeek(), $today, 'this_week'],
            'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth(), 'last_month'],
            'last_30' => [$today->subDays(29), $today, 'last_30'],
            'custom' => [$parse($from) ?? $today, $parse($to) ?? $today, 'custom'],
            'today' => [$today, $today, 'today'],
            default => ($parse($from) || $parse($to))
                ? [$parse($from) ?? $today, $parse($to) ?? $today, 'custom']
                : [$today->startOfMonth(), $today, 'this_month'],
        };

        if ($end->lessThan($start)) {
            [$start, $end] = [$end, $start];
        }
        if ($start->diffInDays($end) > 366) {
            $start = $end->subDays(366);
        }

        return [$start->startOfDay(), $end->endOfDay(), $key];
    }

    /** @return Collection<int, Invoice> */
    public function invoices(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Invoice::query()
            ->where('status', '!=', InvoiceStatus::Void)
            ->whereBetween('created_at', [$from, $to])
            ->with('order:id,type,guests')
            ->get();
    }

    /** @return Collection<int, Payment> */
    public function payments(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Payment::query()
            ->whereNull('voided_at')
            ->whereBetween('created_at', [$from, $to])
            ->get(['id', 'invoice_id', 'method', 'amount', 'created_at']);
    }

    /**
     * Headline numbers for the range.
     *
     * @return array<string, float|int>
     */
    public function summary(Collection $invoices, Collection $payments, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $net = (float) $invoices->sum('grand_total');
        $bills = $invoices->count();
        $voids = Invoice::where('status', InvoiceStatus::Void)->whereBetween('created_at', [$from, $to])->get(['grand_total']);

        return [
            'bills' => $bills,
            'orders' => $invoices->pluck('order_id')->unique()->count(),
            'guests' => (int) $invoices->unique('order_id')->sum(fn ($i) => (int) $i->order?->guests),
            'gross' => round((float) $invoices->sum('subtotal'), 2),
            'discount' => round((float) $invoices->sum('discount_amount'), 2),
            'loyalty' => round((float) $invoices->sum('loyalty_discount'), 2),
            'service' => round((float) $invoices->sum('service_charge_amount'), 2),
            'taxable' => round((float) $invoices->sum('taxable_amount'), 2),
            'cgst' => round((float) $invoices->sum('cgst_amount'), 2),
            'sgst' => round((float) $invoices->sum('sgst_amount'), 2),
            'round_off' => round((float) $invoices->sum('round_off'), 2),
            'net' => round($net, 2),
            'collected' => round((float) $payments->sum('amount'), 2),
            'outstanding' => round((float) $invoices->sum(fn ($i) => max(0, (float) $i->grand_total - (float) $i->paid_amount)), 2),
            'average' => $bills ? round($net / $bills, 2) : 0.0,
            'void_count' => $voids->count(),
            'void_amount' => round((float) $voids->sum('grand_total'), 2),
        ];
    }

    /**
     * One row per day in the range (days without sales included as zero).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function daily(Collection $invoices, Collection $payments, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $inv = $invoices->groupBy(fn ($i) => $i->created_at->toDateString());
        $pay = $payments->groupBy(fn ($p) => $p->created_at->toDateString());

        return collect(CarbonPeriod::create($from->startOfDay(), '1 day', $to->startOfDay()))->map(function ($day) use ($inv, $pay) {
            $key = $day->toDateString();
            $rows = $inv->get($key, collect());

            return [
                'date' => CarbonImmutable::parse($key),
                'bills' => $rows->count(),
                'taxable' => round((float) $rows->sum('taxable_amount'), 2),
                'gst' => round((float) $rows->sum('cgst_amount') + (float) $rows->sum('sgst_amount'), 2),
                'discount' => round((float) $rows->sum('discount_amount') + (float) $rows->sum('loyalty_discount'), 2),
                'net' => round((float) $rows->sum('grand_total'), 2),
                'collected' => round((float) $pay->get($key, collect())->sum('amount'), 2),
            ];
        })->values();
    }

    /**
     * Month-wise totals for an Indian financial year (April to March).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function monthly(int $fyStartYear): Collection
    {
        $from = CarbonImmutable::create($fyStartYear, 4, 1)->startOfDay();
        $to = $from->addYear()->subDay()->endOfDay();

        $inv = $this->invoices($from, $to)->groupBy(fn ($i) => $i->created_at->format('Y-m'));
        $pay = $this->payments($from, $to)->groupBy(fn ($p) => $p->created_at->format('Y-m'));

        return collect(range(0, 11))->map(function ($m) use ($from, $inv, $pay) {
            $month = $from->addMonths($m);
            $rows = $inv->get($month->format('Y-m'), collect());

            return [
                'month' => $month,
                'bills' => $rows->count(),
                'taxable' => round((float) $rows->sum('taxable_amount'), 2),
                'gst' => round((float) $rows->sum('cgst_amount') + (float) $rows->sum('sgst_amount'), 2),
                'net' => round((float) $rows->sum('grand_total'), 2),
                'collected' => round((float) $pay->get($month->format('Y-m'), collect())->sum('amount'), 2),
                'average' => $rows->count() ? round((float) $rows->sum('grand_total') / $rows->count(), 2) : 0.0,
            ];
        });
    }

    /** FY start year for a date: Nov 2026 -> 2026, Feb 2027 -> 2026. */
    public function fyStartYear(CarbonImmutable $date): int
    {
        return $date->month >= 4 ? $date->year : $date->year - 1;
    }

    /**
     * Item-wise sales (bill lines, so discounts are not spread into items).
     *
     * @return Collection<int, object{item_name:string, food_type:string, category:?string, qty:float, amount:float}>
     */
    public function items(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return DB::table('invoice_items')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->leftJoin('order_items', 'order_items.id', '=', 'invoice_items.order_item_id')
            ->leftJoin('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
            ->leftJoin('menu_categories', 'menu_categories.id', '=', 'menu_items.menu_category_id')
            ->where('invoices.status', '!=', InvoiceStatus::Void->value)
            ->whereBetween('invoices.created_at', [$from, $to])
            ->groupBy('invoice_items.item_name', 'invoice_items.food_type', 'menu_categories.name')
            ->selectRaw('invoice_items.item_name, invoice_items.food_type, menu_categories.name as category, SUM(invoice_items.quantity) as qty, SUM(invoice_items.line_total) as amount')
            ->get()
            ->map(function ($row) {
                $row->qty = round((float) $row->qty, 3);
                $row->amount = round((float) $row->amount, 2);

                return $row;
            });
    }

    /**
     * @return Collection<int, array{category:string, qty:float, amount:float, items:int}>
     */
    public function categories(Collection $items): Collection
    {
        return $items->groupBy(fn ($i) => $i->category ?? 'Uncategorised')
            ->map(fn ($rows, $name) => [
                'category' => $name,
                'qty' => round($rows->sum('qty'), 3),
                'amount' => round($rows->sum('amount'), 2),
                'items' => $rows->count(),
            ])
            ->sortByDesc('amount')
            ->values();
    }

    /**
     * Payment method summary + day-wise split.
     *
     * @return array{methods: Collection<int, array<string, mixed>>, days: Collection<int, array<string, mixed>>, total: float}
     */
    public function paymentSummary(Collection $payments, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $total = (float) $payments->sum('amount');

        $methods = collect(PaymentMethod::cases())->map(function (PaymentMethod $method) use ($payments, $total) {
            $rows = $payments->filter(fn ($p) => $p->method === $method);
            $amount = round((float) $rows->sum('amount'), 2);

            return [
                'method' => $method,
                'count' => $rows->count(),
                'amount' => $amount,
                'share' => $total > 0 ? round($amount / $total * 100, 1) : 0.0,
            ];
        });

        $byDay = $payments->groupBy(fn ($p) => $p->created_at->toDateString());
        $days = collect(CarbonPeriod::create($from->startOfDay(), '1 day', $to->startOfDay()))->map(function ($day) use ($byDay) {
            $rows = $byDay->get($day->toDateString(), collect());

            return ['date' => CarbonImmutable::parse($day), 'total' => round((float) $rows->sum('amount'), 2)]
                + collect(PaymentMethod::cases())->mapWithKeys(fn ($m) => [$m->value => round((float) $rows->filter(fn ($p) => $p->method === $m)->sum('amount'), 2)])->all();
        })->values();

        return ['methods' => $methods, 'days' => $days, 'total' => round($total, 2)];
    }

    /**
     * GST summary by tax rate (for GSTR-1 / GSTR-3B) and B2B bills.
     *
     * @return array{rates: Collection<int, array<string, mixed>>, b2b: Collection<int, Invoice>}
     */
    public function gst(Collection $invoices): array
    {
        $rates = $invoices->groupBy(fn ($i) => number_format((float) $i->cgst_rate + (float) $i->sgst_rate, 2))
            ->map(fn ($rows, $rate) => [
                'rate' => (float) $rate,
                'bills' => $rows->count(),
                'taxable' => round((float) $rows->sum('taxable_amount'), 2),
                'cgst' => round((float) $rows->sum('cgst_amount'), 2),
                'sgst' => round((float) $rows->sum('sgst_amount'), 2),
                'total' => round((float) $rows->sum('grand_total'), 2),
            ])
            ->sortBy('rate')
            ->values();

        return [
            'rates' => $rates,
            'b2b' => $invoices->filter(fn ($i) => filled($i->customer_gstin))->sortBy('created_at')->values(),
        ];
    }

    /**
     * Dine-in / takeaway / delivery split.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function orderTypes(Collection $invoices): Collection
    {
        $total = (float) $invoices->sum('grand_total');

        return collect(OrderType::cases())->map(function (OrderType $type) use ($invoices, $total) {
            $rows = $invoices->filter(fn ($i) => $i->order?->type === $type);
            $net = round((float) $rows->sum('grand_total'), 2);

            return [
                'type' => $type,
                'orders' => $rows->pluck('order_id')->unique()->count(),
                'net' => $net,
                'share' => $total > 0 ? round($net / $total * 100, 1) : 0.0,
            ];
        });
    }

    /**
     * Sales by hour of day (peak hours).
     *
     * @return Collection<int, array{hour:int, label:string, bills:int, net:float}>
     */
    public function hourly(Collection $invoices): Collection
    {
        $byHour = $invoices->groupBy(fn ($i) => (int) $i->created_at->format('G'));
        $hours = $byHour->keys();
        if ($hours->isEmpty()) {
            return collect();
        }

        return collect(range($hours->min(), $hours->max()))->map(fn ($h) => [
            'hour' => $h,
            'label' => CarbonImmutable::today()->setTime($h, 0)->format('g A'),
            'bills' => $byHour->get($h, collect())->count(),
            'net' => round((float) $byHour->get($h, collect())->sum('grand_total'), 2),
        ]);
    }
}
