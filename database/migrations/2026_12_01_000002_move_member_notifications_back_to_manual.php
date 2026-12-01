<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Undoes the move before it: sign-ups, approvals and renewals belong under
 * Manual after all, beside the time ins and outs done at the front desk.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('staff_notifications')->where('kind', 'Members')->update(['kind' => 'Manual']);
    }

    public function down(): void
    {
        // Nothing to undo: the rows were Manual before the earlier move too.
    }
};
