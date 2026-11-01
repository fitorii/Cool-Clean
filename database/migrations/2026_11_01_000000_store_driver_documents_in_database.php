<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Driver document photos used to live only as files on the server's disk, so
 * they were lost when the app moved. From now on the photo itself is kept in
 * the database (base64, like the booking proof photos). FILE_PATH stays for
 * the older rows whose files are still on disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('DRIVER_DOCUMENTS', function (Blueprint $table) {
            if (! Schema::hasColumn('DRIVER_DOCUMENTS', 'FILE_DATA')) {
                $table->mediumText('FILE_DATA')->nullable()->after('FILE_PATH');
            }
            if (! Schema::hasColumn('DRIVER_DOCUMENTS', 'MIME_TYPE')) {
                $table->string('MIME_TYPE', 100)->nullable()->after('FILE_DATA');
            }
            $table->string('FILE_PATH', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('DRIVER_DOCUMENTS', function (Blueprint $table) {
            $table->dropColumn(['FILE_DATA', 'MIME_TYPE']);
        });
    }
};
