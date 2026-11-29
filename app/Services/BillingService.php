<?php

namespace App\Services;

use App\Enums\DiscountType;
use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * GST billing for an order.
 *
 * Per bill:  subtotal - discount + service charge = taxable
 *            CGST = taxable x (GST/2)%,  SGST = taxable x (GST/2)%
 *            grand total = round(taxable + CGST + SGST)  (difference = round off)
 */
class BillingService
{
    public function __construct(protected SettingService $settings, protected CustomerService $customers) {}

    /**
     * Calculate bills without saving (used for preview and for generate()).
     *
     * @param  array{
     *     discount_type?: string|null, discount_value?: float|int|string|null,
     *     apply_service_charge?: bool, split_mode?: string, split_count?: int,
     *     item_splits?: array<int|string, int|string>
     * }  $options
     * @return array<int, array<string, mixed>> one entry per bill
     */
    public function calculate(Order $order, array $options): array
    {
        $items = $order->activeItems()->orderBy('id')->get();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['order' => 'Order has no items to bill.']);
        }

        $groups = $this->splitLines($items, $options);
        $orderSubtotal = round($items->sum(fn ($i) => (float) $i->line_total), 2);

        $discountType = DiscountType::tryFrom((string) ($options['discount_type'] ?? ''));
        $discountValue = (float) ($options['discount_value'] ?? 0);
        if (! $discountType || $discountValue <= 0) {
            $discountType = null;
            $discountValue = 0.0;
        }
        if ($discountType === DiscountType::Percent && $discountValue > 100) {
            throw ValidationException::withMessages(['discount_value' => 'Discount cannot be more than 100%.']);
        }
        if ($discountType === DiscountType::Flat && $discountValue > $orderSubtotal) {
            throw ValidationException::withMessages(['discount_value' => 'Discount cannot be more than the bill amount.']);
        }

        // Loyalty redemption: only on a single (non split) bill, as a rupee discount before GST
        $redeemPoints = (int) ($options['redeem_points'] ?? 0);
        $loyaltyDiscount = 0.0;
        if ($redeemPoints > 0) {
            if (($options['split_mode'] ?? 'none') !== 'none') {
                throw ValidationException::withMessages(['redeem_points' => 'Points can be redeemed only when the bill is not split.']);
            }
            $customer = $this->customers->findByPhone($options['customer_phone'] ?? null) ?? $order->customer;
            $afterDiscount = $orderSubtotal - match ($discountType) {
                DiscountType::Percent => round($orderSubtotal * $discountValue / 100, 2),
                DiscountType::Flat => $discountValue,
                null => 0.0,
            };
            $loyaltyDiscount = $this->customers->redemptionValue($customer, $redeemPoints, $afterDiscount);
        }

        $serviceRate = ($options['apply_service_charge'] ?? false) ? (float) $this->settings->get('service_charge_rate', 0) : 0.0;
        $cgstRate = $this->settings->cgstRate();
        $sgstRate = $this->settings->sgstRate();

        $bills = [];
        $flatLeft = $discountValue;
        $count = count($groups);

        foreach (array_values($groups) as $index => $lines) {
            $subtotal = round(array_sum(array_column($lines, 'line_total')), 2);
            $isLast = $index === $count - 1;

            $discount = match ($discountType) {
                DiscountType::Percent => round($subtotal * $discountValue / 100, 2),
                // flat discount shared in proportion to each bill; last bill takes the paisa remainder
                DiscountType::Flat => $isLast ? round($flatLeft, 2) : round($discountValue * $subtotal / $orderSubtotal, 2),
                null => 0.0,
            };
            $discount = min($discount, $subtotal);
            $flatLeft -= $discount;

            $loyalty = $count === 1 ? min($loyaltyDiscount, $subtotal - $discount) : 0.0;

            $service = round(($subtotal - $discount - $loyalty) * $serviceRate / 100, 2);
            $taxable = round($subtotal - $discount - $loyalty + $service, 2);
            $cgst = round($taxable * $cgstRate / 100, 2);
            $sgst = round($taxable * $sgstRate / 100, 2);
            $total = round($taxable + $cgst + $sgst, 2);
            $grand = round($total);

            $bills[] = [
                'split_no' => $index + 1,
                'split_count' => $count,
                'lines' => $lines,
                'subtotal' => $subtotal,
                'discount_type' => $discountType?->value,
                'discount_value' => $discountValue,
                'discount_amount' => $discount,
                'loyalty_points_redeemed' => $loyalty > 0 ? $redeemPoints : 0,
                'loyalty_discount' => $loyalty,
                'service_charge_rate' => $serviceRate,
                'service_charge_amount' => $service,
                'taxable_amount' => $taxable,
                'cgst_rate' => $cgstRate,
                'cgst_amount' => $cgst,
                'sgst_rate' => $sgstRate,
                'sgst_amount' => $sgst,
                'round_off' => round($grand - $total, 2),
                'grand_total' => $grand,
            ];
        }

        return $bills;
    }

    /**
     * Save the bill(s), lock the order as "billed".
     *
     * @param  array<string, mixed>  $options  see calculate() + customer_name/phone/gstin
     * @return Collection<int, Invoice>
     */
    public function generate(Order $order, User $user, array $options): Collection
    {
        return DB::transaction(function () use ($order, $user, $options) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if (! $order->isOpen()) {
                throw ValidationException::withMessages(['order' => "Order is {$order->status->value}. Void the current bill to bill again."]);
            }

            $bills = $this->calculate($order, $options);

            // Link the bill to a customer (created on first visit) for history + loyalty
            $customer = $this->customers->findOrCreate(
                $options['customer_phone'] ?? $order->customer_phone,
                $options['customer_name'] ?? $order->customer_name,
            ) ?? $order->customer;
            if ($customer && $order->customer_id !== $customer->id) {
                $order->customer_id = $customer->id;
            }
            $fy = $this->financialYear(now());
            $seller = $this->sellerSnapshot();
            $invoices = collect();

            foreach ($bills as $bill) {
                $sequence = $this->nextSequence($fy);

                $invoice = Invoice::create([
                    ...collect($bill)->except('lines')->all(),
                    'invoice_number' => $this->formatNumber($fy, $sequence),
                    'financial_year' => $fy,
                    'sequence' => $sequence,
                    'order_id' => $order->id,
                    'status' => InvoiceStatus::Unpaid,
                    'seller' => $seller,
                    'customer_name' => $options['customer_name'] ?? $order->customer_name,
                    'customer_phone' => $options['customer_phone'] ?? $order->customer_phone,
                    'customer_gstin' => $options['customer_gstin'] ?? null,
                    'customer_id' => $customer?->id,
                    'created_by' => $user->id,
                ]);

                $invoice->items()->createMany($bill['lines']);
                $this->customers->redeem($invoice, $user);
                $invoices->push($invoice);
            }

            $order->status = OrderStatus::Billed;
            $order->save();

            return $invoices;
        });
    }

    /**
     * Cancel the current (unpaid) bill(s) so the order can be edited and billed again.
     */
    public function void(Order $order, User $user, string $reason): void
    {
        DB::transaction(function () use ($order, $user, $reason) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $invoices = $order->activeInvoices()->get();

            if (! $order->isBilled() || $invoices->isEmpty()) {
                throw ValidationException::withMessages(['order' => 'There is no active bill to void.']);
            }
            if ($invoices->contains(fn (Invoice $i) => (float) $i->paid_amount > 0)) {
                throw ValidationException::withMessages(['order' => 'Payment already received on this bill. Void the payments first.']);
            }

            Invoice::whereIn('id', $invoices->pluck('id'))->update([
                'status' => InvoiceStatus::Void,
                'voided_at' => now(),
                'voided_by' => $user->id,
                'void_reason' => $reason,
            ]);

            foreach ($invoices as $invoice) {
                $this->customers->refundRedeem($invoice, $user);
            }

            $order->update(['status' => OrderStatus::Open]);
        });
    }

    /**
     * Turn order items into bill line groups according to split mode.
     *
     * @param  Collection<int, OrderItem>  $items
     * @return array<int, array<int, array<string, mixed>>>
     */
    protected function splitLines(Collection $items, array $options): array
    {
        $mode = $options['split_mode'] ?? 'none';
        $line = fn (OrderItem $i, float $qty, float $total) => [
            'order_item_id' => $i->id,
            'item_name' => $i->item_name,
            'food_type' => $i->food_type->value,
            'quantity' => round($qty, 3),
            'unit_price' => (float) $i->unit_price,
            'line_total' => round($total, 2),
        ];

        if ($mode === 'equal') {
            $n = max(2, min(20, (int) ($options['split_count'] ?? 2)));
            $groups = array_fill(1, $n, []);

            foreach ($items as $item) {
                $share = floor((float) $item->line_total / $n * 100) / 100; // round down, last share takes remainder
                for ($k = 1; $k <= $n; $k++) {
                    $total = $k === $n ? (float) $item->line_total - $share * ($n - 1) : $share;
                    $groups[$k][] = $line($item, $item->quantity / $n, $total);
                }
            }

            return $groups;
        }

        if ($mode === 'items') {
            $assign = $options['item_splits'] ?? [];
            $groups = [];

            foreach ($items as $item) {
                $billNo = (int) ($assign[$item->id] ?? 0);
                if ($billNo < 1) {
                    throw ValidationException::withMessages(['item_splits' => "Choose a bill for {$item->item_name}."]);
                }
                $groups[$billNo][] = $line($item, $item->quantity, (float) $item->line_total);
            }

            ksort($groups);
            if (array_keys($groups) !== range(1, count($groups))) {
                throw ValidationException::withMessages(['item_splits' => 'Every bill must have at least one item (no empty bill in between).']);
            }
            if (count($groups) < 2) {
                throw ValidationException::withMessages(['item_splits' => 'Assign items to at least 2 bills, or choose "No split".']);
            }

            return $groups;
        }

        return [1 => $items->map(fn ($i) => $line($i, $i->quantity, (float) $i->line_total))->all()];
    }

    /** Indian FY (April-March): 29 Nov 2026 -> "2627". */
    public function financialYear(Carbon $date): string
    {
        $start = $date->month >= 4 ? $date->year : $date->year - 1;

        return substr((string) $start, -2).substr((string) ($start + 1), -2);
    }

    protected function nextSequence(string $fy): int
    {
        return (int) Invoice::where('financial_year', $fy)->lockForUpdate()->max('sequence') + 1;
    }

    /** PREFIX/FY/0001 — GST allows max 16 chars, so prefix is cut to 5. */
    protected function formatNumber(string $fy, int $sequence): string
    {
        $prefix = strtoupper(substr((string) $this->settings->get('invoice_prefix', 'INV'), 0, 5));

        return $prefix.'/'.$fy.'/'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /** @return array<string, mixed> */
    protected function sellerSnapshot(): array
    {
        $s = $this->settings;

        return [
            'name' => $s->get('restaurant_name'),
            'tagline' => $s->get('tagline'),
            'address' => collect([$s->get('address'), $s->get('city'), $s->get('state'), $s->get('pincode')])->filter()->join(', '),
            'state' => $s->get('state'),
            'phone' => $s->get('phone'),
            'email' => $s->get('email'),
            'gstin' => $s->get('gstin'),
            'fssai_number' => $s->get('fssai_number'),
            'logo_path' => $s->get('logo_path'),
            'currency_symbol' => $s->get('currency_symbol', '₹'),
            'footer' => $s->get('invoice_footer'),
        ];
    }
}
