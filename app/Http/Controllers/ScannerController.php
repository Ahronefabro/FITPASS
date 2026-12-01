<?php

namespace App\Http\Controllers;

use App\Auth\Portal;
use App\Http\Controllers\Staff\Concerns\RecordsAttendance;
use App\Models\Member;
use App\Models\StaffNotification;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The member QR scanner. It lives on the front page only, open without signing
 * in, so the gate tablet just loads fitpass.site. Each scan lands on the same
 * check-ins and audit log the staff and owner portals read.
 */
class ScannerController extends Controller
{
    use RecordsAttendance;

    /** How long the same member's code is refused after a time in or out. */
    public const COOLDOWN_SECONDS = 10;

    public function index(): View
    {
        $portal = Portal::forRole(auth()->user()?->role);

        return view('scanner', [
            // Signed in: back to their own portal. Otherwise: the sign-in.
            'backUrl' => $portal ? route(Portal::homeRoute($portal)) : route('login'),
            'backLabel' => match ($portal) {
                Portal::OWNER => 'Owner portal',
                Portal::STAFF => 'Staff portal',
                default => 'Staff / Owner login',
            },
            'backIcon' => $portal ? 'arrow_back' : 'login',
        ]);
    }

    /**
     * A scan records straight away, no confirm step: the first scan checks the
     * member in, the next one checks them out. Answers with the member card
     * and what was recorded.
     */
    public function store(Request $request)
    {
        $member = $this->find($request);
        $this->coolDown($member);
        $action = $member->openCheckIn() ? 'Check Out' : 'Check In';

        // An expired member is turned away at the door. One already inside
        // can still be checked out, so no visit is left open.
        if ($action === 'Check In' && $member->status === 'Expired') {
            // Once per member every 10 minutes: they tend to try again.
            StaffNotification::postOnce(
                'Expired member turned away',
                "{$member->name} scanned in, but the membership expired on {$member->expires_at->format('F j, Y')}.",
                'QR Code',
                'danger',
                10,
            );

            throw ValidationException::withMessages([
                'code' => "Membership expired on {$member->expires_at->format('F j, Y')}. {$member->name} must renew first.",
            ]);
        }

        $message = $this->logAttendance($member, $action, 'QR Code', 'code');

        return response()->json([
            'name' => mb_strtoupper($member->name),
            // Lets staff see that the face matches the code.
            'photo' => $member->photo_url,
            'meta' => $member->plan.' Member  •  ID #'.str_pad((string) $member->id, 4, '0', STR_PAD_LEFT),
            'time' => now()->format('g:i A'),
            'method' => 'QR CODE',
            'membership' => mb_strtoupper($member->status),
            'visits' => (string) $member->visits_this_month,
            'action' => $action,
            'message' => $message,
        ]);
    }

    /**
     * Refuses a second scan of the same member within [COOLDOWN_SECONDS] of
     * their last time in or out, so a code held up a moment too long, or shown
     * to two scanners, does not check them straight back out. The scanner page
     * waits too; this also covers a reload, a typed code or a second device.
     */
    private function coolDown(Member $member): void
    {
        $visit = $member->checkIns()->latest('time_in')->first();
        $lastScan = $visit?->time_out ?? $visit?->time_in;

        if (! $lastScan) {
            return;
        }

        $wait = self::COOLDOWN_SECONDS - (int) $lastScan->diffInSeconds(now(), true);

        if ($wait > 0) {
            throw ValidationException::withMessages([
                'code' => "{$member->name} was just scanned. Wait {$wait} ".str('second')->plural($wait).' before scanning again.',
            ]);
        }
    }

    private function find(Request $request): Member
    {
        $data = $request->validate(['code' => 'required|string|max:64']);

        // Codes are printed in capitals; a hand-typed one may not be.
        $member = Member::where('qr_code', mb_strtoupper(trim($data['code'])))->first();

        if (! $member) {
            // A fake, old or mistyped code. The scanner is open to anyone, so
            // at most one of these every 10 minutes, whatever was sent, and
            // the code itself is left out of the text.
            StaffNotification::postOnce(
                'Unrecognized QR code scanned',
                'A QR code that belongs to no member was scanned at the gate. Check the Attendance page if someone is waiting at the desk.',
                'QR Code',
                'warning',
                10,
                sameBody: false,
            );

            throw ValidationException::withMessages(['code' => 'QR code not recognized.']);
        }

        return $member;
    }
}
