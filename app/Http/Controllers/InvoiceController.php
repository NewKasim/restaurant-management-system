<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Http\Requests\Billing\GenerateBillRequest;
use App\Http\Requests\Billing\VoidBillRequest;
use App\Models\Invoice;
use App\Models\Order;
use App\Services\BillingService;
use App\Services\CustomerService;
use App\Support\AmountInWords;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(protected BillingService $billing, protected CustomerService $customers) {}

    /** Invoice register with filters. */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Invoice::class);

        $filters = $request->only(['status', 'date', 'search']);

        $invoices = Invoice::with('order')
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['date'] ?? null, fn ($q, $d) => $q->whereDate('created_at', $d))
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('invoice_number', 'like', "%{$s}%")
                ->orWhere('customer_name', 'like', "%{$s}%")
                ->orWhere('customer_phone', 'like', "%{$s}%")))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('invoices.index', [
            'invoices' => $invoices,
            'filters' => $filters,
            'statuses' => InvoiceStatus::cases(),
        ]);
    }

    /** Billing screen for an order. */
    public function create(Order $order): View
    {
        Gate::authorize('bill', $order);

        $order->load(['restaurantTable', 'activeItems', 'customer']);
        $preview = $this->billing->calculate($order, ['split_mode' => 'none']);

        return view('invoices.create', [
            'order' => $order,
            'preview' => $preview,
            'loyalty' => $this->loyaltyInfo($order, $order->customer_phone, $preview),
        ]);
    }

    /** Live preview (JSON) while cashier changes discount / split. */
    public function preview(GenerateBillRequest $request, Order $order): JsonResponse
    {
        $bills = $this->billing->calculate($order, $request->validated());

        return response()->json([
            'bills' => $bills,
            'loyalty' => $this->loyaltyInfo($order, $request->validated('customer_phone'), $bills),
        ]);
    }

    public function store(GenerateBillRequest $request, Order $order): RedirectResponse
    {
        $invoices = $this->billing->generate($order, $request->user(), $request->validated());

        $message = $invoices->count() > 1
            ? "{$invoices->count()} bills generated: ".$invoices->pluck('invoice_number')->join(', ')
            : "Bill {$invoices->first()->invoice_number} generated.";

        return redirect()->route('orders.show', $order)->with('status', $message);
    }

    public function void(VoidBillRequest $request, Order $order): RedirectResponse
    {
        $this->billing->void($order, $request->user(), $request->validated('void_reason'));

        return redirect()->route('orders.show', $order)->with('status', 'Bill voided. Order is open again.');
    }

    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        return view('invoices.show', $this->invoiceData($invoice));
    }

    /** 80mm thermal print. */
    public function print(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        return view('invoices.print', $this->invoiceData($invoice));
    }

    public function pdf(Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        return Pdf::loadView('invoices.pdf', $this->invoiceData($invoice))
            ->setPaper('a4')
            ->download($invoice->fileName());
    }

    /**
     * Customer + points shown on the billing screen.
     *
     * @return array<string, mixed>|null
     */
    protected function loyaltyInfo(Order $order, ?string $phone, array $bills): ?array
    {
        if (! $this->customers->enabled()) {
            return null;
        }
        $customer = $this->customers->findByPhone($phone) ?? ($phone ? null : $order->customer);
        if (! $customer) {
            return null;
        }
        $bill = $bills[0];
        $base = count($bills) === 1 ? (float) $bill['subtotal'] - (float) $bill['discount_amount'] : 0.0;

        return [
            'name' => $customer->name,
            'points' => $customer->loyalty_points,
            'max' => $base > 0 ? $this->customers->maxRedeemable($customer, $base) : 0,
            'min' => $this->customers->minRedeem(),
            'point_value' => $this->customers->pointValue(),
        ];
    }

    /** @return array<string, mixed> */
    protected function invoiceData(Invoice $invoice): array
    {
        $invoice->load(['items', 'order.restaurantTable', 'creator', 'validPayments']);

        return [
            'invoice' => $invoice,
            'seller' => $invoice->seller,
            'words' => AmountInWords::inr((float) $invoice->grand_total),
        ];
    }
}
