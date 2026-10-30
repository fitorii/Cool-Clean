<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Geocoder
{
    /** @return array{lat: float, lng: float}|null  Google (if GOOGLE_MAPS_API_KEY is set), else OpenStreetMap. */
    public static function lookup(string $address): ?array
    {
        $address = trim($address);
        if ($address === '') return null;

        try {
            $key = env('GOOGLE_MAPS_API_KEY');
            if ($key) {
                $json = Http::timeout(8)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'address' => $address.', Malaysia', 'region' => 'my', 'key' => $key,
                ])->json();
                if (($json['status'] ?? '') === 'OK') {
                    $loc = $json['results'][0]['geometry']['location'];
                    return ['lat' => round((float) $loc['lat'], 7), 'lng' => round((float) $loc['lng'], 7)];
                }
                Log::warning('Google geocoding status', ['status' => $json['status'] ?? null, 'address' => $address]);
            }

            $rows = Http::timeout(8)
                ->withHeaders(['User-Agent' => 'CoolClean-StudentProject/1.0 (coolclean.noreply@gmail.com)'])
                ->get('https://nominatim.openstreetmap.org/search', ['q' => $address, 'format' => 'json', 'countrycodes' => 'my', 'limit' => 1])
                ->json();
            if (! empty($rows[0])) {
                return ['lat' => round((float) $rows[0]['lat'], 7), 'lng' => round((float) $rows[0]['lon'], 7)];
            }
        } catch (\Throwable $e) {
            Log::warning('Geocoding failed', ['error' => $e->getMessage(), 'address' => $address]);
        }
        return null;
    }
}