<?php

namespace App\Http\Controllers\Staff\Concerns;

use App\Models\AuditLog;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\StaffNotification;
use Illuminate\Validation\ValidationException;

trait RecordsAttendance
{
    /** Two check-ins closer together than this are flagged to the staff. */
    private const REPEAT_MINUTES = 5;

    /**
     * Write one time in or time out for a member and return the line to show them.
     * A time in opens a visit; a time out closes the one still open.
     */
    protected function logAttendance(Member $member, string $action, string $method, string $field = 'member_id'): string
    {
        return $this->writeAttendance(
            $member->name, $member, $member->openCheckIn(), ['member_id' => $member->id], $action, $method, $field
        );
    }

    /** The same for a walk-in or first-timer who is not on file: the name is typed in. */
    protected function logGuestAttendance(string $name, string $action, string $method, string $field = 'guest_name'): string
    {
        return $this->writeAttendance(
            $name, null, CheckIn::openForGuest($name), ['guest_name' => $name], $action, $method, $field
        );
    }

    private function writeAttendance(string $name, ?Member $member, ?CheckIn $open, array $owner, string $action, string $method, string $field): string
    {
        if ($action === 'Check In') {
            if ($open) {
                throw ValidationException::withMessages([
                    $field => "{$name} is already checked in.",
                ]);
            }

            // Read before the new visit is saved, so it is the one before this.
            $previous = $member
                ? CheckIn::where('member_id', $member->id)->latest('time_in')->first()
                : null;

            CheckIn::create($owner + ['time_in' => now(), 'method' => $method]);
            AuditLog::record("checked in {$name} ({$method})");

            $this->notifyCheckIn($name, $member, $previous, $method);

            return "{$name} checked in";
        }

        if (! $open) {
            throw ValidationException::withMessages([
                $field => "{$name} is not checked in.",
            ]);
        }

        $open->update(['time_out' => now()]);
        AuditLog::record("checked out {$name} ({$method})");

        // Every time out done by hand shows under Manual; scans out do not.
        if ($method === 'Manual') {
            StaffNotification::post(
                'Manual time out',
                ($member ? $name : "Walk-in {$name}")." was timed out by {$this->staffName()}, after {$open->time_in->diffForHumans(now(), true)}.",
                $method,
                'info',
            );
        }

        return "{$name} checked out";
    }

    /**
     * Tells the staff about a time in. A scan only when it is worth a second
     * look; one done by hand always, so the Manual list is the full record of
     * them, with the most telling headline for each.
     */
    private function notifyCheckIn(string $name, ?Member $member, ?CheckIn $previous, string $method): void
    {
        $manual = $method === 'Manual';
        $how = $manual ? "by {$this->staffName()} at the front desk" : 'using a QR code';

        if ($member === null) {
            // A walk-in or first-timer typed in by hand.
            StaffNotification::post('Walk-in timed in', "Walk-in {$name} was timed in {$how}.", $method, 'info');

            return;
        }

        // The scanner turns expired members away; staff may still let one in.
        if ($member->status === 'Expired') {
            StaffNotification::post(
                'Expired member timed in',
                "{$name} was timed in {$how}, but the membership expired on {$member->expires_at->format('F j, Y')}.",
                $method,
                'danger',
            );

            return;
        }

        if ($previous === null) {
            StaffNotification::post(
                'New member checked in for the first time',
                "{$name} completed a first check-in {$how}.",
                $method,
                'success',
            );

            return;
        }

        // Checked in, out and in again within minutes: a shared code, or a
        // double scan at the gate.
        if ($previous->time_in->gt(now()->subMinutes(self::REPEAT_MINUTES))) {
            StaffNotification::post(
                'Unusual check-in pattern',
                "{$name} checked in twice within ".self::REPEAT_MINUTES." minutes {$how}.",
                $method,
                'warning',
            );

            return;
        }

        if ($manual) {
            StaffNotification::post('Manual time in', "{$name} was timed in {$how}.", $method, 'info');
        }
    }

    private function staffName(): string
    {
        return auth()->user()?->name ?? 'staff';
    }
}
