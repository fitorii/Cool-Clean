<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customers rate the CoolClean app itself (one rating per user, can be updated).
 * The app only offers this after the customer's first completed order.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('APP_RATINGS')) return;

        Schema::create('APP_RATINGS', function (Blueprint $table) {
            $table->id('ID');
            $table->unsignedBigInteger('USER_ID')->unique();
            $table->unsignedTinyInteger('RATING');
            $table->string('COMMENT', 1000)->nullable();
            $table->dateTime('CREATED_AT')->useCurrent();
            $table->dateTime('UPDATED_AT')->nullable();
        });
    }

    public function down(): void
    {
        // Intentionally left empty: never drop ratings.
    }
};
