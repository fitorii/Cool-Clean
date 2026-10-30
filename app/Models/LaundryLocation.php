<?php

namespace App\Models;

use App\Services\Geocoder;
use Illuminate\Database\Eloquent\Model;

class LaundryLocation extends Model
{
    protected $table = 'LAUNDRY_LOCATIONS';

    protected $guarded = [];
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected static function booted(): void
    {
        // Whenever the admin saves a laundry, find its coordinates from the address.
        static::saving(function (LaundryLocation $laundry) {
            $typedByHand = ($laundry->isDirty('LATITUDE') || $laundry->isDirty('LONGITUDE'))
                && $laundry->LATITUDE !== null && $laundry->LONGITUDE !== null;
            if ($typedByHand) return; // keep numbers entered manually

            if ($laundry->LATITUDE === null || $laundry->LONGITUDE === null || $laundry->isDirty('ADDRESS')) {
                $point = Geocoder::lookup((string) $laundry->ADDRESS);
                if ($point) {
                    $laundry->LATITUDE = $point['lat'];
                    $laundry->LONGITUDE = $point['lng'];
                }
            }
        });
    }
}