<?php

namespace App\Http\Controllers;

use App\Models\AppRating;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $tab = in_array($request->query('tab'), ['reviews', 'customer_reviews', 'app_ratings', 'reports', 'drivers'], true) ? $request->query('tab') : 'reviews';

        // Reviews: customer ratings left on completed bookings.
        $reviews = Booking::with(['customer.user', 'driver.user'])
            ->whereNotNull('CUSTOMER_RATING')
            ->when($request->filled('stars'), fn ($q) => $q->where('CUSTOMER_RATING', (int) $request->query('stars')))
            ->orderByDesc('RATED_AT')
            ->get();

        // Driver feedback: ratings drivers left about customers.
        $customerReviews = Booking::with(['customer.user', 'driver.user'])
            ->whereNotNull('DRIVER_RATING')
            ->orderByDesc('DRIVER_RATED_AT')
            ->get();

        // App ratings: customers rating the CoolClean app itself.
        $appRatings = AppRating::with('user')->orderByDesc('UPDATED_AT')->get();

        // Reports: problems sent by customers and drivers.
        $reportStatus = in_array($request->query('status'), Report::STATUSES, true) ? $request->query('status') : null;
        $reportRole = in_array($request->query('role'), ['CUSTOMER', 'DRIVER'], true) ? $request->query('role') : null;
        // PHOTO_IMAGE is not loaded here (it is big); HAS_PHOTO tells the page whether to show it.
        $reports = Report::with(['reporter', 'booking', 'handledBy'])
            ->select(['ID', 'REPORTER_USER_ID', 'REPORTER_ROLE', 'BOOKING_ID', 'CATEGORY', 'SUBJECT', 'DESCRIPTION', 'STATUS', 'ADMIN_REMARKS', 'HANDLED_BY_USER_ID', 'CREATED_AT', 'UPDATED_AT', 'RESOLVED_AT'])
            ->selectRaw('(PHOTO_IMAGE IS NOT NULL) AS HAS_PHOTO')
            ->when($reportStatus, fn ($q) => $q->where('STATUS', $reportStatus))
            ->when($reportRole, fn ($q) => $q->where('REPORTER_ROLE', $reportRole))
            ->orderByRaw("FIELD(STATUS, 'OPEN', 'IN_REVIEW', 'RESOLVED')")
            ->orderByDesc('CREATED_AT')
            ->get();

        // Driver stars: average rating per driver, best first; unrated drivers last.
        $drivers = Driver::with('user')
            ->withAvg(['bookings as AVG_RATING' => fn ($q) => $q->whereNotNull('CUSTOMER_RATING')], 'CUSTOMER_RATING')
            ->withCount([
                'bookings as RATING_COUNT' => fn ($q) => $q->whereNotNull('CUSTOMER_RATING'),
                'bookings as COMPLETED_COUNT' => fn ($q) => $q->where('BOOKING_STATUS', 'COMPLETED'),
            ])
            ->get()
            ->sortBy([fn ($a, $b) => ($b->AVG_RATING ?? -1) <=> ($a->AVG_RATING ?? -1), ['RATING_COUNT', 'desc']])
            ->values();

        $summary = [
            'average' => Booking::whereNotNull('CUSTOMER_RATING')->avg('CUSTOMER_RATING'),
            'reviews' => Booking::whereNotNull('CUSTOMER_RATING')->count(),
            'open_reports' => Report::where('STATUS', '!=', 'RESOLVED')->count(),
            'low_ratings' => Booking::where('CUSTOMER_RATING', '<=', 2)->count(),
            'customer_average' => Booking::whereNotNull('DRIVER_RATING')->avg('DRIVER_RATING'),
            'app_average' => AppRating::avg('RATING'),
            'app_reviews' => AppRating::count(),
            'app_low_ratings' => AppRating::where('RATING', '<=', 2)->count(),
            'customer_low_ratings' => Booking::where('DRIVER_RATING', '<=', 2)->count(),
            'customer_reviews' => $customerReviews->count(),
        ];

        return view('admin.reports', compact('tab', 'reviews', 'customerReviews', 'appRatings', 'reports', 'drivers', 'summary', 'reportStatus', 'reportRole'));
    }

    /** Shows the photo a customer or driver attached to a report (admins only). */
    public function photo(int $id)
    {
        abort_unless(Session::has('admin_id'), 403);
        $data = Report::whereKey($id)->value('PHOTO_IMAGE');
        abort_if(! $data || ! preg_match('#^data:(image/[a-z+]+);base64,(.+)$#s', $data, $m), 404);
        return response(base64_decode($m[2]), 200, ['Content-Type' => $m[1], 'Cache-Control' => 'private, max-age=3600']);
    }

    public function updateStatus(Request $request, int $id)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', Report::STATUSES)],
            'admin_remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $report = Report::findOrFail($id);
        $report->update([
            'STATUS' => $data['status'],
            'ADMIN_REMARKS' => $data['admin_remarks'] ?? $report->ADMIN_REMARKS,
            'HANDLED_BY_USER_ID' => Session::get('admin_id'),
            'UPDATED_AT' => now(),
            'RESOLVED_AT' => $data['status'] === 'RESOLVED' ? ($report->RESOLVED_AT ?? now()) : null,
        ]);

        return redirect()->route('admin.reports', ['tab' => 'reports'])
            ->with('status', 'Report #'.$report->ID.' updated.');
    }
}