<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\TableStatus;
use App\Http\Requests\Order\AddOrderItemsRequest;
use App\Http\Requests\Order\CancelOrderRequest;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\ReservationService;
use App\Enums\KotStatus;
use App\Services\KitchenService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orders) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);

        // Default view = running orders (open + billed)
        $filters = $request->only(['status', 'type', 'date', 'search']) + ['status' => 'running'];
        if ($request->has('status') && $request->input('status') === '') {
            $filters['status'] = null; // "All statuses"
        }

        $orders = Order::with(['restaurantTable', 'creator'])
            ->withCount(['activeItems'])
            ->filter($filters)
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('orders.index', [
            'readyTickets' => app(KitchenService::class)->tickets([KotStatus::Ready]),
            'orders' => $orders,
            'filters' => $filters,
            'types' => OrderType::cases(),
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', Order::class);

        // Coming from floor view: if table already has a running order, open it instead.
        if ($tableId = $request->integer('table')) {
            $running = Order::running()->where('restaurant_table_id', $tableId)->first();
            if ($running) {
                return redirect()->route('orders.show', $running);
            }
        }

        $reservation = $request->integer('reservation')
            ? Reservation::booked()->find($request->integer('reservation'))
            : null;

        return view('orders.create', [
            'reservation' => $reservation,
            'upcoming' => app(ReservationService::class)->nextByTable(),
            'menu' => $this->menuForPos(),
            'tables' => RestaurantTable::active()->where('status', '!=', TableStatus::Occupied)->ordered()->get(),
            'types' => OrderType::cases(),
            'selectedType' => $request->input('type', OrderType::DineIn->value),
            'selectedTable' => $request->integer('table') ?: $reservation?->restaurant_table_id,
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = $this->orders->create(
            $request->user(),
            $request->safe()->except('items'),
            $request->validated('items'),
        );

        return redirect()->route('orders.show', $order)->with('status', "Order {$order->order_number} placed.");
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['restaurantTable', 'creator', 'customer', 'activeInvoices', 'items' => fn ($q) => $q->orderBy('batch')->orderBy('id')]);

        return view('orders.show', ['order' => $order]);
    }

    /** POS screen to add more items to a running order. */
    public function addItemsForm(Order $order): View
    {
        Gate::authorize('addItems', $order);

        return view('orders.add-items', ['order' => $order->load('restaurantTable'), 'menu' => $this->menuForPos()]);
    }

    public function addItems(AddOrderItemsRequest $request, Order $order): RedirectResponse
    {
        $this->orders->addItems($order, $request->validated('items'));

        return redirect()->route('orders.show', $order)->with('status', 'Items added to order.');
    }

    public function cancelItem(Order $order, OrderItem $item): RedirectResponse
    {
        Gate::authorize('cancelItem', $order);
        abort_unless($item->order_id === $order->id, 404);

        $this->orders->cancelItem($item);

        return back()->with('status', "{$item->item_name} removed from order.");
    }

    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        $this->orders->cancel($order, $request->validated('cancel_reason'));

        return redirect()->route('orders.show', $order)->with('status', "Order {$order->order_number} cancelled.");
    }

    public function complete(Order $order): RedirectResponse
    {
        Gate::authorize('complete', $order);

        $this->orders->complete($order);

        return redirect()->route('orders.show', $order)->with('status', "Order {$order->order_number} completed.");
    }

    /**
     * Active categories with available items, shaped for the Alpine POS component.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function menuForPos(): array
    {
        return MenuCategory::active()->ordered()
            ->with(['items' => fn ($q) => $q->available()->orderBy('sort_order')->orderBy('name')])
            ->get()
            ->filter(fn ($c) => $c->items->isNotEmpty())
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'items' => $c->items->map(fn ($i) => [
                    'id' => $i->id,
                    'name' => $i->name,
                    'price' => (float) $i->price,
                    'type' => $i->food_type->value,
                ])->values(),
            ])
            ->values()
            ->all();
    }
}
