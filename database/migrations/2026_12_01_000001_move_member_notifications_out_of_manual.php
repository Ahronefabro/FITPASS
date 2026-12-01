<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Manual filter now lists only check-ins made by hand. Until today nothing
 * else posted a manual check-in notification, so every row filed as Manual is
 * a sign-up, approval, renewal or other member news: move them to Members.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('staff_notifications')->where('kind', 'Manual')->update(['kind' => 'Members']);
    }

    public function down(): void
    {
        DB::table('staff_notifications')->where('kind', 'Members')->update(['kind' => 'Manual']);
    }
};
