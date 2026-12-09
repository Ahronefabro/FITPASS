<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The staff and the owner read the same notifications, but each portal now
 * keeps its own read state: read_at stays the staff's, owner_read_at is the
 * owner's. Marking notifications read in one portal no longer clears them in
 * the other.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_notifications', function (Blueprint $table) {
            $table->timestamp('owner_read_at')->nullable()->after('read_at');
        });

        // Until now both portals shared read_at, so start the owner from it.
        DB::table('staff_notifications')->whereNotNull('read_at')->update(['owner_read_at' => DB::raw('read_at')]);
    }

    public function down(): void
    {
        Schema::table('staff_notifications', function (Blueprint $table) {
            $table->dropColumn('owner_read_at');
        });
    }
};
