<?php

namespace App\Http\Controllers;

use App\Enums\KotStatus;
use App\Http\Requests\Kitchen\UpdateKotStatusRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\KitchenService;
use App\Support\Kot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KitchenController extends Controller
{
    public function __construct(protected KitchenService $kitchen) {}

    /** Kitchen display: Pending | Preparing | Ready columns. */
    public function index(): View
    {
        Gate::authorize('view-kitchen');

        return view('kitchen.index', ['columns' => $this->columns()]);
    }

    /** Board partial only, polled every few seconds by the kitchen screen. */
    public function board(): View
    {
        Gate::authorize('view-kitchen');

        return view('kitchen._board', ['columns' => $this->columns()]);
    }

    public function updateBatch(UpdateKotStatusRequest $request, Order $order, int $batch): RedirectResponse
    {
        $to = $request->target();
        $count = $this->kitchen->advanceBatch($order, $batch, $to);

        return back()->with('status', "KOT #{$batch} ({$order->headline()}): {$count} item(s) {$to->value}.");
    }

    public function updateItem(UpdateKotStatusRequest $request, OrderItem $item): RedirectResponse
    {
        $to = $request->target();
        $this->kitchen->advanceItem($item, $to);

        return back()->with('status', "{$item->item_name} is {$to->value}.");
    }

    public function print(Order $order, int $batch): View
    {
        Gate::authorize('print-kot');

        return view('kitchen.print', ['kot' => $this->kitchen->ticket($order->load('restaurantTable', 'creator'), $batch)]);
    }

    /**
     * @return array<string, Collection<int, Kot>>
     */
    protected function columns(): array
    {
        $tickets = $this->kitchen->tickets();

        return [
            KotStatus::Pending->value => $tickets->filter(fn ($k) => $k->status() === KotStatus::Pending)->values(),
            KotStatus::Preparing->value => $tickets->filter(fn ($k) => $k->status() === KotStatus::Preparing)->values(),
            KotStatus::Ready->value => $tickets->filter(fn ($k) => $k->status() === KotStatus::Ready)->values(),
        ];
    }
}
