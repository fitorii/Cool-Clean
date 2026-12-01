<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rating columns on BOOKINGS:
 *  - CUSTOMER_* : customer rates the driver (added only if missing)
 *  - DRIVER_*   : driver rates the customer (new)
 * Safe to run even if some columns already exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('BOOKINGS', function (Blueprint $table) {
            if (!Schema::hasColumn('BOOKINGS', 'CUSTOMER_RATING')) {
                $table->unsignedTinyInteger('CUSTOMER_RATING')->nullable();
            }
            if (!Schema::hasColumn('BOOKINGS', 'CUSTOMER_COMMENT')) {
                $table->string('CUSTOMER_COMMENT', 1000)->nullable();
            }
            if (!Schema::hasColumn('BOOKINGS', 'RATED_AT')) {
                $table->dateTime('RATED_AT')->nullable();
            }
            if (!Schema::hasColumn('BOOKINGS', 'DRIVER_RATING')) {
                $table->unsignedTinyInteger('DRIVER_RATING')->nullable();
            }
            if (!Schema::hasColumn('BOOKINGS', 'DRIVER_COMMENT')) {
                $table->string('DRIVER_COMMENT', 1000)->nullable();
            }
            if (!Schema::hasColumn('BOOKINGS', 'DRIVER_RATED_AT')) {
                $table->dateTime('DRIVER_RATED_AT')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: never drop ratings.
    }
};