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

    /** A check-in this close to the end date reminds the staff to ask for a renewal. */
    private const ENDING_DAYS = 3;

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

        StaffNotification::post(
            $this->label($method).' time out',
            ($member ? $name : "Walk-in {$name}")." {$this->how($method, 'out')}, after {$open->time_in->diffForHumans(now(), true)}.",
            $method,
            'info',
        );

        return "{$name} checked out";
    }

    /**
     * Tells the staff about every time in, scanned or by hand, with the most
     * telling headline for each: a warning when it is worth a second look,
     * otherwise a plain "time in".
     */
    private function notifyCheckIn(string $name, ?Member $member, ?CheckIn $previous, string $method): void
    {
        // Walk-ins are posted by the Manual Time page, with the fee they paid.
        if ($member === null) {
            return;
        }

        $how = $this->how($method, 'in');

        // The scanner turns expired members away; staff may still let one in.
        if ($member->status === 'Expired') {
            StaffNotification::post(
                'Expired member timed in',
                "{$name} {$how}, but the membership expired on {$member->expires_at->format('F j, Y')}.",
                $method,
                'danger',
            );

            return;
        }

        if ($previous === null) {
            StaffNotification::post(
                'New member checked in for the first time',
                "{$name} completed a first check-in: {$how}.",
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
                "{$name} checked in twice within ".self::REPEAT_MINUTES." minutes. Last one: {$how}.",
                $method,
                'warning',
            );

            return;
        }

        // A last few days left: a nudge to ask them to renew at the desk.
        // Once for each end date (the text names it), not at every visit.
        if ($member->expires_at->lte(today()->addDays(self::ENDING_DAYS))) {
            $posted = StaffNotification::postOnce(
                'Membership ending soon',
                "{$name} {$how}. The membership ends on {$member->expires_at->format('F j, Y')}; ask them to renew at the desk.",
                $method,
                'warning',
                (self::ENDING_DAYS + 1) * 24 * 60,
                sameBody: false,
                like: "{$name} %ends on {$member->expires_at->format('F j, Y')}%",
            );

            if ($posted) {
                return;
            }
        }

        StaffNotification::post($this->label($method).' time in', "{$name} {$how}.", $method, 'info');
    }

    /** 'QR' or 'Manual', for the headline. */
    private function label(string $method): string
    {
        return $method === 'QR Code' ? 'QR' : 'Manual';
    }

    /** "timed in using a QR code", "timed out by Front Desk Staff at the front desk". */
    private function how(string $method, string $direction): string
    {
        return $method === 'QR Code'
            ? "timed {$direction} using a QR code"
            : "was timed {$direction} by {$this->staffName()} at the front desk";
    }

    private function staffName(): string
    {
        return auth()->user()?->name ?? 'staff';
    }
}
