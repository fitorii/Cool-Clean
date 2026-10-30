<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AddressController extends Controller
{
    /** Malaysian postcode ranges per state (first matching range wins). */
    private const RANGES = [
        'Perlis'          => [[1000, 2999]],
        'Kedah'           => [[5000, 9999]],
        'Penang'          => [[10000, 14999]],
        'Kelantan'        => [[15000, 18999]],
        'Terengganu'      => [[20000, 24999]],
        'Pahang'          => [[25000, 28999], [39000, 39999], [49000, 49999], [69000, 69999]],
        'Perak'           => [[30000, 36999]],
        'Selangor'        => [[40000, 48999], [63000, 63999], [68000, 68999]],
        'Kuala Lumpur'    => [[50000, 60999]],
        'Putrajaya'       => [[62000, 62999]],
        'Negeri Sembilan' => [[70000, 73999]],
        'Melaka'          => [[75000, 78999]],
        'Johor'           => [[79000, 86999]],
        'Labuan'          => [[87000, 87999]],
        'Sabah'           => [[88000, 91999]],
        'Sarawak'         => [[93000, 98999]],
    ];

    public function validateAddress(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address'  => ['required', 'string', 'max:255'],
            'postcode' => ['required', 'string'],
            'city'     => ['required', 'string', 'max:100'],
            'state'    => ['required', 'string'],
        ]);

        $address  = trim($data['address']);
        $city     = trim($data['city']);
        $state    = trim($data['state']);
        $postcode = preg_replace('/\s+/', '', $data['postcode']);

        if (mb_strlen($address) < 5 || ! preg_match('/[A-Za-z]/', $address)) {
            return $this->bad('Please enter a fuller pickup address (house/unit number and street).');
        }
        if (! preg_match('/^\d{5}$/', $postcode)) {
            return $this->bad('Postcode must be exactly 5 digits, for example 43650.');
        }
        if (! isset(self::RANGES[$state])) {
            return $this->bad('Please choose a valid state.');
        }
        if (! $this->postcodeMatchesState((int) $postcode, $state)) {
            return $this->bad("Postcode $postcode does not belong to $state. Please check the postcode or the state.");
        }

        // Look the address up: Google first (if a key is set), OpenStreetMap as backup.
        try {
            [$hit, $precision] = $this->lookup($address, $postcode, $city, $state);
        } catch (\Throwable $e) {
            // Map service unreachable: the format checks passed, so do not block the customer.
            Log::warning('Address geocoding unavailable', ['error' => $e->getMessage()]);
            return response()->json([
                'valid' => true, 'precision' => 'none', 'latitude' => null, 'longitude' => null,
                'message' => 'Address looks correct. The map is unavailable right now, so the pin was not set.',
            ]);
        }

        if (! $hit) {
            return $this->bad("We could not find postcode $postcode / $city in Malaysia. Please check the details.");
        }

        return response()->json([
            'valid' => true,
            'precision' => $precision,
            'latitude' => $hit['lat'],
            'longitude' => $hit['lon'],
            'message' => $precision === 'address'
                ? 'Address validated and pinned on the map.'
                : 'Postcode and area found. The exact house was not on the map, so the pin is approximate.',
        ]);
    }

    private function postcodeMatchesState(int $postcode, string $state): bool
    {
        foreach (self::RANGES[$state] as [$from, $to]) {
            if ($postcode >= $from && $postcode <= $to) return true;
        }
        return false;
    }

    /** @return array{0: ?array, 1: string} [hit, precision] */
    private function lookup(string $address, string $postcode, string $city, string $state): array
    {
        $key = env('GOOGLE_MAPS_API_KEY');
        if ($key) {
            try {
                return $this->googleLookup($key, $address, $postcode, $city, $state);
            } catch (\Throwable $e) {
                Log::warning('Google geocoding failed, using OpenStreetMap', ['error' => $e->getMessage()]);
            }
        }

        $precision = 'address';
        $hit = $this->geocode(['street' => $address, 'postalcode' => $postcode, 'city' => $city]);
        if (! $hit) { $hit = $this->geocode(['street' => $address, 'city' => $city, 'state' => $state]); }
        if (! $hit) { $hit = $this->geocode(['postalcode' => $postcode]); $precision = 'area'; }
        if (! $hit) { $hit = $this->geocode(['city' => $city, 'state' => $state]); $precision = 'area'; }
        return [$hit, $precision];
    }

    private function googleLookup(string $key, string $address, string $postcode, string $city, string $state): array
    {
        $json = Http::timeout(8)->get('https://maps.googleapis.com/maps/api/geocode/json', [
            'address' => "$address, $postcode $city, $state, Malaysia",
            'components' => "country:MY|postal_code:$postcode",
            'region' => 'my',
            'key' => $key,
        ])->throw()->json();

        $status = $json['status'] ?? 'UNKNOWN';
        if ($status === 'ZERO_RESULTS') return [null, 'none'];
        if ($status !== 'OK') {
            // REQUEST_DENIED, OVER_QUERY_LIMIT, ... -> let the caller fall back to OpenStreetMap
            throw new \RuntimeException('Google geocoding status '.$status.' '.($json['error_message'] ?? ''));
        }

        $r = $json['results'][0];
        $lat = (float) $r['geometry']['location']['lat'];
        $lon = (float) $r['geometry']['location']['lng'];
        if ($lat < 0.8 || $lat > 7.5 || $lon < 99.5 || $lon > 119.5) return [null, 'none'];

        $type = $r['geometry']['location_type'] ?? '';
        $precise = in_array($type, ['ROOFTOP', 'RANGE_INTERPOLATED'], true) && empty($r['partial_match']);
        return [['lat' => round($lat, 7), 'lon' => round($lon, 7)], $precise ? 'address' : 'area'];
    }

    /** @return array{lat: float, lon: float}|null */
    private function geocode(array $params): ?array
    {
        $response = Http::timeout(8)
            ->withHeaders(['User-Agent' => 'CoolClean-StudentProject/1.0 (coolclean.noreply@gmail.com)'])
            ->get('https://nominatim.openstreetmap.org/search', $params + [
                'format' => 'json', 'countrycodes' => 'my', 'limit' => 1,
            ]);
        $response->throw();

        $row = $response->json()[0] ?? null;
        if (! $row) return null;

        $lat = (float) $row['lat'];
        $lon = (float) $row['lon'];
        // Sanity check: must fall inside Malaysia.
        if ($lat < 0.8 || $lat > 7.5 || $lon < 99.5 || $lon > 119.5) return null;

        return ['lat' => round($lat, 7), 'lon' => round($lon, 7)];
    }

    private function bad(string $message): JsonResponse
    {
        return response()->json(['valid' => false, 'message' => $message], 422);
    }
}