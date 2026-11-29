<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Inventory\IngredientController;
use App\Http\Controllers\Inventory\RecipeController;
use App\Http\Controllers\Inventory\StockMovementController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceShareController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\Menu\MenuCategoryController;
use App\Http\Controllers\Menu\MenuItemController;
use App\Http\Controllers\MyAttendanceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\RestaurantTableController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\Staff\AttendanceController;
use App\Http\Controllers\Staff\ShiftController;
use App\Http\Controllers\Staff\StaffController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Guest bill PDF from the WhatsApp message: signed + expiring link, no login.
Route::get('/bill/{invoice}', [InvoiceShareController::class, 'sharedPdf'])
    ->middleware(['signed', 'throttle:30,1'])->name('bill.shared-pdf');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/live', [DashboardController::class, 'live'])->name('dashboard.live');

    // Owner/Admin only
    Route::middleware('permission:manage users')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
    });

    // Restaurant settings (Owner only)
    Route::middleware('permission:manage settings')->group(function () {
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    // Menu (authorization handled by MenuCategoryPolicy / MenuItemPolicy)
    Route::prefix('menu')->name('menu.')->group(function () {
        Route::resource('categories', MenuCategoryController::class)->except('show');
        Route::resource('items', MenuItemController::class)->except('show');
        Route::patch('items/{item}/availability', [MenuItemController::class, 'toggleAvailability'])
            ->name('items.availability');
        Route::get('items/{item}/recipe', [RecipeController::class, 'edit'])->name('items.recipe.edit');
        Route::put('items/{item}/recipe', [RecipeController::class, 'update'])->name('items.recipe.update');
    });

    // Tables (authorization handled by RestaurantTablePolicy)
    Route::resource('tables', RestaurantTableController::class)->except('show');
    Route::patch('tables/{table}/status', [RestaurantTableController::class, 'changeStatus'])->name('tables.status');

    // Orders (authorization handled by OrderPolicy)
    Route::resource('orders', OrderController::class)->only(['index', 'create', 'store', 'show']);
    Route::prefix('orders/{order}')->name('orders.')->controller(OrderController::class)->group(function () {
        Route::get('add-items', 'addItemsForm')->name('add-items');
        Route::post('items', 'addItems')->name('items.store');
        Route::patch('items/{item}/cancel', 'cancelItem')->name('items.cancel');
        Route::post('cancel', 'cancel')->name('cancel');
        Route::post('complete', 'complete')->name('complete');
    });

    // Billing (authorization via OrderPolicy::bill / voidBill and InvoicePolicy)
    Route::prefix('orders/{order}/bill')->name('orders.bill.')->controller(InvoiceController::class)->group(function () {
        Route::get('/', 'create')->name('create');
        Route::post('preview', 'preview')->name('preview');
        Route::post('/', 'store')->name('store');
        Route::post('void', 'void')->name('void');
    });
    Route::prefix('invoices')->name('invoices.')->controller(InvoiceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{invoice}', 'show')->name('show');
        Route::get('{invoice}/print', 'print')->name('print');
        Route::get('{invoice}/pdf', 'pdf')->name('pdf');
    });
    Route::get('invoices/{invoice}/whatsapp', [InvoiceShareController::class, 'whatsapp'])->name('invoices.whatsapp');

    // Payments (authorization via PaymentPolicy)
    Route::controller(PaymentController::class)->name('payments.')->group(function () {
        Route::get('payments', 'index')->name('index');
        Route::get('invoices/{invoice}/pay', 'create')->name('create');
        Route::get('invoices/{invoice}/upi-qr', 'upiQr')->name('upi-qr');
        Route::post('invoices/{invoice}/payments', 'store')->name('store');
        Route::post('payments/{payment}/void', 'void')->name('void');
    });

    // Inventory (authorization via IngredientPolicy)
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::resource('ingredients', IngredientController::class);
        Route::post('ingredients/{ingredient}/movements', [StockMovementController::class, 'store'])->name('movements.store');
        Route::get('movements', [StockMovementController::class, 'index'])->name('movements.index');
    });

    // Customers + loyalty (authorization via CustomerPolicy)
    Route::get('customers/lookup', [CustomerController::class, 'lookup'])->name('customers.lookup');
    Route::post('customers/{customer}/points', [CustomerController::class, 'adjustPoints'])->name('customers.points');
    Route::resource('customers', CustomerController::class);

    // Reports (Owner, Manager: "view reports")
    Route::prefix('reports')->name('reports.')->controller(ReportController::class)->group(function () {
        Route::get('/', 'sales')->name('sales');
        Route::get('monthly', 'monthly')->name('monthly');
        Route::get('items', 'items')->name('items');
        Route::get('payments', 'payments')->name('payments');
        Route::get('gst', 'gst')->name('gst');
    });

    // Table reservations (authorization via ReservationPolicy)
    Route::get('reservations/availability', [ReservationController::class, 'availability'])->name('reservations.availability');
    Route::post('reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
    Route::post('reservations/{reservation}/no-show', [ReservationController::class, 'noShow'])->name('reservations.no-show');
    Route::get('reservations/{reservation}/seat', [ReservationController::class, 'seat'])->name('reservations.seat');
    Route::resource('reservations', ReservationController::class)->except('destroy');

    // Staff, shifts, attendance register (authorization via UserPolicy / ShiftPolicy)
    Route::prefix('staff')->name('staff.')->group(function () {
        Route::resource('shifts', ShiftController::class)->except('show');
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::get('attendance/report', [AttendanceController::class, 'report'])->name('attendance.report');
    });
    Route::resource('staff', StaffController::class)->except(['show', 'destroy']);

    // My attendance: every logged-in staff member
    Route::prefix('my-attendance')->name('my-attendance.')->controller(MyAttendanceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('clock-in', 'clockIn')->name('clock-in');
        Route::post('clock-out', 'clockOut')->name('clock-out');
    });

    // Kitchen / KOT (authorization via KitchenPolicy gates)
    Route::prefix('kitchen')->name('kitchen.')->controller(KitchenController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('board', 'board')->name('board');
        Route::patch('orders/{order}/batches/{batch}', 'updateBatch')->whereNumber('batch')->name('batches.update');
        Route::patch('items/{item}', 'updateItem')->name('items.update');
        Route::get('orders/{order}/batches/{batch}/print', 'print')->whereNumber('batch')->name('print');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
