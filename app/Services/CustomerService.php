<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\LoyaltyType;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\LoyaltyTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Customer lookup by phone + loyalty points.
 *
 * Earn:   when a bill becomes fully Paid -> floor(grand total / 100 x points_per_100)
 * Redeem: on bill generation, as a rupee discount before GST
 * Every change is a loyalty_transactions row; customers.loyalty_points is the running balance.
 */
class CustomerService
{
    public function __construct(protected SettingService $settings) {}

    public function enabled(): bool
    {
        return (bool) $this->settings->get('loyalty_enabled', false);
    }

    public function pointValue(): float
    {
        return (float) $this->settings->get('loyalty_point_value', 1);
    }

    public function minRedeem(): int
    {
        return (int) $this->settings->get('loyalty_min_redeem', 0);
    }

    public function findByPhone(?string $phone): ?Customer
    {
        return $phone ? Customer::where('phone', $phone)->first() : null;
    }

    /**
     * Get the customer for this phone, creating it if new. A blank stored name
     * is filled from $name; an existing name is never overwritten here.
     */
    public function findOrCreate(?string $phone, ?string $name): ?Customer
    {
        if (! $phone) {
            return null;
        }

        $customer = Customer::firstOrCreate(['phone' => $phone], ['name' => $name ?: 'Guest '.substr($phone, -4)]);

        if ($name && str_starts_with($customer->name, 'Guest ') && $customer->name !== $name) {
            $customer->update(['name' => $name]);
        }

        return $customer;
    }

    public function pointsForAmount(float $amount): int
    {
        if (! $this->enabled()) {
            return 0;
        }

        return (int) floor($amount * (float) $this->settings->get('loyalty_points_per_100', 0) / 100);
    }

    /**
     * Highest number of points usable on a bill of this amount (after normal discount).
     */
    public function maxRedeemable(Customer $customer, float $billAmount): int
    {
        if (! $this->enabled() || $this->pointValue() <= 0) {
            return 0;
        }

        $byPercent = (int) floor($billAmount * (float) $this->settings->get('loyalty_max_redeem_percent', 0) / 100 / $this->pointValue());
        $max = min($customer->loyalty_points, $byPercent);

        return $max >= $this->minRedeem() ? $max : 0;
    }

    /**
     * Validate a redemption and return its rupee value.
     */
    public function redemptionValue(?Customer $customer, int $points, float $billAmount): float
    {
        if ($points <= 0) {
            return 0.0;
        }
        if (! $this->enabled()) {
            throw ValidationException::withMessages(['redeem_points' => 'Loyalty program is turned off.']);
        }
        if (! $customer) {
            throw ValidationException::withMessages(['redeem_points' => 'Enter the customer phone number to redeem points.']);
        }
        if ($points < $this->minRedeem()) {
            throw ValidationException::withMessages(['redeem_points' => "Minimum {$this->minRedeem()} points can be redeemed."]);
        }
        if ($points > $customer->loyalty_points) {
            throw ValidationException::withMessages(['redeem_points' => "{$customer->name} has only {$customer->loyalty_points} points."]);
        }
        $max = $this->maxRedeemable($customer, $billAmount);
        if ($points > $max) {
            throw ValidationException::withMessages(['redeem_points' => "Maximum {$max} points can be used on this bill."]);
        }

        return round($points * $this->pointValue(), 2);
    }

    /** Deduct redeemed points for a generated bill. */
    public function redeem(Invoice $invoice, ?User $user): void
    {
        if ($invoice->loyalty_points_redeemed <= 0 || ! $invoice->customer_id) {
            return;
        }

        $this->post($invoice->customer_id, LoyaltyType::Redeem, -$invoice->loyalty_points_redeemed, $invoice->id, "Redeemed on bill {$invoice->invoice_number}", $user?->id);
    }

    /** Give back redeemed points when a bill is voided. */
    public function refundRedeem(Invoice $invoice, ?User $user): void
    {
        if ($invoice->loyalty_points_redeemed <= 0 || ! $invoice->customer_id) {
            return;
        }

        $this->post($invoice->customer_id, LoyaltyType::Reverse, $invoice->loyalty_points_redeemed, $invoice->id, "Bill {$invoice->invoice_number} voided: points returned", $user?->id);
    }

    /**
     * Keep earned points in line with the bill status: earn once when Paid,
     * take back if a payment void makes it unpaid again. Safe to call any time.
     */
    public function syncEarn(Invoice $invoice): void
    {
        if (! $invoice->customer_id) {
            return;
        }

        $earned = (int) LoyaltyTransaction::where('invoice_id', $invoice->id)
            ->where(fn ($q) => $q->where('type', LoyaltyType::Earn)->orWhere(fn ($q) => $q->where('type', LoyaltyType::Reverse)->where('points', '<', 0)))
            ->sum('points');

        if ($invoice->status === InvoiceStatus::Paid && $earned <= 0) {
            $points = $this->pointsForAmount((float) $invoice->grand_total);
            if ($points > 0) {
                $this->post($invoice->customer_id, LoyaltyType::Earn, $points, $invoice->id, "Earned on bill {$invoice->invoice_number}");
            }
        } elseif ($invoice->status !== InvoiceStatus::Paid && $earned > 0) {
            $this->post($invoice->customer_id, LoyaltyType::Reverse, -$earned, $invoice->id, "Payment voided on bill {$invoice->invoice_number}: earned points taken back");
        }
    }

    /** Manual +/- by owner / manager. Balance cannot go below zero. */
    public function adjust(Customer $customer, int $points, string $reason, User $user): LoyaltyTransaction
    {
        return $this->post($customer->id, LoyaltyType::Adjust, $points, null, $reason, $user->id);
    }

    protected function post(int $customerId, LoyaltyType $type, int $points, ?int $invoiceId, ?string $notes, ?int $userId = null): LoyaltyTransaction
    {
        return DB::transaction(function () use ($customerId, $type, $points, $invoiceId, $notes, $userId) {
            $customer = Customer::lockForUpdate()->findOrFail($customerId);
            $balance = $customer->loyalty_points + $points;

            if ($balance < 0 && in_array($type, [LoyaltyType::Redeem, LoyaltyType::Adjust], true)) {
                throw ValidationException::withMessages([
                    $type === LoyaltyType::Redeem ? 'redeem_points' : 'points' => "{$customer->name} has only {$customer->loyalty_points} points.",
                ]);
            }

            // Reverse of earned points never pushes the balance below zero
            // (customer may have already spent them)
            $balance = max(0, $balance);
            $points = $balance - $customer->loyalty_points;

            $customer->update(['loyalty_points' => $balance]);

            return $customer->loyaltyTransactions()->create([
                'type' => $type,
                'points' => $points,
                'balance_after' => $balance,
                'invoice_id' => $invoiceId,
                'notes' => $notes,
                'user_id' => $userId,
            ]);
        });
    }
}
