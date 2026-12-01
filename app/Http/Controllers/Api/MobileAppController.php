<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppRating;
use App\Models\Booking;
use App\Models\BookingEarning;
use App\Models\BookingStatusHistory;
use App\Models\Customer;
use App\Models\CustomerWalletTransaction;
use App\Models\Driver;
use App\Models\LaundryLocation;
use App\Models\LaundryService;
use App\Models\Payment;
use App\Models\Report;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\FirebasePushService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MobileAppController extends Controller
{
    public function __construct(private readonly FirebasePushService $push)
    {
    }

    public function services(): JsonResponse
    {
        $services = LaundryService::where('SERVICE_NAME', '!=', 'Wash + Dry')->get()->map(fn ($service) => [
            'id' => $service->ID, 'name' => $service->SERVICE_NAME, 'description' => $service->DESCRIPTION,
            // Decimal database values are cast to numbers for Flutter's `num` parser.
            'price' => $this->startingPrice($service->ID), 'status' => $service->STATUS,
        ]);
        return response()->json($services);
    }

    public function pricing(): JsonResponse
    {
        return response()->json(['serviceFee' => $this->setting('service_fee', 7), 'deliveryFee' => $this->setting('delivery_fee', 7), 'pricePerKg' => 0, 'bagWeightKg' => $this->setting('bag_weight_kg', 14)]);
    }

    /** Live price preview for the customer: GET /mobile/pricing/quote?bagCount=2&serviceIds=1,2 */
    public function quote(Request $request): JsonResponse
    {
        $bags = (int) $request->query('bagCount', 0);
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('serviceIds', '')))));
        if ($bags <= 0 || ! $ids) return response()->json(['laundryFee' => 0, 'serviceFee' => $this->setting('service_fee', 7), 'deliveryFee' => $this->setting('delivery_fee', 7), 'totalAmount' => 0]);
        $p = $this->calculatePricing($bags, $ids);
        return response()->json(['laundryFee' => $p['laundryFee'], 'serviceFee' => $p['serviceFee'], 'deliveryFee' => $p['deliveryFee'], 'totalAmount' => $p['total']]);
    }

    /** Serves a proof photo (stored as a base64 data URI) as a real image so the chat can display it. */
    public function proofImage(string $publicId, string $type)
    {
        $booking = Booking::where('PUBLIC_ID', $publicId)->firstOrFail();
        $data = $type === 'pickup' ? $booking->PICKUP_PROOF_IMAGE : ($type === 'delivery' ? $booking->DELIVERY_PROOF_IMAGE : null);
        abort_if(! $data || ! preg_match('#^data:(image/[a-z+]+);base64,(.+)$#s', $data, $m), 404);
        return response(base64_decode($m[2]), 200, ['Content-Type' => $m[1], 'Cache-Control' => 'private, max-age=3600']);
    }

    public function customerBookings(User $user): JsonResponse
    {
        $customer = $this->customer($user);
        return response()->json($customer->bookings()->with(['customer.user', 'driver.user'])->latest('CREATED_AT')->get()->map(fn ($booking) => $this->bookingResponse($booking, $this->unread($booking, $user))));
    }

    public function customerMoneySummary(User $user): JsonResponse
    {
        $customer = $this->customer($user);
        $spending = Payment::whereHas('booking', fn ($query) => $query->where('CUSTOMER_ID', $customer->ID))->where('PAYMENT_STATUS', 'PAID')->sum('AMOUNT');
        return response()->json(['totalSpending' => (float) $spending, 'walletBalance' => $this->walletBalance($customer)]);
    }

    public function createBooking(Request $request, User $user): JsonResponse
    {
        $customer = $this->customer($user);
        // A customer must save a card or online banking account before booking.
        if (! DB::table('CUSTOMER_PAYMENT_METHODS')->where('CUSTOMER_ID', $customer->ID)->exists()) {
            $this->fail('Please add a card or online banking account in Settings > Payment management before making a booking.');
        }
        $data = $request->validate([
            'serviceId' => ['nullable', 'integer'], 'serviceIds' => ['nullable', 'array'], 'serviceIds.*' => ['integer'],
            'pickupAddress' => ['required', 'string'], 'pickupPostcode' => ['required', 'string'],
            'pickupCity' => ['required', 'string'], 'pickupState' => ['required', 'string'],
            'pickupLatitude' => ['nullable', 'numeric'], 'pickupLongitude' => ['nullable', 'numeric'],
            'pickupDateTime' => ['nullable', 'date'], 'method' => ['nullable', 'string'],
            'bagCount' => ['required', 'integer', 'min:1', 'max:20'],
        ]);
        // If a payment method is sent, the booking is only saved when the payment succeeds.
        $method = strtoupper((string) ($data['method'] ?? ''));
        $ids = array_values(array_unique($data['serviceIds'] ?? (isset($data['serviceId']) ? [$data['serviceId']] : [])));
        if (! $ids) $this->fail('Please choose at least one service.');
        $services = LaundryService::whereIn('ID', $ids)->get();
        if ($services->count() !== count($ids)) $this->fail('One or more selected services were not found.');
        if ($services->contains(fn ($service) => strtoupper($service->STATUS) !== 'ACTIVE')) $this->fail('One or more selected services are currently unavailable.');

        $booking = DB::transaction(function () use ($customer, $data, $services, $method) {
            $bags = (int) $data['bagCount'];
            $p = $this->calculatePricing($bags, $services->pluck('ID')->all());
            $laundryFee = $p['laundryFee'];
            $serviceFee = $p['serviceFee'];
            $deliveryFee = $p['deliveryFee'];
            $booking = Booking::create([
                'BOOKING_NO' => 'CC-'.now()->format('YmdHisv'), 'PUBLIC_ID' => (string) str()->uuid(),
                'CUSTOMER_ID' => $customer->ID, 'PICKUP_ADDRESS' => trim($data['pickupAddress']),
                'PICKUP_POSTCODE' => $data['pickupPostcode'], 'PICKUP_CITY' => $data['pickupCity'], 'PICKUP_STATE' => $data['pickupState'],
                'PICKUP_LATITUDE' => $data['pickupLatitude'] ?? null, 'PICKUP_LONGITUDE' => $data['pickupLongitude'] ?? null,
                'PICKUP_DATE_TIME' => $data['pickupDateTime'] ?? null, 'SERVICE_SUMMARY' => $services->pluck('SERVICE_NAME')->join(', ').' ('.$bags.($bags === 1 ? ' bag' : ' bags').')',
                'BOOKING_STATUS' => 'PENDING_PAYMENT', 'LAUNDRY_FEE' => $laundryFee, 'SERVICE_FEE' => $serviceFee,
                'DELIVERY_FEE' => $deliveryFee, 'TOTAL_AMOUNT' => $p['total'], 'CREATED_AT' => now(),
                'BAG_COUNT' => $bags, 'LAUNDRY_COST' => $p['laundryCost'], 'DRIVER_SHARE' => $p['driverEarning'], 'ADMIN_SHARE' => $p['adminEarning'],
            ]);
            Payment::create(['BOOKING_ID' => $booking->ID, 'PAYMENT_METHOD' => 'Mobile Mock Payment', 'PAYMENT_STATUS' => 'UNPAID', 'AMOUNT' => $booking->TOTAL_AMOUNT]);
            $this->history($booking, 'PENDING_PAYMENT', 'Booking created from mobile app.', $customer->user);
            if ($method !== '') $this->settlePayment($booking, $customer, $method);
            return $booking;
        });
        if ($method !== '') $this->push->sendToActiveDrivers('New CoolClean job available', $booking->BOOKING_NO.' is paid and waiting for pickup.', ['type' => 'NEW_JOB', 'bookingId' => $booking->ID]);
        $booking->load(['customer.user', 'driver.user']);
        return response()->json($this->bookingResponse($booking));
    }

    public function payBooking(Request $request, User $user, Booking $booking): JsonResponse
    {
        $customer = $this->ownsCustomerBooking($user, $booking);
        if ($booking->BOOKING_STATUS !== 'PENDING_PAYMENT') $this->fail('This booking is not waiting for payment.');
        $method = strtoupper((string) $request->input('method', ''));
        DB::transaction(fn () => $this->settlePayment($booking, $customer, $method));
        $this->push->sendToActiveDrivers('New CoolClean job available', $booking->BOOKING_NO.' is paid and waiting for pickup.', ['type' => 'NEW_JOB', 'bookingId' => $booking->ID]);
        return response()->json($this->bookingResponse($booking->fresh(['customer.user', 'driver.user'])));
    }

    /** Marks the booking as paid. method: WALLET | CARD | ONLINE_BANKING (empty = wallet if enough, else mock). */
    private function settlePayment(Booking $booking, Customer $customer, string $method): void
    {
        if ($method === 'WALLET' && $this->walletBalance($customer) < (float) $booking->TOTAL_AMOUNT) $this->fail('Your wallet balance is not enough. Please top up first.');
        $labels = ['CARD' => 'Credit/Debit Card', 'ONLINE_BANKING' => 'Online Banking'];
        $useWallet = $method === '' ? $this->walletBalance($customer) >= (float) $booking->TOTAL_AMOUNT : $method === 'WALLET';
        $booking->payment()->update([
            'PAYMENT_METHOD' => $useWallet ? 'Customer Wallet' : ($labels[$method] ?? 'Mobile Mock Payment'), 'PAYMENT_STATUS' => 'PAID',
            'TRANSACTION_REF' => ($useWallet ? 'WALLET-' : 'MOB-').$booking->BOOKING_NO, 'PAID_AT' => now(),
        ]);
        if ($useWallet) CustomerWalletTransaction::create(['CUSTOMER_ID' => $customer->ID, 'BOOKING_ID' => $booking->ID, 'TRANSACTION_TYPE' => 'DEBIT', 'AMOUNT' => $booking->TOTAL_AMOUNT, 'REMARKS' => 'Wallet payment for '.$booking->BOOKING_NO.'.', 'CREATED_AT' => now()]);
        $booking->update(['BOOKING_STATUS' => 'PAID_WAITING_DRIVER']);
        $this->history($booking, 'PAID_WAITING_DRIVER', $useWallet ? 'Payment completed using customer wallet.' : 'Mock payment completed from mobile app.', $customer->user);
    }

    public function topUpWallet(Request $request, User $user): JsonResponse
    {
        $customer = $this->customer($user);
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:1', 'max:1000'], 'paymentMethodId' => ['required', 'integer']]);
        // A top-up must be paid with one of the customer's own saved cards / bank accounts.
        $method = DB::table('CUSTOMER_PAYMENT_METHODS')->where('ID', $data['paymentMethodId'])->where('CUSTOMER_ID', $customer->ID)->first();
        if (! $method) $this->fail('Please add and choose a card or bank account before topping up.');
        CustomerWalletTransaction::create([
            'CUSTOMER_ID' => $customer->ID, 'TRANSACTION_TYPE' => 'CREDIT', 'AMOUNT' => $data['amount'],
            'REMARKS' => 'Wallet top-up via '.$method->PROVIDER.' ****'.$method->LAST4.'.', 'CREATED_AT' => now(),
        ]);
        $this->push->sendToUser($user, 'Top-up successful', 'RM '.number_format((float) $data['amount'], 2).' was added to your wallet.', ['type' => 'WALLET']);
        return response()->json(['walletBalance' => $this->walletBalance($customer)]);
    }

    public function cancelCustomerBooking(User $user, Booking $booking): JsonResponse
    {
        $customer = $this->ownsCustomerBooking($user, $booking);
        if (! in_array($booking->BOOKING_STATUS, ['PENDING_PAYMENT', 'PAID_WAITING_DRIVER'], true)) $this->fail('Customer cancellation is only available before a driver accepts the booking.');
        DB::transaction(function () use ($booking, $customer) {
            if ($booking->payment?->PAYMENT_STATUS === 'PAID') {
                $booking->payment->update(['PAYMENT_STATUS' => 'REFUNDED']);
                CustomerWalletTransaction::create(['CUSTOMER_ID' => $customer->ID, 'BOOKING_ID' => $booking->ID, 'TRANSACTION_TYPE' => 'CREDIT', 'AMOUNT' => $booking->TOTAL_AMOUNT, 'REMARKS' => 'Refund for '.$booking->BOOKING_NO.'.', 'CREATED_AT' => now()]);
            }
            $booking->update(['BOOKING_STATUS' => 'CANCELLED']);
            $this->history($booking, 'CANCELLED', 'Customer cancelled before driver acceptance.', $customer->user);
        });
        return response()->json($this->bookingResponse($booking->fresh(['customer.user', 'driver.user'])));
    }

    public function availableJobs(User $user): JsonResponse
    {
        $driver = $this->driver($user);
        // Requests this driver rejected stay hidden for THIS driver only.
        $rejectedIds = DB::table('DRIVER_REJECTED_BOOKINGS')->where('DRIVER_ID', $driver->ID)->pluck('BOOKING_ID');
        $jobs = Booking::with(['customer.user', 'driver.user'])->where('BOOKING_STATUS', 'PAID_WAITING_DRIVER')->whereNull('DRIVER_ID')->whereNotIn('ID', $rejectedIds)->latest('CREATED_AT')->get()
            ->map(fn ($booking) => $this->bookingResponse($booking, 0, $this->distance($driver, $booking)) + ['driverEarning' => $this->driverShare($booking)])->filter(fn ($booking) => $booking['distanceKm'] === null || $booking['distanceKm'] <= 30)->values();
        return response()->json($jobs);
    }

    public function driverJobs(User $user): JsonResponse
    {
        $driver = $this->driver($user);
        return response()->json($driver->bookings()->with(['customer.user', 'driver.user'])->latest('CREATED_AT')->get()->map(fn ($booking) => $this->bookingResponse($booking, $this->unread($booking, $user)) + ['driverEarning' => $this->driverShare($booking)]));
    }

    public function driverBankAccounts(User $user): JsonResponse
    {
        $driver = $this->driver($user);
        return response()->json($this->bankAccountList($driver->ID));
    }

    public function addDriverBankAccount(Request $request, User $user): JsonResponse
    {
        $driver = $this->driver($user);
        $data = $request->validate([
            'bankName' => ['required', 'string', 'max:60'],
            'accountNumber' => ['required', 'digits_between:8,20'],
        ]);
        $query = DB::table('DRIVER_BANK_ACCOUNTS')->where('DRIVER_ID', $driver->ID);
        if ((clone $query)->count() >= 5) $this->fail('You can save up to 5 bank accounts. Delete one first.');
        if ((clone $query)->where('BANK_NAME', $data['bankName'])->where('ACCOUNT_NUMBER', $data['accountNumber'])->exists()) $this->fail('This bank account is already saved.');
        DB::table('DRIVER_BANK_ACCOUNTS')->insert(['DRIVER_ID' => $driver->ID, 'BANK_NAME' => $data['bankName'], 'ACCOUNT_NUMBER' => $data['accountNumber'], 'CREATED_AT' => now()]);
        return response()->json($this->bankAccountList($driver->ID));
    }

    public function deleteDriverBankAccount(User $user, int $accountId): JsonResponse
    {
        $driver = $this->driver($user);
        DB::table('DRIVER_BANK_ACCOUNTS')->where('ID', $accountId)->where('DRIVER_ID', $driver->ID)->delete();
        return response()->json($this->bankAccountList($driver->ID));
    }

    // ---- Customer saved payment methods (mock: only the LAST 4 digits are stored, never a full number or CVV) ----
    public function customerPaymentMethods(User $user): JsonResponse
    {
        $customer = $this->customer($user);
        return response()->json($this->paymentMethodList($customer->ID));
    }

    public function addCustomerPaymentMethod(Request $request, User $user): JsonResponse
    {
        $customer = $this->customer($user);
        $data = $request->validate([
            'type' => ['required', 'in:CARD,ONLINE_BANKING'],
            'provider' => ['required', 'string', 'max:60'],
            'holderName' => ['nullable', 'string', 'max:80'],
            'last4' => ['required', 'digits:4'],
            'expiry' => ['nullable', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/'],
        ]);
        if ($data['type'] === 'CARD') {
            if (empty($data['holderName'])) $this->fail('Enter the name on the card.');
            if (empty($data['expiry'])) $this->fail('Enter the card expiry date (MM/YY).');
            [$month, $year] = array_map('intval', explode('/', $data['expiry']));
            if (\Carbon\Carbon::create(2000 + $year, $month, 1)->endOfMonth()->isPast()) $this->fail('This card has expired.');
        }
        $query = DB::table('CUSTOMER_PAYMENT_METHODS')->where('CUSTOMER_ID', $customer->ID);
        if ((clone $query)->count() >= 5) $this->fail('You can save up to 5 payment methods. Delete one first.');
        if ((clone $query)->where('TYPE', $data['type'])->where('PROVIDER', $data['provider'])->where('LAST4', $data['last4'])->exists()) $this->fail('This payment method is already saved.');
        $isFirst = ! (clone $query)->exists();
        DB::table('CUSTOMER_PAYMENT_METHODS')->insert([
            'CUSTOMER_ID' => $customer->ID, 'TYPE' => $data['type'], 'PROVIDER' => $data['provider'],
            'HOLDER_NAME' => $data['type'] === 'CARD' ? trim($data['holderName']) : null,
            'LAST4' => $data['last4'], 'EXPIRY' => $data['type'] === 'CARD' ? $data['expiry'] : null,
            'IS_DEFAULT' => $isFirst ? 1 : 0, 'CREATED_AT' => now(),
        ]);
        return response()->json($this->paymentMethodList($customer->ID));
    }

    public function deleteCustomerPaymentMethod(User $user, int $methodId): JsonResponse
    {
        $customer = $this->customer($user);
        $row = DB::table('CUSTOMER_PAYMENT_METHODS')->where('ID', $methodId)->where('CUSTOMER_ID', $customer->ID)->first();
        if ($row) {
            DB::table('CUSTOMER_PAYMENT_METHODS')->where('ID', $methodId)->delete();
            // If the default was deleted, the oldest remaining one becomes the default.
            if ($row->IS_DEFAULT) {
                $next = DB::table('CUSTOMER_PAYMENT_METHODS')->where('CUSTOMER_ID', $customer->ID)->orderBy('ID')->first();
                if ($next) DB::table('CUSTOMER_PAYMENT_METHODS')->where('ID', $next->ID)->update(['IS_DEFAULT' => 1]);
            }
        }
        return response()->json($this->paymentMethodList($customer->ID));
    }

    public function setDefaultCustomerPaymentMethod(User $user, int $methodId): JsonResponse
    {
        $customer = $this->customer($user);
        if (! DB::table('CUSTOMER_PAYMENT_METHODS')->where('ID', $methodId)->where('CUSTOMER_ID', $customer->ID)->exists()) $this->fail('Payment method not found.', 404);
        DB::transaction(function () use ($customer, $methodId) {
            DB::table('CUSTOMER_PAYMENT_METHODS')->where('CUSTOMER_ID', $customer->ID)->update(['IS_DEFAULT' => 0]);
            DB::table('CUSTOMER_PAYMENT_METHODS')->where('ID', $methodId)->update(['IS_DEFAULT' => 1]);
        });
        return response()->json($this->paymentMethodList($customer->ID));
    }

    private function paymentMethodList($customerId): array
    {
        return DB::table('CUSTOMER_PAYMENT_METHODS')->where('CUSTOMER_ID', $customerId)->orderByDesc('IS_DEFAULT')->orderBy('ID')->get()
            ->map(fn ($m) => [
                'id' => (int) $m->ID, 'type' => $m->TYPE, 'provider' => $m->PROVIDER, 'holderName' => $m->HOLDER_NAME,
                'last4' => $m->LAST4, 'expiry' => $m->EXPIRY, 'isDefault' => (bool) $m->IS_DEFAULT,
            ])->all();
    }

    private function bankAccountList($driverId): array
    {
        return DB::table('DRIVER_BANK_ACCOUNTS')->where('DRIVER_ID', $driverId)->orderBy('ID')->get()
            ->map(fn ($a) => ['id' => (int) $a->ID, 'bankName' => $a->BANK_NAME, 'accountNumber' => $a->ACCOUNT_NUMBER])->all();
    }

    public function driverCheckout(Request $request, User $user): JsonResponse
    {
        $driver = $this->driver($user);
        $data = $request->validate(['bankAccountId' => ['required', 'integer']]);
        $account = DB::table('DRIVER_BANK_ACCOUNTS')->where('ID', $data['bankAccountId'])->where('DRIVER_ID', $driver->ID)->first();
        if (! $account) $this->fail('Please choose one of your saved bank accounts.');
        // Mock payout: all PENDING earnings become PAID. Only the last 4 digits are stored.
        $reference = 'TRF-'.now()->format('YmdHis').'-'.strtoupper(preg_replace('/\s+/', '', $account->BANK_NAME)).'-****'.substr($account->ACCOUNT_NUMBER, -4);
        $amount = DB::transaction(function () use ($driver, $reference) {
            $pending = BookingEarning::whereHas('booking', fn ($q) => $q->where('DRIVER_ID', $driver->ID))
                ->where('PAYOUT_STATUS', 'PENDING')->lockForUpdate();
            $amount = round((float) (clone $pending)->sum('DRIVER_EARNING'), 2);
            if ($amount <= 0) $this->fail('There is no available amount to check out.');
            $pending->update(['PAYOUT_STATUS' => 'PAID', 'PAYOUT_REFERENCE' => $reference, 'PAID_AT' => now()]);
            return $amount;
        });
        $this->push->sendToUser($user, 'Payout successful', 'RM '.number_format($amount, 2).' was transferred to your bank account.', ['type' => 'PAYOUT']);
        return response()->json(['message' => 'Checkout successful', 'amount' => $amount, 'reference' => $reference]);
    }

    public function driverEarnings(User $user): JsonResponse
    {
        $driver = $this->driver($user);
        $query = BookingEarning::whereHas('booking', fn ($q) => $q->where('DRIVER_ID', $driver->ID));
        $earned = (float) $query->sum('DRIVER_EARNING');
        $paid = (float) (clone $query)->where('PAYOUT_STATUS', 'PAID')->sum('DRIVER_EARNING');
        return response()->json(['totalEarned' => $earned, 'totalPaid' => $paid, 'pendingPayout' => $earned - $paid]);
    }

    public function updateAvailability(Request $request, User $user): JsonResponse
    {
        $driver = $this->driver($user);
        $data = $request->validate(['availability' => ['required', 'in:ONLINE,OFFLINE']]);
        if ($data['availability'] === 'OFFLINE') {
            $active = $driver->bookings()->whereNotIn('BOOKING_STATUS', ['COMPLETED', 'CANCELLED'])->count();
            if ($active > 0) $this->fail('You still have '.$active.' active order(s). Please finish them before going offline.');
        }
        $driver->update(['AVAILABILITY_STATUS' => $data['availability']]);
        return response()->json(['id' => $driver->ID, 'availability' => $driver->AVAILABILITY_STATUS]);
    }

    /**
     * Read-only list of the active laundries (dobi) registered by the admin,
     * nearest first. When the driver's position (lat, lng) is sent, only laundries within 10 km are returned.
     */
    public function nearbyLaundries(Request $request): JsonResponse
    {
        $data = $request->validate(['lat' => ['nullable', 'numeric'], 'lng' => ['nullable', 'numeric']]);
        $lat = isset($data['lat']) ? (float) $data['lat'] : null;
        $lng = isset($data['lng']) ? (float) $data['lng'] : null;

        $rows = LaundryLocation::where('STATUS', 'ACTIVE')->get()->map(function ($l) use ($lat, $lng) {
            // The admin table has no coordinates yet: look the address up once and save it.
            if ($l->LATITUDE === null || $l->LONGITUDE === null) {
                $point = $this->geocodeAddress((string) $l->ADDRESS);
                if ($point) {
                    DB::table('LAUNDRY_LOCATIONS')->where('ID', $l->ID)->update(['LATITUDE' => $point['lat'], 'LONGITUDE' => $point['lng']]);
                    $l->LATITUDE = $point['lat'];
                    $l->LONGITUDE = $point['lng'];
                }
            }
            $km = null;
            if ($lat !== null && $lng !== null && $l->LATITUDE !== null && $l->LONGITUDE !== null) {
                $km = round($this->haversineKm($lat, $lng, (float) $l->LATITUDE, (float) $l->LONGITUDE), 1);
            }
            return ['id' => (int) $l->ID, 'name' => $l->NAME, 'address' => $l->ADDRESS, 'distanceKm' => $km];
        })->filter(function ($row) use ($lat, $lng) {
            // With the driver's position known, only show laundries within 10 km.
            if ($lat === null || $lng === null) return true;
            return $row['distanceKm'] !== null && $row['distanceKm'] <= 10;
        })->sort(function ($a, $b) {
            if ($a['distanceKm'] === null && $b['distanceKm'] === null) return strcmp((string) $a['name'], (string) $b['name']);
            if ($a['distanceKm'] === null) return 1;
            if ($b['distanceKm'] === null) return -1;
            return $a['distanceKm'] <=> $b['distanceKm'];
        })->values();

        return response()->json($rows);
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 6371 * 2 * atan2(sqrt($h), sqrt(1 - $h));
    }

    /** @return array{lat: float, lng: float}|null */
    private function geocodeAddress(string $address): ?array
    {
        return \App\Services\Geocoder::lookup($address);
    }

    /** The driver app reports its GPS position while online or on a job; the admin live map reads it. */
    public function updateLocation(Request $request, User $user): JsonResponse
    {
        $driver = $this->driver($user);
        $data = $request->validate(['lat' => ['required', 'numeric', 'between:-90,90'], 'lng' => ['required', 'numeric', 'between:-180,180']]);
        $driver->update(['CURRENT_LATITUDE' => round((float) $data['lat'], 7), 'CURRENT_LONGITUDE' => round((float) $data['lng'], 7), 'LAST_LOCATION_AT' => now()]);
        return response()->json(['message' => 'Location updated.']);
    }

    public function acceptJob(User $user, Booking $booking): JsonResponse
    {
        $driver = $this->driver($user);
        $active = $driver->bookings()->whereNotIn('BOOKING_STATUS', ['COMPLETED', 'CANCELLED'])->count();
        if ($active >= (int) $this->setting('driver.max-active-jobs', 5)) $this->fail('Maximum active jobs reached.');
        // First driver wins: lock the row so two drivers cannot both accept the same order.
        DB::transaction(function () use ($booking, $driver, $user) {
            $fresh = Booking::where('ID', $booking->ID)->lockForUpdate()->first();
            if (! $fresh || $fresh->DRIVER_ID || $fresh->BOOKING_STATUS !== 'PAID_WAITING_DRIVER') $this->fail('Sorry, another driver has already accepted this order.');
            $fresh->update(['DRIVER_ID' => $driver->ID, 'BOOKING_STATUS' => 'ACCEPTED_BY_DRIVER']);
            $this->history($fresh, 'ACCEPTED_BY_DRIVER', 'Driver accepted the job.', $user);
        });
        $booking = $booking->fresh(['customer.user', 'driver.user']);
        $this->push->sendToUser($booking->customer?->user, 'CoolClean booking accepted', $user->FULL_NAME.' accepted '.$booking->BOOKING_NO.'.', ['type' => 'BOOKING_UPDATE', 'bookingId' => $booking->ID]);
        return response()->json($this->bookingResponse($booking));
    }

    public function rejectJob(User $user, Booking $booking): JsonResponse
    {
        $driver = $this->driver($user);
        if ($booking->DRIVER_ID && (int) $booking->DRIVER_ID === (int) $driver->ID) {
            $this->fail('You already accepted this job. Cancel it instead.');
        }
        // Only hides the request for this driver. Other drivers still see it.
        DB::table('DRIVER_REJECTED_BOOKINGS')->insertOrIgnore([
            'DRIVER_ID' => $driver->ID,
            'BOOKING_ID' => $booking->ID,
            'CREATED_AT' => now(),
        ]);
        return response()->json(['message' => 'Request removed from your list.']);
    }

    public function updateJobStatus(Request $request, User $user, Booking $booking): JsonResponse
    {
        $driver = $this->ownsDriverBooking($user, $booking);
        $data = $request->validate(['status' => ['required', 'string'], 'proofImage' => ['nullable', 'string', 'max:1500000']]);
        $sequence = ['ACCEPTED_BY_DRIVER' => 'DRIVER_GOING_TO_CUSTOMER', 'DRIVER_GOING_TO_CUSTOMER' => 'CLOTHES_COLLECTED', 'CLOTHES_COLLECTED' => 'ARRIVED_AT_LAUNDRY', 'ARRIVED_AT_LAUNDRY' => 'WASHING', 'WASHING' => 'DRYING', 'DRYING' => 'READY_FOR_DELIVERY', 'READY_FOR_DELIVERY' => 'RETURNING_TO_CUSTOMER', 'RETURNING_TO_CUSTOMER' => 'COMPLETED'];
        $next = $sequence[$booking->BOOKING_STATUS] ?? null;
        // Skip the washing or drying step when the customer did not order it.
        $skip = $this->skippedSteps($booking);
        while ($next && in_array($next, $skip, true)) $next = $sequence[$next] ?? null;
        if (! $next || $data['status'] !== $next) $this->fail($next ? 'Next required status is '.$next.'.' : 'This job has no further driver progress.');
        $updates = ['BOOKING_STATUS' => $next];
        if (in_array($next, ['CLOTHES_COLLECTED', 'COMPLETED'], true)) {
            if (empty($data['proofImage']) || ! str_starts_with($data['proofImage'], 'data:image/')) $this->fail('A valid proof photo is required.');
            $updates[$next === 'CLOTHES_COLLECTED' ? 'PICKUP_PROOF_IMAGE' : 'DELIVERY_PROOF_IMAGE'] = $data['proofImage'];
            $updates[$next === 'CLOTHES_COLLECTED' ? 'PICKUP_PROOF_AT' : 'DELIVERY_PROOF_AT'] = now();
        }
        if ($next === 'COMPLETED') $updates['COMPLETED_AT'] = now();
        DB::transaction(function () use ($booking, $updates, $next, $user) {
            $booking->update($updates); $this->history($booking, $next, 'Updated from driver mobile app.', $user);
            if ($next === 'COMPLETED') $this->recordEarning($booking);
        });
        $this->push->sendToUser($booking->customer?->user, 'CoolClean status update', $booking->BOOKING_NO.' is now '.str_replace('_', ' ', $next).'.', ['type' => 'BOOKING_UPDATE', 'bookingId' => $booking->ID]);
        return response()->json($this->bookingResponse($booking->fresh(['customer.user', 'driver.user'])));
    }

    public function cancelDriverJob(Request $request, User $user, Booking $booking): JsonResponse
    {
        $driver = $this->ownsDriverBooking($user, $booking);
        $data = $request->validate(['remarks' => ['required', 'string', 'max:500']]);
        if (! in_array($booking->BOOKING_STATUS, ['ACCEPTED_BY_DRIVER', 'DRIVER_GOING_TO_CUSTOMER'], true)) $this->fail('Driver cancellation is only available before laundry is collected.');
        DB::transaction(function () use ($booking, $driver, $user, $data) {
            if ($booking->payment?->PAYMENT_STATUS === 'PAID') {
                $booking->payment->update(['PAYMENT_STATUS' => 'REFUNDED']);
                CustomerWalletTransaction::create(['CUSTOMER_ID' => $booking->CUSTOMER_ID, 'BOOKING_ID' => $booking->ID, 'TRANSACTION_TYPE' => 'CREDIT', 'AMOUNT' => $booking->TOTAL_AMOUNT, 'REMARKS' => 'Refund after driver cancellation.', 'CREATED_AT' => now()]);
            }
            $booking->update(['BOOKING_STATUS' => 'CANCELLED']);
            $this->history($booking, 'CANCELLED', 'Driver cancelled: '.$data['remarks'], $user);
        });
        $this->push->sendToUser($booking->customer?->user, 'Booking cancelled', $booking->BOOKING_NO.' was cancelled by the driver. Your payment was refunded to your wallet.', ['type' => 'BOOKING_UPDATE', 'bookingId' => $booking->ID]);
        return response()->json($this->bookingResponse($booking->fresh(['customer.user', 'driver.user'])));
    }

    public function customerHistory(User $user, Booking $booking): JsonResponse { $this->ownsCustomerBooking($user, $booking); $booking->update(['CUSTOMER_MESSAGES_SEEN_AT' => now()]); return response()->json($this->historyResponse($booking)); }
    public function driverHistory(User $user, Booking $booking): JsonResponse { $this->ownsDriverBooking($user, $booking); $booking->update(['DRIVER_MESSAGES_SEEN_AT' => now()]); return response()->json($this->historyResponse($booking)); }
    public function customerMessage(Request $request, User $user, Booking $booking): JsonResponse { $customer=$this->ownsCustomerBooking($user,$booking); if(!$booking->DRIVER_ID)$this->fail('A driver must accept this booking before messages can be sent.'); $result=$this->message($request,$booking,$customer->user); $this->push->sendToUser($booking->driver?->user,'New message from '.$customer->user->FULL_NAME,\Illuminate\Support\Str::limit((string)$request->input('message'),100),['type'=>'CHAT','bookingId'=>$booking->ID,'bookingNo'=>$booking->BOOKING_NO,'senderName'=>$customer->user->FULL_NAME]); return response()->json($result); }
    public function driverMessage(Request $request, User $user, Booking $booking): JsonResponse { $this->ownsDriverBooking($user,$booking); $result=$this->message($request,$booking,$user); $this->push->sendToUser($booking->customer?->user,'New message from '.$user->FULL_NAME,\Illuminate\Support\Str::limit((string)$request->input('message'),100),['type'=>'CHAT','bookingId'=>$booking->ID,'bookingNo'=>$booking->BOOKING_NO,'senderName'=>$user->FULL_NAME]); return response()->json($result); }

    public function rateBooking(Request $request, User $user, Booking $booking): JsonResponse
    {
        $customer = $this->ownsCustomerBooking($user, $booking);
        if ($booking->BOOKING_STATUS !== 'COMPLETED') $this->fail('Rating is available after booking is completed.');
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:1000']]);
        $booking->update(['CUSTOMER_RATING' => $data['rating'], 'CUSTOMER_COMMENT' => $data['comment'] ?? null, 'RATED_AT' => now()]);
        $this->history($booking, 'COMPLETED', 'Customer rated driver '.$data['rating'].'/5.', $customer->user);
        return response()->json($this->bookingResponse($booking->fresh(['customer.user', 'driver.user'])));
    }

    /** The driver rates the customer after finishing a job (1-5 stars + optional comment). Admin sees it on the Reports page. */
    public function rateCustomer(Request $request, User $user, Booking $booking): JsonResponse
    {
        $this->ownsDriverBooking($user, $booking);
        if ($booking->BOOKING_STATUS !== 'COMPLETED') $this->fail('You can rate the customer after the job is completed.');
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:1000']]);
        $booking->update(['DRIVER_RATING' => $data['rating'], 'DRIVER_COMMENT' => $data['comment'] ?? null, 'DRIVER_RATED_AT' => now()]);
        return response()->json($this->bookingResponse($booking->fresh(['customer.user', 'driver.user'])));
    }

    /**
     * The user's own average star rating, shown on their app home page.
     * Driver: average of the stars customers gave them. Customer: average of the stars drivers gave them.
     */
    public function ratingSummary(User $user): JsonResponse
    {
        $query = null;
        $column = null;
        if ($user->ROLE === 'DRIVER' && $user->driver) {
            $query = Booking::where('DRIVER_ID', $user->driver->ID);
            $column = 'CUSTOMER_RATING';
        } elseif ($user->ROLE === 'CUSTOMER' && $user->customer) {
            $query = Booking::where('CUSTOMER_ID', $user->customer->ID);
            $column = 'DRIVER_RATING';
        }
        if ($query === null) return response()->json(['average' => null, 'count' => 0]);

        $query->whereNotNull($column);
        $count = (clone $query)->count();
        return response()->json([
            'average' => $count ? round((float) (clone $query)->avg($column), 1) : null,
            'count' => $count,
        ]);
    }

    /** Current account status. The driver app checks this regularly so a suspended or blocked driver is logged out of the app. */
    public function accountStatus(User $user): JsonResponse
    {
        return response()->json([
            'status' => $user->STATUS,
            'reason' => in_array($user->STATUS, ['SUSPENDED', 'BLOCKED'], true) ? $user->STATUS_REASON : null,
        ]);
    }

    /** Can this customer rate the app yet (needs at least one completed order), and have they already? */
    public function appRatingStatus(User $user): JsonResponse
    {
        $customer = $this->customer($user);
        $rating = AppRating::where('USER_ID', $user->ID)->first();
        return response()->json([
            'eligible' => Booking::where('CUSTOMER_ID', $customer->ID)->where('BOOKING_STATUS', 'COMPLETED')->exists(),
            'rated' => $rating !== null,
            'rating' => $rating?->RATING,
            'comment' => $rating?->COMMENT,
        ]);
    }

    /** The customer rates the app (1-5 stars + optional comment). One rating per user; sending again updates it. */
    public function rateApp(Request $request, User $user): JsonResponse
    {
        $customer = $this->customer($user);
        if (!Booking::where('CUSTOMER_ID', $customer->ID)->where('BOOKING_STATUS', 'COMPLETED')->exists()) {
            $this->fail('You can rate the app after your first completed order.');
        }
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:1000']]);
        $existing = AppRating::where('USER_ID', $user->ID)->first();
        if ($existing) {
            $existing->update(['RATING' => $data['rating'], 'COMMENT' => $data['comment'] ?? null, 'UPDATED_AT' => now()]);
        } else {
            AppRating::create(['USER_ID' => $user->ID, 'RATING' => $data['rating'], 'COMMENT' => $data['comment'] ?? null, 'CREATED_AT' => now(), 'UPDATED_AT' => now()]);
        }
        return response()->json(['message' => 'Thanks for rating CoolClean!']);
    }

    /** A customer or driver reports a problem to the admin, optionally about one of their bookings. */
    public function submitReport(Request $request, User $user): JsonResponse
    {
        $role = $this->reporterRole($user);
        $data = $request->validate([
            'category' => ['nullable', 'string', 'in:'.implode(',', Report::CATEGORIES)],
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'bookingId' => ['nullable', 'integer'],
            'photo' => ['nullable', 'string', 'max:1500000'],
        ]);
        if (! empty($data['photo']) && ! preg_match('#^data:image/(jpeg|png|webp);base64,#', $data['photo'])) {
            $this->fail('The photo must be a JPEG, PNG or WebP image.');
        }

        $bookingId = null;
        if (! empty($data['bookingId'])) {
            $booking = Booking::find($data['bookingId']) ?? $this->fail('Booking was not found.', 404);
            if ($role === 'CUSTOMER') $this->ownsCustomerBooking($user, $booking);
            else $this->ownsDriverBooking($user, $booking);
            $bookingId = $booking->ID;
        }

        $report = Report::create([
            'REPORTER_USER_ID' => $user->ID,
            'REPORTER_ROLE' => $role,
            'BOOKING_ID' => $bookingId,
            'CATEGORY' => $data['category'] ?? 'OTHER',
            'SUBJECT' => trim($data['subject']),
            'DESCRIPTION' => trim($data['description']),
            'PHOTO_IMAGE' => ! empty($data['photo']) ? $data['photo'] : null,
            'STATUS' => 'OPEN',
            'CREATED_AT' => now(),
        ]);

        return response()->json($this->reportResponse($report->load('booking')), 201);
    }

    /** The reports this customer or driver has sent, newest first, with the admin's status and remarks. */
    public function userReports(User $user): JsonResponse
    {
        $this->reporterRole($user);
        // The photo itself is not loaded here (it is big); HAS_PHOTO only says whether one is attached.
        return response()->json(Report::with('booking')
            ->select(['ID', 'REPORTER_USER_ID', 'REPORTER_ROLE', 'BOOKING_ID', 'CATEGORY', 'SUBJECT', 'DESCRIPTION', 'STATUS', 'ADMIN_REMARKS', 'HANDLED_BY_USER_ID', 'CREATED_AT', 'UPDATED_AT', 'RESOLVED_AT'])
            ->selectRaw('(PHOTO_IMAGE IS NOT NULL) AS HAS_PHOTO')
            ->where('REPORTER_USER_ID', $user->ID)->latest('CREATED_AT')->get()->map(fn ($r) => $this->reportResponse($r)));
    }

    private function reporterRole(User $user): string
    {
        if ($user->ROLE === 'CUSTOMER') { $this->customer($user); return 'CUSTOMER'; }
        if ($user->ROLE === 'DRIVER') { $this->driver($user); return 'DRIVER'; }
        $this->fail('Reports can only be sent from customer or driver accounts.', 403);
    }

    private function reportResponse(Report $r): array
    {
        return ['id' => $r->ID, 'category' => $r->CATEGORY, 'subject' => $r->SUBJECT, 'description' => $r->DESCRIPTION, 'status' => $r->STATUS, 'adminRemarks' => $r->ADMIN_REMARKS, 'bookingId' => $r->BOOKING_ID, 'bookingNo' => $r->booking?->BOOKING_NO, 'hasPhoto' => (bool) ($r->HAS_PHOTO ?? ! empty($r->PHOTO_IMAGE)), 'createdAt' => $r->CREATED_AT?->toISOString(), 'resolvedAt' => $r->RESOLVED_AT?->toISOString()];
    }

    public function updateProfile(Request $request, User $user): JsonResponse
    {
        if (! in_array($user->ROLE, ['CUSTOMER','DRIVER'], true)) $this->fail('Mobile profile is only available for customer and driver accounts.', 403);
        $data = $request->validate(['fullName'=>['required','string'],'phone'=>['nullable','string'],'defaultAddress'=>['nullable'],'defaultPostcode'=>['nullable'],'defaultCity'=>['nullable'],'defaultState'=>['nullable'],'vehicleType'=>['nullable'],'vehiclePlate'=>['nullable']]);
        $user->update(['FULL_NAME'=>$data['fullName'],'PHONE'=>$data['phone']??null]);
        if($user->ROLE==='CUSTOMER')$user->customer->update(['DEFAULT_ADDRESS'=>$data['defaultAddress']??null,'DEFAULT_POSTCODE'=>$data['defaultPostcode']??null,'DEFAULT_CITY'=>$data['defaultCity']??null,'DEFAULT_STATE'=>$data['defaultState']??null]);
        else $user->driver->update(['VEHICLE_TYPE'=>$data['vehicleType']??null,'VEHICLE_PLATE'=>$data['vehiclePlate']??null]);
        return response()->json(['id'=>$user->ID,'fullName'=>$user->FULL_NAME,'email'=>$user->EMAIL,'phone'=>$user->PHONE,'role'=>$user->ROLE,'status'=>$user->STATUS,'defaultAddress'=>$user->customer?->DEFAULT_ADDRESS,'defaultPostcode'=>$user->customer?->DEFAULT_POSTCODE,'defaultCity'=>$user->customer?->DEFAULT_CITY,'defaultState'=>$user->customer?->DEFAULT_STATE,'vehicleType'=>$user->driver?->VEHICLE_TYPE,'vehiclePlate'=>$user->driver?->VEHICLE_PLATE]);
    }

    public function registerDeviceToken(Request $request, User $user): JsonResponse { $data=$request->validate(['token'=>['required','string']]); /* one phone = one account: the newest login owns the token */ User::where('FCM_TOKEN',$data['token'])->where('ID','!=',$user->ID)->update(['FCM_TOKEN'=>null]); $user->update(['FCM_TOKEN'=>$data['token'],'FCM_TOKEN_UPDATED_AT'=>now()]); return response()->json(['message'=>'Device token registered.']); }
    public function unregisterDeviceToken(User $user): JsonResponse { $user->update(['FCM_TOKEN'=>null,'FCM_TOKEN_UPDATED_AT'=>now()]); return response()->json(['message'=>'Device token removed.']); }
    public function changePassword(Request $request, User $user): JsonResponse { $data=$request->validate(['currentPassword'=>['required'],'newPassword'=>['required','min:8'],'confirmPassword'=>['required','same:newPassword']]); if(!Hash::check($data['currentPassword'],$user->getAuthPassword()))$this->fail('Current password is not correct.'); $user->update(['PASSWORD_HASH'=>Hash::make($data['newPassword'])]); return response()->json(['message'=>'Password updated.']); }

    private function customer(User $user): Customer { if($user->ROLE!=='CUSTOMER'||$user->STATUS!=='ACTIVE')$this->fail('Customer account is not active.',403); return $user->customer ?? tap(null,fn()=>$this->fail('Customer profile was not found.',404)); }
    private function driver(User $user): Driver { if($user->ROLE!=='DRIVER'||$user->STATUS!=='ACTIVE')$this->fail('Driver account must be approved first.',403); return $user->driver ?? tap(null,fn()=>$this->fail('Driver profile was not found.',404)); }
    private function ownsCustomerBooking(User $user, Booking $booking): Customer { $customer=$this->customer($user); if($booking->CUSTOMER_ID!==$customer->ID)$this->fail('This booking does not belong to this customer.',403); return $customer; }
    private function ownsDriverBooking(User $user, Booking $booking): Driver { $driver=$this->driver($user); if($booking->DRIVER_ID!==$driver->ID)$this->fail('This job is not assigned to this driver.',403); return $driver; }
    private function history(Booking $booking,string $status,string $remarks,?User $user): BookingStatusHistory { return BookingStatusHistory::create(['BOOKING_ID'=>$booking->ID,'STATUS'=>$status,'REMARKS'=>$remarks,'UPDATED_BY_USER_ID'=>$user?->ID,'UPDATED_AT'=>now()]); }
    private function historyResponse(Booking $booking) { return $booking->statusHistory()->with('updatedBy')->oldest('UPDATED_AT')->get()->map(fn($h)=>['status'=>$h->STATUS,'remarks'=>$h->REMARKS,'updatedBy'=>$h->updatedBy?->FULL_NAME,'updatedByRole'=>$h->updatedBy?->ROLE,'updatedAt'=>$h->UPDATED_AT?->toISOString(),'proofPath'=>$this->proofPath($booking,$h->STATUS)]); }
    /** Path of the driver's proof photo for this status (shown in the chat), or null. */
    private function proofPath(Booking $booking,string $status): ?string
    {
        if ($status==='CLOTHES_COLLECTED' && $booking->PICKUP_PROOF_IMAGE) return '/mobile/proof/'.$booking->PUBLIC_ID.'/pickup';
        if ($status==='COMPLETED' && $booking->DELIVERY_PROOF_IMAGE) return '/mobile/proof/'.$booking->PUBLIC_ID.'/delivery';
        return null;
    }
    private function message(Request $request,Booking $booking,User $user): array { $data=$request->validate(['message'=>['required','string','max:500']]); $h=$this->history($booking,'MESSAGE',trim($data['message']),$user); return ['status'=>$h->STATUS,'remarks'=>$h->REMARKS,'updatedBy'=>$user->FULL_NAME,'updatedByRole'=>$user->ROLE,'updatedAt'=>$h->UPDATED_AT->toISOString()]; }
    private function unread(Booking $booking,User $user): int { $seen=$user->ROLE==='CUSTOMER'?$booking->CUSTOMER_MESSAGES_SEEN_AT:$booking->DRIVER_MESSAGES_SEEN_AT; return $booking->statusHistory()->where('STATUS','MESSAGE')->where('UPDATED_BY_USER_ID','!=',$user->ID)->when($seen,fn($q)=>$q->where('UPDATED_AT','>',$seen))->count(); }
    private function walletBalance(Customer $customer): float { $credit=(float)$customer->walletTransactions()->where('TRANSACTION_TYPE','CREDIT')->sum('AMOUNT'); $debit=(float)$customer->walletTransactions()->where('TRANSACTION_TYPE','DEBIT')->sum('AMOUNT'); return $credit-$debit; }
    private function setting(string $key,float $default): float { return (float)(SystemSetting::find($key)?->SETTING_VALUE ?? $default); }
    /** What the driver earns from this booking (stored at booking time; old bookings use the old formula). */
    private function driverShare(Booking $booking): float
    {
        if ($booking->DRIVER_SHARE !== null) return round((float) $booking->DRIVER_SHARE, 2);
        $servicePct = $this->setting('driver_service_fee_share', 20);
        $deliveryPct = $this->setting('driver_delivery_fee_share', 100);
        return round(((float) $booking->SERVICE_FEE * $servicePct / 100) + ((float) $booking->DELIVERY_FEE * $deliveryPct / 100), 2);
    }

    /** The driver's cost for ONE bag of this service (set by admin on the Services page). */
    private function costPerBag(int $serviceId): float
    {
        return (float) (DB::table('SERVICES')->where('ID', $serviceId)->value('COST_PER_BAG') ?? 0);
    }

    /** Customer price for one bag of this service (cost + markup). */
    private function startingPrice(int $serviceId): float
    {
        return round($this->costPerBag($serviceId) * (1 + $this->setting('markup_percent', 50) / 100), 2);
    }

    /** One place that decides every amount: customer price, driver earning, admin earning. */
    private function calculatePricing(int $bags, array $serviceIds): array
    {
        $cost = 0.0;
        foreach ($serviceIds as $id) $cost += $this->costPerBag((int) $id) * $bags;
        $cost = round($cost, 2);
        $markup = $this->setting('markup_percent', 50);
        $laundryFee = round($cost * (1 + $markup / 100), 2);
        $revenue = round($laundryFee - $cost, 2);
        $adminRevenue = round($revenue * $this->setting('revenue_admin_share', 80) / 100, 2);
        $driverRevenue = round($revenue - $adminRevenue, 2);
        $serviceFee = round($this->setting('service_fee', 7), 2);
        $deliveryFee = round($this->setting('delivery_fee', 7), 2);
        $serviceAdmin = round($serviceFee * $this->setting('service_fee_admin_share', 70) / 100, 2);
        $serviceDriver = round($serviceFee - $serviceAdmin, 2);
        return [
            'laundryCost' => $cost, 'laundryFee' => $laundryFee, 'serviceFee' => $serviceFee, 'deliveryFee' => $deliveryFee,
            'total' => round($laundryFee + $serviceFee + $deliveryFee, 2),
            'driverEarning' => round($cost + $driverRevenue + $serviceDriver + $deliveryFee, 2),
            'adminEarning' => round($adminRevenue + $serviceAdmin, 2),
        ];
    }
    private function recordEarning(Booking $booking): void
    {
        if (BookingEarning::where('BOOKING_ID', $booking->ID)->exists()) return;
        $driver = $this->driverShare($booking);
        $total = (float) $booking->TOTAL_AMOUNT;
        $admin = $booking->ADMIN_SHARE !== null ? round((float) $booking->ADMIN_SHARE, 2) : round($total - $driver, 2);
        BookingEarning::create([
            'BOOKING_ID' => $booking->ID, 'BOOKING_AMOUNT' => $total,
            'DRIVER_PERCENTAGE' => $total > 0 ? round($driver / $total * 100, 2) : 0,
            'ADMIN_PERCENTAGE' => $total > 0 ? round($admin / $total * 100, 2) : 0,
            'DRIVER_EARNING' => $driver, 'ADMIN_EARNING' => $admin, 'EARNED_AT' => now(), 'PAYOUT_STATUS' => 'PENDING',
        ]);
    }
    private function distance(Driver $driver,Booking $booking): ?float { if($driver->CURRENT_LATITUDE===null||$booking->PICKUP_LATITUDE===null)return null; $lat1=deg2rad((float)$driver->CURRENT_LATITUDE);$lat2=deg2rad((float)$booking->PICKUP_LATITUDE);$dlat=$lat2-$lat1;$dlon=deg2rad((float)$booking->PICKUP_LONGITUDE-(float)$driver->CURRENT_LONGITUDE);$a=sin($dlat/2)**2+cos($lat1)*cos($lat2)*sin($dlon/2)**2;return round(6371*2*atan2(sqrt($a),sqrt(1-$a)),2); }
    private function bookingResponse(Booking $b,int $unread=0,?float $distance=null): array { return ['id'=>$b->ID,'bookingNo'=>$b->BOOKING_NO,'customerName'=>$b->customer?->user?->FULL_NAME,'driverName'=>$b->driver?->user?->FULL_NAME,'serviceSummary'=>$b->SERVICE_SUMMARY,'pickupAddress'=>$b->PICKUP_ADDRESS,'pickupPostcode'=>$b->PICKUP_POSTCODE,'pickupCity'=>$b->PICKUP_CITY,'pickupState'=>$b->PICKUP_STATE,'pickupLatitude'=>$b->PICKUP_LATITUDE===null?null:(float)$b->PICKUP_LATITUDE,'pickupLongitude'=>$b->PICKUP_LONGITUDE===null?null:(float)$b->PICKUP_LONGITUDE,'status'=>$b->BOOKING_STATUS,'laundryFee'=>(float)$b->LAUNDRY_FEE,'laundryCost'=>$b->LAUNDRY_COST===null?null:(float)$b->LAUNDRY_COST,'bagCount'=>$b->BAG_COUNT===null?null:(int)$b->BAG_COUNT,'serviceFee'=>(float)$b->SERVICE_FEE,'deliveryFee'=>(float)$b->DELIVERY_FEE,'totalAmount'=>(float)$b->TOTAL_AMOUNT,'pickupDateTime'=>$b->PICKUP_DATE_TIME?->toISOString(),'createdAt'=>$b->CREATED_AT?->toISOString(),'completedAt'=>$b->COMPLETED_AT?->toISOString(),'aging'=>$b->CREATED_AT?->diffForHumans(),'customerRating'=>$b->CUSTOMER_RATING,'customerComment'=>$b->CUSTOMER_COMMENT,'driverRating'=>$b->DRIVER_RATING,'driverComment'=>$b->DRIVER_COMMENT,'unreadMessageCount'=>$unread,'distanceKm'=>$distance]; }
    /** Steps the driver does not need to do, based on the services the customer ordered. */
    private function skippedSteps(Booking $booking): array
    {
        $text = strtolower((string) preg_replace('/\(.*$/', '', (string) $booking->SERVICE_SUMMARY));
        $wash = str_contains($text, 'wash');
        $dry = str_contains($text, 'dry');
        if ($wash && ! $dry) return ['DRYING'];
        if ($dry && ! $wash) return ['WASHING'];
        return [];
    }
    private function fail(string $message,int $status=400): never { throw new HttpResponseException(response()->json(['message'=>$message],$status)); }
}