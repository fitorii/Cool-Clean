<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Problem reports sent by customers or drivers from the mobile apps, reviewed by admins on the Reports page.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('REPORTS')) return;

        Schema::create('REPORTS', function (Blueprint $table) {
            $table->id('ID');
            $table->unsignedBigInteger('REPORTER_USER_ID')->index();
            $table->string('REPORTER_ROLE', 30);                 // CUSTOMER or DRIVER
            $table->unsignedBigInteger('BOOKING_ID')->nullable()->index();
            $table->string('CATEGORY', 50)->default('OTHER');
            $table->string('SUBJECT', 150);
            $table->text('DESCRIPTION');
            $table->string('STATUS', 20)->default('OPEN')->index(); // OPEN, IN_REVIEW, RESOLVED
            $table->text('ADMIN_REMARKS')->nullable();
            $table->unsignedBigInteger('HANDLED_BY_USER_ID')->nullable();
            $table->dateTime('CREATED_AT')->useCurrent();
            $table->dateTime('UPDATED_AT')->nullable();
            $table->dateTime('RESOLVED_AT')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('REPORTS');
    }
};
