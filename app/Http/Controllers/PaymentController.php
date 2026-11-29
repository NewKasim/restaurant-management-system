<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Requests\Payment\VoidPaymentRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\UpiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(protected PaymentService $payments, protected UpiService $upi) {}

    /** Payments register + method-wise summary for the chosen day. */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Payment::class);

        $date = $request->date('date') ?? today();
        $method = $request->input('method');

        $base = Payment::query()->whereDate('created_at', $date);

        $summary = (clone $base)->valid()
            ->selectRaw('method, count(*) as count, sum(amount) as total')
            ->groupBy('method')
            ->get()
            ->keyBy(fn ($row) => $row->method->value);

        $payments = $base->with(['invoice.order', 'receiver'])
            ->when($method, fn ($q, $m) => $q->where('method', $m))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('payments.index', [
            'payments' => $payments,
            'summary' => $summary,
            'date' => $date,
            'method' => $method,
            'methods' => PaymentMethod::cases(),
        ]);
    }

    /** Pay screen for one bill: Cash / UPI QR / Card. */
    public function create(Invoice $invoice): View
    {
        Gate::authorize('create', [Payment::class, $invoice]);

        $invoice->load(['order.restaurantTable', 'validPayments.receiver']);
        $balance = $invoice->balance();
        $link = $this->upi->link($balance, 'Bill '.$invoice->invoice_number, $invoice->invoice_number);

        return view('payments.create', [
            'invoice' => $invoice,
            'balance' => $balance,
            'upiLink' => $link,
            'upiQr' => $link ? $this->upi->qrSvg($link) : null,
            'methods' => PaymentMethod::cases(),
        ]);
    }

    /** QR for a custom (partial) amount, fetched by the pay screen. */
    public function upiQr(Request $request, Invoice $invoice): Response
    {
        Gate::authorize('create', [Payment::class, $invoice]);

        $amount = min(max((float) $request->input('amount'), 0.01), $invoice->balance());
        $link = $this->upi->link($amount, 'Bill '.$invoice->invoice_number, $invoice->invoice_number);
        abort_unless($link, 404);

        return response($this->upi->qrSvg($link), 200, ['Content-Type' => 'image/svg+xml']);
    }

    public function store(StorePaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        $payment = $this->payments->record($invoice, $request->user(), $request->validated());
        $invoice->refresh();
        $order = $invoice->order->refresh();

        $message = "{$payment->method->label()} ".setting('currency_symbol').number_format($payment->amount, 2).' received for '.$invoice->invoice_number.'.';
        if ((float) $payment->change_amount > 0) {
            $message .= ' Return change: '.setting('currency_symbol').number_format($payment->change_amount, 2).'.';
        }
        if ($order->status->value === 'completed') {
            $message .= ' Order completed'.($order->restaurant_table_id ? ', table is free now.' : '.');
        }

        // Partly paid: stay on pay screen for the rest
        return $invoice->isPayable()
            ? redirect()->route('payments.create', $invoice)->with('status', $message)
            : redirect()->route('orders.show', $order)->with('status', $message);
    }

    public function void(VoidPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->payments->void($payment, $request->user(), $request->validated('void_reason'));

        return back()->with('status', 'Payment voided.');
    }
}
