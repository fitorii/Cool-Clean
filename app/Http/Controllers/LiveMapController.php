<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\LaundryLocation;
use App\Services\Geocoder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

/** Live Operations (New): a map of drivers, customers and laundries that refreshes itself. */
class LiveMapController extends Controller
{
    /** Bookings that are paid and not finished yet. */
    private const IN_PROGRESS = [
        'PAID_WAITING_DRIVER', 'ACCEPTED_BY_DRIVER', 'DRIVER_GOING_TO_CUSTOMER', 'CLOTHES_COLLECTED',
        'ARRIVED_AT_LAUNDRY', 'WASHING', 'DRYING', 'READY_FOR_DELIVERY', 'RETURNING_TO_CUSTOMER',
    ];

    /** How many missing pickup points to look up per refresh, so one refresh never waits long. */
    private const GEOCODE_PER_REQUEST = 3;

    public function index()
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        return view('admin.live-operations-new');
    }

    public function data()
    {
        if (!Session::has('admin_id')) {
            return response()->json(['message' => 'Please log in again.'], 401);
        }

        $bookings = Booking::with(['customer.user', 'driver.user', 'statusHistory'])
            ->whereIn('BOOKING_STATUS', self::IN_PROGRESS)
            ->orderByDesc('CREATED_AT')
            ->get();

        $this->fillMissingPickupPoints($bookings);

        $busyDriverIds = $bookings->pluck('DRIVER_ID')->filter()->unique();

        $drivers = Driver::with('user')
            ->where(fn ($q) => $q->where('AVAILABILITY_STATUS', 'ONLINE')->orWhereIn('ID', $busyDriverIds))
            ->get()
            ->map(fn ($d) => [
                'id' => $d->ID,
                'name' => $d->user?->FULL_NAME,
                'phone' => $d->user?->PHONE,
                'vehicle' => trim(($d->VEHICLE_TYPE ?? '').' '.($d->VEHICLE_PLATE ?? '')),
                'online' => strtoupper((string) $d->AVAILABILITY_STATUS) === 'ONLINE',
                'busy' => $busyDriverIds->contains($d->ID),
                'lat' => $d->CURRENT_LATITUDE === null ? null : (float) $d->CURRENT_LATITUDE,
                'lng' => $d->CURRENT_LONGITUDE === null ? null : (float) $d->CURRENT_LONGITUDE,
                'locationAt' => $d->LAST_LOCATION_AT ? \Illuminate\Support\Carbon::parse($d->LAST_LOCATION_AT)->toISOString() : null,
            ])
            ->values();

        $laundries = LaundryLocation::where('STATUS', 'ACTIVE')
            ->whereNotNull('LATITUDE')->whereNotNull('LONGITUDE')
            ->get()
            ->map(fn ($l) => ['id' => $l->ID, 'name' => $l->NAME, 'address' => $l->ADDRESS, 'lat' => (float) $l->LATITUDE, 'lng' => (float) $l->LONGITUDE])
            ->values();

        return response()->json([
            'generatedAt' => now()->toISOString(),
            'bookings' => $bookings->map(fn ($b) => [
                'id' => $b->ID,
                'no' => $b->BOOKING_NO,
                'status' => $b->BOOKING_STATUS,
                'service' => $b->SERVICE_SUMMARY,
                'customer' => $b->customer?->user?->FULL_NAME,
                'customerPhone' => $b->customer?->user?->PHONE,
                'address' => collect([$b->PICKUP_ADDRESS, $b->PICKUP_POSTCODE, $b->PICKUP_CITY])->filter()->implode(', '),
                'lat' => $b->PICKUP_LATITUDE === null ? null : (float) $b->PICKUP_LATITUDE,
                'lng' => $b->PICKUP_LONGITUDE === null ? null : (float) $b->PICKUP_LONGITUDE,
                'driverId' => $b->DRIVER_ID,
                'laundryId' => $b->LAUNDRY_LOCATION_ID,
                'createdAt' => $b->CREATED_AT?->toISOString(),
                'pickupAt' => $b->PICKUP_DATE_TIME?->toISOString(),
                // Latest time each status was reached, for the progress steps.
                'times' => $b->statusHistory->sortBy('UPDATED_AT')
                    ->mapWithKeys(fn ($h) => [$h->STATUS => $h->UPDATED_AT?->toISOString()]),
                'skipped' => $this->skippedSteps($b),
                'url' => route('admin.bookings.show', $b->ID),
            ])->values(),
            'drivers' => $drivers,
            'laundries' => $laundries,
        ]);
    }

    /** Looks up coordinates for a few bookings that only have a typed address, and saves them. */
    private function fillMissingPickupPoints($bookings): void
    {
        $bookings->filter(fn ($b) => $b->PICKUP_LATITUDE === null && $b->PICKUP_ADDRESS)
            // Do not retry an address that could not be found for a day.
            ->reject(fn ($b) => Cache::has('live_map_geocode_failed_'.$b->ID))
            ->take(self::GEOCODE_PER_REQUEST)
            ->each(function ($b) {
                $address = collect([$b->PICKUP_ADDRESS, $b->PICKUP_POSTCODE, $b->PICKUP_CITY, $b->PICKUP_STATE])->filter()->implode(', ');
                $point = Geocoder::lookup($address);
                if (! $point) {
                    Cache::put('live_map_geocode_failed_'.$b->ID, true, now()->addDay());
                    return;
                }
                $b->update(['PICKUP_LATITUDE' => $point['lat'], 'PICKUP_LONGITUDE' => $point['lng']]);
            });
    }

    /** Same rule as the driver app: skip washing or drying when the customer did not order it. */
    private function skippedSteps(Booking $booking): array
    {
        $text = strtolower((string) preg_replace('/\(.*$/', '', (string) $booking->SERVICE_SUMMARY));
        $wash = str_contains($text, 'wash');
        $dry = str_contains($text, 'dry');
        if ($wash && ! $dry) return ['DRYING'];
        if ($dry && ! $wash) return ['WASHING'];
        return [];
    }
}
