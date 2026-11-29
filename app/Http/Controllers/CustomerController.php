<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\Customer\AdjustPointsRequest;
use App\Http\Requests\Customer\CustomerRequest;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(protected CustomerService $customers) {}

    /**
     * Customer list: search, sort by recent / points / spend / visits.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Customer::class);

        $filters = $request->only(['search', 'sort']);
        $sort = in_array($filters['sort'] ?? '', ['points', 'spent', 'visits', 'name'], true) ? $filters['sort'] : 'recent';

        $customers = Customer::query()
            ->withStats()
            ->search($filters['search'] ?? null)
            ->when($sort === 'points', fn ($q) => $q->orderByDesc('loyalty_points'))
            ->when($sort === 'spent', fn ($q) => $q->orderByDesc('total_spent'))
            ->when($sort === 'visits', fn ($q) => $q->orderByDesc('visits'))
            ->when($sort === 'name', fn ($q) => $q->orderBy('name'))
            ->when($sort === 'recent', fn ($q) => $q->orderByDesc('last_visit_at')->orderByDesc('id'))
            ->paginate(25)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'filters' => $filters + ['sort' => $sort],
            'summary' => [
                'total' => Customer::count(),
                'new_this_month' => Customer::where('created_at', '>=', now()->startOfMonth())->count(),
                'points' => (int) Customer::sum('loyalty_points'),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Customer::class);

        return view('customers.form', ['customer' => new Customer(['phone' => $request->query('phone')])]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->validated());

        return redirect()->route('customers.show', $customer)->with('status', "{$customer->name} added.");
    }

    /**
     * Profile: stats, order history, loyalty ledger.
     */
    public function show(Customer $customer): View
    {
        Gate::authorize('view', $customer);

        $customer = Customer::withStats()->findOrFail($customer->id);

        return view('customers.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->with(['activeInvoices', 'restaurantTable'])->withCount('activeItems')->latest('id')->paginate(10, ['*'], 'orders'),
            'ledger' => $customer->loyaltyTransactions()->with(['invoice', 'user'])->latest('id')->limit(30)->get(),
            'favourites' => $customer->orders()
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->where('orders.status', OrderStatus::Completed)
                ->whereNull('order_items.cancelled_at')
                ->selectRaw('order_items.item_name, SUM(order_items.quantity) as qty')
                ->groupBy('order_items.item_name')
                ->orderByDesc('qty')
                ->limit(5)
                ->get(),
            'pointValue' => $this->customers->pointValue(),
            'reservations' => $customer->reservations()->latest('reserved_at')->limit(10)->get(),
        ]);
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('customers.form', ['customer' => $customer]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()->route('customers.show', $customer)->with('status', "{$customer->name} updated.");
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('adjustPoints', $customer); // 403 for staff without owner/manager rights

        if (! Gate::allows('delete', $customer)) {
            return back()->with('error', "{$customer->name} has orders. A customer with history cannot be deleted.");
        }

        $customer->delete();

        return redirect()->route('customers.index')->with('status', 'Customer deleted.');
    }

    public function adjustPoints(AdjustPointsRequest $request, Customer $customer): RedirectResponse
    {
        $tx = $this->customers->adjust($customer, (int) $request->validated('points'), $request->validated('reason'), $request->user());

        return redirect()->route('customers.show', $customer)
            ->with('status', ($tx->points > 0 ? '+' : '').$tx->points." points. Balance {$tx->balance_after}.");
    }

    /** JSON lookup by phone for the order screen. */
    public function lookup(Request $request): JsonResponse
    {
        Gate::authorize('lookup', Customer::class);

        $phone = preg_replace('/\D/', '', (string) $request->query('phone'));
        $customer = strlen($phone) === 10 ? Customer::withStats()->where('phone', $phone)->first() : null;

        return response()->json(['customer' => $customer ? [
            'id' => $customer->id,
            'name' => $customer->name,
            'points' => $customer->loyalty_points,
            'visits' => (int) $customer->visits,
            'address' => $customer->address,
            'notes' => $customer->notes,
            'occasion' => $customer->upcomingOccasion(),
        ] : null]);
    }
}
