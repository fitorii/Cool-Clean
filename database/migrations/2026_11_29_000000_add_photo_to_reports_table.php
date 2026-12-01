<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets a report carry one photo (stored as a base64 data URI, same as the delivery proof photos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('REPORTS', function (Blueprint $table) {
            if (!Schema::hasColumn('REPORTS', 'PHOTO_IMAGE')) {
                $table->longText('PHOTO_IMAGE')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Intentionally left empty: never drop report photos.
    }
};
