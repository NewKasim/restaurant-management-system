<?php

namespace Database\Seeders;

use App\Enums\OrderType;
use App\Enums\TableStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\MenuItem;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\BillingService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Past 45 days of realistic sales so Reports and Dashboard have data.
 * Runs through the real services (order -> bill -> payment) with the clock
 * moved back, so GST, invoice numbers, loyalty and table status stay correct.
 * Skipped when running tests. Safe to run once (does nothing if bills exist).
 */
class DemoSalesSeeder extends Seeder
{
    public const DAYS = 45;

    public function run(OrderService $orders, BillingService $billing, PaymentService $payments): void
    {
        if (Invoice::exists()) {
            return;
        }

        mt_srand(2026);
        $waiter = User::where('email', 'waiter@restaurant.test')->firstOrFail();
        $cashier = User::where('email', 'cashier@restaurant.test')->firstOrFail();
        $menu = MenuItem::where('is_available', true)->get();
        $popular = $menu->whereIn('name', ['Butter Chicken', 'Paneer Butter Masala', 'Butter Naan', 'Chicken Dum Biryani', 'Dal Makhani', 'Masala Chai', 'Garlic Naan'])->values();
        $tables = RestaurantTable::active()->get();
        $customers = Customer::all();
        $hours = [12, 13, 13, 14, 15, 19, 20, 20, 21, 21, 22];
        $base = today()->toImmutable(); // fixed before the clock is moved back below

        for ($d = self::DAYS; $d >= 1; $d--) {
            $day = $base->subDays($d);
            $count = ($day->isWeekend() ? 9 : 5) + mt_rand(0, 3);
            $times = collect(range(1, $count))->map(fn () => $day->setTime($hours[array_rand($hours)], mt_rand(0, 59)))->sort()->values();

            foreach ($times as $at) {
                Carbon::setTestNow($at);

                $type = [OrderType::DineIn, OrderType::DineIn, OrderType::DineIn, OrderType::Takeaway, OrderType::Delivery][mt_rand(0, 4)];
                $customer = mt_rand(1, 10) <= 4 && $customers->isNotEmpty() ? $customers->random() : null;
                $lines = collect(range(1, mt_rand(2, 5)))->map(fn () => [
                    'menu_item_id' => (mt_rand(1, 10) <= 6 ? $popular : $menu)->random()->id,
                    'quantity' => mt_rand(1, 3),
                ])->unique('menu_item_id')->values()->all();

                $table = $type === OrderType::DineIn ? $tables->first(fn ($t) => $t->fresh()->status === TableStatus::Free) : null;
                if ($type === OrderType::DineIn && ! $table) {
                    $type = OrderType::Takeaway;
                }

                $order = $orders->create($waiter, [
                    'type' => $type->value,
                    'restaurant_table_id' => $table?->id,
                    'guests' => $table ? mt_rand(1, $table->capacity) : null,
                    'customer_name' => $customer?->name ?? ($type === OrderType::Delivery ? 'Walk-in Delivery' : null),
                    'customer_phone' => $customer?->phone ?? ($type === OrderType::Delivery ? '9'.mt_rand(100000000, 999999999) : null),
                    'delivery_address' => $type === OrderType::Delivery ? 'Demo address, Pune' : null,
                ], $lines);

                Carbon::setTestNow($at->addMinutes(mt_rand(30, 70)));
                $discount = mt_rand(1, 10) === 1 ? ['discount_type' => 'percent', 'discount_value' => 10] : [];
                $bill = $billing->generate($order, $cashier, ['split_mode' => 'none'] + $discount)->first();

                Carbon::setTestNow(now()->addMinutes(mt_rand(2, 10)));
                $method = ['cash', 'upi', 'upi', 'upi', 'card'][mt_rand(0, 4)];
                $payments->record($bill, $cashier, ['method' => $method, 'amount' => $bill->grand_total]);
            }
        }

        Carbon::setTestNow();
        RestaurantTable::query()->update(['status' => TableStatus::Free]);
    }
}
