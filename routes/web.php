<?php

use App\Http\Controllers\Admin\AppointmentController as AdminAppointmentController;
use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\BarberController as AdminBarberController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SearchController as AdminSearchController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Customer\AppointmentController as CustomerAppointmentController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/services', ServiceController::class)->name('services.index');
Route::get('/book', [BookingController::class, 'create'])->name('booking.create');
Route::get('/book/slots', [BookingController::class, 'slots'])->name('booking.slots');

// Temporary design-system page, removed once every component appears in the app.
Route::view('/styleguide', 'styleguide')->name('styleguide');

/*
|--------------------------------------------------------------------------
| Signed-in account routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Customer area
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:customer'])->group(function () {
    Route::post('/book', [BookingController::class, 'store'])->name('booking.store');

    Route::get('/my-appointments', [CustomerAppointmentController::class, 'index'])
        ->name('customer.appointments.index');

    Route::patch('/my-appointments/{appointment}/cancel', [CustomerAppointmentController::class, 'cancel'])
        ->name('customer.appointments.cancel');
});

/*
|--------------------------------------------------------------------------
| Admin and staff area
|--------------------------------------------------------------------------
| Appointments are shared with barbers, who only see their own column.
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware(['auth', 'active', 'role:admin,staff,barber'])->group(function () {
        Route::get('/appointments', [AdminAppointmentController::class, 'index'])
            ->name('appointments.index');
        Route::get('/appointments/events', [AdminAppointmentController::class, 'events'])
            ->name('appointments.events');
        Route::patch('/appointments/{appointment}/status', [AdminAppointmentController::class, 'updateStatus'])
            ->name('appointments.status');
    });

    Route::middleware(['auth', 'active', 'role:admin,staff'])->group(function () {
        Route::post('/appointments', [AdminAppointmentController::class, 'store'])
            ->name('appointments.store');
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
        Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/create', [AdminPaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments', [AdminPaymentController::class, 'store'])->name('payments.store');
        Route::get('/payments/{payment}', [AdminPaymentController::class, 'show'])->name('payments.show');
        Route::get('/payments/{payment}/print', [AdminPaymentController::class, 'printReceipt'])->name('payments.print');
        Route::get('/inventory', [AdminProductController::class, 'index'])->name('products.index');
        Route::get('/inventory/create', [AdminProductController::class, 'create'])->name('products.create');
        Route::post('/inventory', [AdminProductController::class, 'store'])->name('products.store');
        Route::get('/inventory/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
        Route::put('/inventory/{product}', [AdminProductController::class, 'update'])->name('products.update');
        Route::post('/inventory/{product}/adjust', [AdminProductController::class, 'adjustStock'])->name('products.adjust');
        Route::get('/search', [AdminSearchController::class, 'index'])->name('search.index');
    });

    Route::middleware(['auth', 'active', 'role:admin'])->group(function () {
        Route::resource('barbers', AdminBarberController::class)->except(['show', 'destroy']);
        Route::patch('/barbers/{barber}/status', [AdminBarberController::class, 'toggle'])
            ->name('barbers.toggle');

        Route::resource('services', AdminServiceController::class)->except(['show', 'destroy']);
        Route::patch('/services/{service}/status', [AdminServiceController::class, 'toggle'])
            ->name('services.toggle');

        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/pdf', [AdminReportController::class, 'exportPdf'])->name('reports.pdf');
        Route::get('/reports/excel', [AdminReportController::class, 'exportExcel'])->name('reports.excel');

        Route::resource('users', AdminUserController::class)->except(['show', 'destroy']);
        Route::patch('/users/{user}/status', [AdminUserController::class, 'toggle'])
            ->name('users.toggle');

        Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');

        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');
    });
});

require __DIR__.'/auth.php';
