<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\Session;

class BookingController extends Controller
{
    public function index()
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $bookings = Booking::with(['customer.user', 'driver.user', 'earning'])
            ->orderBy('CREATED_AT', 'desc')
            ->get();

        return view('admin.bookings', compact('bookings'));
    }

    public function show($id)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $booking = Booking::with([
            'customer.user',
            'driver.user',
            'payment',
            'laundryLocation',
            'statusHistory',
        ])->findOrFail($id);

        // Names of the users who updated the status (ID => FULL_NAME)
        $userNames = User::whereIn('ID', $booking->statusHistory->pluck('UPDATED_BY_USER_ID'))
            ->pluck('FULL_NAME', 'ID');

        return view('admin.booking-show', compact('booking', 'userNames'));
    }
}