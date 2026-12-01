<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\LaundryLocationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\DriverPayoutController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\LiveMapController;
use App\Http\Controllers\ChangePasswordController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ReportController;

Route::get('/', function () {
    return view('landing');
})->name('landing');

Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AdminAuthController::class, 'processLogin'])->name('login.submit');
Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
Route::post('/admin/services/settings', [ServiceController::class, 'updateSettings'])->name('admin.services.settings');

Route::post('/language/{locale}', [LanguageController::class, 'switch'])->name('language.switch');

Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
Route::get('/admin/bookings', [BookingController::class, 'index'])->name('admin.bookings');
Route::get('/admin/bookings/{id}', [BookingController::class, 'show'])->name('admin.bookings.show');
Route::get('/admin/customers', [CustomerController::class, 'index'])->name('admin.customers');
Route::get('/admin/drivers', [DriverController::class, 'index'])->name('admin.drivers');
Route::post('/admin/drivers/{id}/approve', [DriverController::class, 'approve'])->name('admin.drivers.approve');
Route::post('/admin/drivers/{id}/reject', [DriverController::class, 'reject'])->name('admin.drivers.reject');
Route::post('/admin/drivers/{id}/status', [DriverController::class, 'updateStatus'])->whereNumber('id')->name('admin.drivers.status');
Route::get('/admin/live-operations', [LiveMapController::class, 'index'])->name('admin.live-operations');
Route::get('/admin/live-operations/data', [LiveMapController::class, 'data'])->name('admin.live-operations.data');
Route::redirect('/admin/live-operations-new', '/admin/live-operations');
Route::get('/admin/services', [ServiceController::class, 'index'])->name('admin.services');
Route::get('/admin/laundry-locations', [LaundryLocationController::class, 'index'])->name('admin.laundry-locations');
Route::get('/admin/laundry-locations/create', [LaundryLocationController::class, 'create'])->name('admin.laundry-locations.create');
Route::post('/admin/laundry-locations', [LaundryLocationController::class, 'store'])->name('admin.laundry-locations.store');
Route::get('/admin/payments', [PaymentController::class, 'index'])->name('admin.payments');
Route::get('/admin/driver-payouts', [DriverPayoutController::class, 'index'])->name('admin.driver-payouts');
Route::get('/admin/reports', [ReportController::class, 'index'])->name('admin.reports');
Route::post('/admin/reports/{id}/status', [ReportController::class, 'updateStatus'])->whereNumber('id')->name('admin.reports.update');
Route::get('/admin/reports/{id}/photo', [ReportController::class, 'photo'])->whereNumber('id')->name('admin.reports.photo');

Route::get('/admin/admin-users', [AdminUserController::class, 'index'])->name('admin.admin-users');
Route::post('/admin/admin-users', [AdminUserController::class, 'store'])->name('admin.admin-users.store');
Route::get('/admin/admin-users/{id}/edit', [AdminUserController::class, 'edit'])->name('admin.admin-users.edit');
Route::post('/admin/admin-users/{id}', [AdminUserController::class, 'update'])->name('admin.admin-users.update');
Route::post('/admin/admin-users/{id}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('admin.admin-users.toggle-status');

Route::get('/admin/change-password', [ChangePasswordController::class, 'show'])->name('admin.change-password');
Route::post('/admin/change-password', [ChangePasswordController::class, 'update'])->name('admin.change-password.update');

Route::post('/admin/services/{id}/update', [ServiceController::class, 'updateService'])->name('admin.services.update');
Route::post('/admin/admin-users/{id}/delete', [AdminUserController::class, 'destroy'])->name('admin.admin-users.destroy');
Route::get('/admin/drivers/document/{id}', [DriverController::class, 'document'])->name('admin.drivers.document');
Route::post('/admin/drivers/{userId}/documents/{type}', [DriverController::class, 'uploadDocument'])->name('admin.drivers.document.upload');
Route::post('/admin/services/store', [ServiceController::class, 'storeService'])->name('admin.services.store');