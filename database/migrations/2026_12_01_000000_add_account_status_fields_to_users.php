<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lets the admin suspend or block a driver and tell them why.
 *  - USERS.STATUS can now also be SUSPENDED or BLOCKED (if it was an ENUM it becomes a plain VARCHAR).
 *  - USERS.STATUS_REASON: the message shown to the driver.
 *  - USERS.STATUS_CHANGED_AT: when the admin last changed the status.
 */
return new class extends Migration
{
    public function up(): void
    {
        $column = collect(DB::select("SHOW COLUMNS FROM USERS LIKE 'STATUS'"))->first();
        if ($column && stripos((string) $column->Type, 'enum') === 0) {
            DB::statement("ALTER TABLE USERS MODIFY STATUS VARCHAR(30) NOT NULL DEFAULT 'ACTIVE'");
        }

        Schema::table('USERS', function (Blueprint $table) {
            if (!Schema::hasColumn('USERS', 'STATUS_REASON')) {
                $table->string('STATUS_REASON', 500)->nullable();
            }
            if (!Schema::hasColumn('USERS', 'STATUS_CHANGED_AT')) {
                $table->dateTime('STATUS_CHANGED_AT')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Intentionally left empty.
    }
};
