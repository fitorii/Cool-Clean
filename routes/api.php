<?php

use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\MobileAppController;
use App\Http\Controllers\Api\AddressController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/otp', [MobileAuthController::class, 'sendOtp']);
    Route::post('/forgot-password/otp', [MobileAuthController::class, 'sendForgotPasswordOtp']);
    Route::post('/forgot-password/reset', [MobileAuthController::class, 'resetPassword']);
    Route::post('/login', [MobileAuthController::class, 'login']);
    Route::post('/register/customer', [MobileAuthController::class, 'registerCustomer']);
    Route::post('/register/driver', [MobileAuthController::class, 'registerDriver']);
});

Route::post('/mobile/address/validate', [AddressController::class, 'validateAddress']);

Route::prefix('mobile')->controller(MobileAppController::class)->group(function () {
    Route::get('/services', 'services');
    Route::get('/laundries/nearby', 'nearbyLaundries');
    Route::get('/pricing', 'pricing');
    Route::get('/pricing/quote', 'quote');
    Route::get('/proof/{publicId}/{type}', 'proofImage');
    Route::get('/customers/{user}/bookings', 'customerBookings');
    Route::get('/customers/{user}/money-summary', 'customerMoneySummary');
    Route::post('/customers/{user}/bookings', 'createBooking');
    Route::post('/customers/{user}/bookings/{booking}/pay', 'payBooking');
    Route::post('/customers/{user}/wallet/top-up', 'topUpWallet');
    Route::get('/customers/{user}/payment-methods', 'customerPaymentMethods');
    Route::post('/customers/{user}/payment-methods', 'addCustomerPaymentMethod');
    Route::post('/customers/{user}/payment-methods/{methodId}/delete', 'deleteCustomerPaymentMethod')->whereNumber('methodId');
    Route::post('/customers/{user}/payment-methods/{methodId}/default', 'setDefaultCustomerPaymentMethod')->whereNumber('methodId');
    Route::post('/customers/{user}/bookings/{booking}/cancel', 'cancelCustomerBooking');
    Route::get('/customers/{user}/bookings/{booking}/history', 'customerHistory');
    Route::post('/customers/{user}/bookings/{booking}/messages', 'customerMessage');
    Route::post('/customers/{user}/bookings/{booking}/rating', 'rateBooking');
    Route::get('/users/{user}/rating-summary', 'ratingSummary');
    Route::get('/users/{user}/account-status', 'accountStatus');
    Route::get('/customers/{user}/app-rating', 'appRatingStatus');
    Route::post('/customers/{user}/app-rating', 'rateApp');
    Route::get('/drivers/{user}/jobs/available', 'availableJobs');
    Route::get('/drivers/{user}/jobs', 'driverJobs');
    Route::get('/drivers/{user}/earnings', 'driverEarnings');
    Route::post('/drivers/{user}/checkout', 'driverCheckout');
    Route::get('/drivers/{user}/bank-accounts', 'driverBankAccounts');
    Route::post('/drivers/{user}/bank-accounts', 'addDriverBankAccount');
    Route::post('/drivers/{user}/bank-accounts/{accountId}/delete', 'deleteDriverBankAccount')->whereNumber('accountId');
    Route::post('/drivers/{user}/availability', 'updateAvailability');
    Route::post('/drivers/{user}/location', 'updateLocation');
    Route::post('/drivers/{user}/jobs/{booking}/accept', 'acceptJob');
    Route::post('/drivers/{user}/jobs/{booking}/reject', 'rejectJob');
    Route::post('/drivers/{user}/jobs/{booking}/status', 'updateJobStatus');
    Route::post('/drivers/{user}/jobs/{booking}/cancel', 'cancelDriverJob');
    Route::post('/drivers/{user}/jobs/{booking}/rating', 'rateCustomer');
    Route::get('/drivers/{user}/jobs/{booking}/history', 'driverHistory');
    Route::post('/drivers/{user}/jobs/{booking}/messages', 'driverMessage');
    Route::post('/users/{user}/profile', 'updateProfile');
    Route::get('/users/{user}/reports', 'userReports');
    Route::post('/users/{user}/reports', 'submitReport');
    Route::post('/users/{user}/device-token', 'registerDeviceToken');
    Route::post('/users/{user}/device-token/delete', 'unregisterDeviceToken');
    Route::post('/users/{user}/password', 'changePassword');
});