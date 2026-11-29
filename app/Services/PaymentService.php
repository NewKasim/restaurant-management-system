<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records payments against invoices. A bill can be paid in parts and by
 * mixed methods (e.g. part cash + part UPI). When every bill of an order is
 * fully paid the order is completed automatically and its table freed.
 */
class PaymentService
{
    public function __construct(protected OrderService $orders, protected CustomerService $customers) {}

    /**
     * @param  array{method:string, amount:float|string, tendered_amount?:float|string|null, reference?:string|null, notes?:string|null}  $data
     */
    public function record(Invoice $invoice, User $user, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $user, $data) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);

            if (! $invoice->isPayable()) {
                throw ValidationException::withMessages(['amount' => "Bill {$invoice->invoice_number} is {$invoice->status->label()}."]);
            }

            $method = PaymentMethod::from($data['method']);
            $amount = round((float) $data['amount'], 2);
            $balance = $invoice->balance();

            if ($amount <= 0 || $amount > $balance) {
                throw ValidationException::withMessages(['amount' => 'Amount must be between 0.01 and balance '.number_format($balance, 2).'.']);
            }

            $tendered = null;
            $change = 0.0;
            if ($method === PaymentMethod::Cash && filled($data['tendered_amount'] ?? null)) {
                $tendered = round((float) $data['tendered_amount'], 2);
                if ($tendered < $amount) {
                    throw ValidationException::withMessages(['tendered_amount' => 'Cash received is less than the amount.']);
                }
                $change = round($tendered - $amount, 2);
            }

            $payment = $invoice->payments()->create([
                'method' => $method,
                'amount' => $amount,
                'tendered_amount' => $tendered,
                'change_amount' => $change,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'received_by' => $user->id,
            ]);

            $this->refreshInvoice($invoice);
            $this->completeOrderIfPaid($invoice->order);

            return $payment;
        });
    }

    /**
     * Cancel a wrong entry. Only while the order is still billed (not completed).
     */
    public function void(Payment $payment, User $user, string $reason): void
    {
        DB::transaction(function () use ($payment, $user, $reason) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            $invoice = $payment->invoice;

            if ($payment->isVoid()) {
                throw ValidationException::withMessages(['payment' => 'Payment is already voided.']);
            }
            if (! $invoice->order->isBilled()) {
                throw ValidationException::withMessages(['payment' => 'Order is already completed. Payment cannot be voided.']);
            }

            $payment->update(['voided_at' => now(), 'voided_by' => $user->id, 'void_reason' => $reason]);
            $this->refreshInvoice($invoice);
        });
    }

    /** Recalculate paid amount + status from valid payments. */
    protected function refreshInvoice(Invoice $invoice): void
    {
        $paid = round((float) $invoice->validPayments()->sum('amount'), 2);
        $fullyPaid = $paid >= (float) $invoice->grand_total;

        $invoice->update([
            'paid_amount' => $paid,
            'status' => $fullyPaid ? InvoiceStatus::Paid : ($paid > 0 ? InvoiceStatus::Partial : InvoiceStatus::Unpaid),
            'paid_at' => $fullyPaid ? now() : null,
        ]);

        $this->customers->syncEarn($invoice);
    }

    protected function completeOrderIfPaid(Order $order): void
    {
        $order->refresh();
        $bills = $order->activeInvoices()->get();

        if ($order->isBilled() && $bills->isNotEmpty() && $bills->every(fn (Invoice $i) => $i->status === InvoiceStatus::Paid)) {
            $this->orders->complete($order);
        }
    }
}
