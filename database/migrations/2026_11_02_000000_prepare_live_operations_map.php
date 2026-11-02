<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * For the live operations map: store coordinates precisely (they were rounded to 2 decimals, about 1 km)
 * and remember when the driver app last reported its position.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('DRIVERS', function (Blueprint $table) {
            $table->decimal('CURRENT_LATITUDE', 10, 7)->nullable()->change();
            $table->decimal('CURRENT_LONGITUDE', 10, 7)->nullable()->change();
            if (! Schema::hasColumn('DRIVERS', 'LAST_LOCATION_AT')) {
                $table->dateTime('LAST_LOCATION_AT')->nullable()->after('CURRENT_LONGITUDE');
            }
        });

        Schema::table('BOOKINGS', function (Blueprint $table) {
            $table->decimal('PICKUP_LATITUDE', 10, 7)->nullable()->change();
            $table->decimal('PICKUP_LONGITUDE', 10, 7)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('DRIVERS', function (Blueprint $table) {
            if (Schema::hasColumn('DRIVERS', 'LAST_LOCATION_AT')) $table->dropColumn('LAST_LOCATION_AT');
        });
    }
};
