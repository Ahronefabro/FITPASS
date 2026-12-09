<?php

namespace Tests\Feature;

use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Payment;
use App\Models\StaffNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffPortalTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        return User::factory()->staff()->create([
            'name' => 'Front Desk Staff',
            'username' => 'frontdesk',
            'password' => 'secret',
        ]);
    }

    private function owner(): User
    {
        return User::factory()->owner()->create([
            'name' => 'Super Admin',
            'username' => 'admin',
            'password' => 'secret',
        ]);
    }

    private function member(array $attributes = []): Member
    {
        return Member::create($attributes + [
            'name' => 'Jaspher Sibayan',
            'plan' => 'Regular',
            'membership_type' => 'Monthly Unlimited',
            'contact' => '09171234567',
            'amount' => 1000,
            'joined_at' => today()->subMonth(),
            'expires_at' => today()->addMonth(),
        ]);
    }

    public function test_the_owner_dashboard_has_its_new_name_and_the_old_url_still_works(): void
    {
        $this->get('/overview')->assertRedirect('/dashboard');

        $this->actingAs($this->owner())->get(route('dashboard'))->assertOk()
            ->assertSee('<title>Dashboard · FitPass Gym</title>', false)
            ->assertDontSee('Overview</a>', false);
    }

    public function test_the_old_staff_login_url_leads_to_the_one_sign_in(): void
    {
        $this->get('/staff/login')->assertRedirect('/login');

        $this->get(route('login'))->assertOk()->assertSee('LOG IN');
    }

    public function test_staff_pages_send_guests_to_the_sign_in(): void
    {
        $this->get(route('staff.dashboard'))->assertRedirect(route('login'));
    }

    public function test_a_staff_account_signs_in_and_lands_on_the_staff_dashboard(): void
    {
        $this->staff();

        $this->post(route('login'), ['username' => 'frontdesk', 'password' => 'secret'])
            ->assertRedirect(route('staff.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_an_account_without_portal_access_is_turned_away(): void
    {
        User::factory()->create(['username' => 'member1', 'password' => 'secret']);

        $this->post(route('login'), ['username' => 'member1', 'password' => 'secret'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_the_owner_can_look_over_the_staff_pages(): void
    {
        $this->actingAs($this->owner())->get(route('staff.dashboard'))->assertOk();
    }

    public function test_every_staff_page_loads(): void
    {
        $this->member();
        StaffNotification::create(['title' => 'Test', 'body' => 'Body', 'kind' => 'Manual', 'level' => 'info']);
        Payment::create(['name' => 'Walk-in Guest', 'paid_on' => today(), 'kind' => 'Walk-in', 'amount' => 80, 'method' => 'Cash']);

        $this->actingAs($this->staff());

        foreach (['dashboard', 'checkins', 'payments', 'members', 'manual-time', 'notifications'] as $page) {
            $this->get(route("staff.{$page}"))->assertOk();
        }
    }

    public function test_payments_are_paged_ten_at_a_time_and_keep_the_filter(): void
    {
        foreach (range(1, 12) as $i) {
            Payment::create(['name' => "Guest {$i}", 'paid_on' => today()->subDays($i), 'kind' => 'Walk-in', 'amount' => 80, 'method' => 'Cash']);
        }
        Payment::create(['name' => 'Monthly Payer', 'paid_on' => today()->subDays(20), 'kind' => 'Monthly', 'amount' => 1000, 'method' => 'Gcash']);

        $this->actingAs($this->staff());

        // Newest first: Guest 1 to Guest 10 on the first page.
        $this->get(route('staff.payments'))
            ->assertOk()
            ->assertSee('Showing 1–10 of 13')
            ->assertSee('Guest 10')
            ->assertDontSee('Guest 11');

        $this->get(route('staff.payments', ['page' => 2]))
            ->assertSee('Showing 11–13 of 13')
            ->assertSee('Guest 11')
            ->assertSee('Monthly Payer');

        // The page links keep the filter.
        $this->get(route('staff.payments', ['filter' => 'Walk-in']))
            ->assertSee('Showing 1–10 of 12')
            ->assertSee('filter=Walk-in&amp;page=2', false);

        // One page needs no pager.
        $this->get(route('staff.payments', ['filter' => 'Monthly']))->assertDontSee('Showing');
    }

    public function test_the_owners_attendance_is_paged_ten_at_a_time(): void
    {
        foreach (range(1, 11) as $i) {
            CheckIn::create(['guest_name' => "Walk-in {$i}", 'time_in' => today()->setTime(6, 0)->addMinutes($i), 'method' => 'Manual']);
        }

        $this->actingAs($this->owner());

        $this->get(route('checkins.index'))->assertOk()
            ->assertSee('Showing 1–10 of 11')
            ->assertSee('Walk-in 11')->assertDontSee('Walk-in 1<', false);

        $this->get(route('checkins.index', ['page' => 2]))->assertOk()
            ->assertSee('Showing 11–11 of 11')->assertSee('Walk-in 1<', false);
    }

    public function test_the_owners_members_are_paged_and_keep_the_filter_and_view(): void
    {
        foreach (range(1, 13) as $i) {
            $this->member(['name' => sprintf('Member %02d', $i)]);
        }

        $this->actingAs($this->owner());

        // Ten a page in the table, by name.
        $this->get(route('members.index'))->assertOk()
            ->assertSee('Showing 1–10 of 13')
            ->assertSee('Member 10')->assertDontSee('Member 11');
        $this->get(route('members.index', ['page' => 2]))
            ->assertSee('Showing 11–13 of 13')->assertSee('Member 13');

        // Ten in the grid too, and the page links keep the filter and the view.
        $this->get(route('members.index', ['filter' => 'Regular', 'view' => 'grid']))
            ->assertSee('Showing 1–10 of 13')
            ->assertSee('filter=Regular&amp;view=grid&amp;page=2', false);
    }

    public function test_staff_see_each_members_expiry_date(): void
    {
        $this->member(['name' => 'Soon Lifter', 'contact' => '09170000101', 'expires_at' => today()->addDays(3)]);
        $this->member(['name' => 'Lapsed Lifter', 'contact' => '09170000102', 'expires_at' => today()->subDays(2)]);

        $this->actingAs($this->staff());

        foreach (['table', 'grid'] as $view) {
            $this->get(route('staff.members', ['view' => $view]))->assertOk()
                ->assertSee('Expires')
                ->assertSee(today()->addDays(3)->format('M j, Y'))
                ->assertSee('in 3 days')
                ->assertSee(today()->subDays(2)->format('M j, Y'))
                ->assertSee('2 days ago')
                ->assertSee('expiry orange', false)
                ->assertSee('expiry red', false);
        }

        // The owner's grid cards carry the same details as the owner's table.
        $this->actingAs($this->owner())
            ->get(route('members.index', ['view' => 'grid']))->assertOk()
            ->assertSee('tile--card', false)
            ->assertSeeInOrder(['Type', 'Monthly', 'Joined', 'Expires'])
            ->assertSee(today()->addDays(3)->format('M j, Y'))
            ->assertSee('in 3 days')
            ->assertSee('2 days ago');
    }

    public function test_the_dashboard_accepts_each_chart_range(): void
    {
        $this->actingAs($this->staff());

        foreach (['this_week', 'last_week', 'this_month', 'last_month', 'nonsense'] as $range) {
            $this->get(route('staff.dashboard', ['range' => $range]))->assertOk();
        }
    }

    public function test_the_dashboard_charts_a_custom_date_range(): void
    {
        $member = $this->member();
        CheckIn::create(['member_id' => $member->id, 'time_in' => today()->subDays(3)->setTime(9, 0), 'method' => 'QR Code']);
        CheckIn::create(['member_id' => $member->id, 'time_in' => today()->subDays(30)->setTime(9, 0), 'method' => 'QR Code']); // outside the range

        $this->actingAs($this->staff());
        $from = today()->subDays(5);

        $this->get(route('staff.dashboard', ['from' => $from->toDateString(), 'to' => today()->toDateString()]))
            ->assertOk()
            ->assertSee('data-range-picker', false)
            ->assertViewHas('range', fn ($range) => $range->isCustom() && $range->days() === 6)
            ->assertViewHas('ins', fn ($ins) => $ins->keys()->first() === $from->format('M j') && $ins->count() === 6 && $ins->sum() === 1)
            ->assertViewHas('peak', 1);

        // Nonsense dates fall back to This Week.
        $this->get(route('staff.dashboard', ['from' => '2026-02-30', 'to' => 'tomorrow']))
            ->assertOk()
            ->assertViewHas('range', fn ($range) => $range->key === 'this_week');
    }

    public function test_the_owner_dashboard_remembers_a_custom_range_for_the_revenue_card(): void
    {
        Payment::create(['name' => 'Walk-in Guest', 'paid_on' => today()->subDays(2), 'kind' => 'Walk-in', 'amount' => 300, 'method' => 'Cash']);
        Payment::create(['name' => 'Earlier', 'paid_on' => today()->subDays(40), 'kind' => 'Walk-in', 'amount' => 999, 'method' => 'Cash']);

        $this->actingAs($this->owner());
        $from = today()->subDays(6)->toDateString();
        $to = today()->toDateString();

        $this->get(route('dashboard', ['from' => $from, 'to' => $to]))->assertOk()
            ->assertViewHas('range', fn ($range) => $range->isCustom())
            ->assertViewHas('chart', fn ($chart) => $chart->count() === 7)
            ->assertSee('₱300');

        // Analytics shows the revenue for the same remembered range.
        $this->get(route('analytics'))->assertOk()->assertSee('₱300');
    }

    public function test_a_manual_time_in_then_out_opens_and_closes_one_visit(): void
    {
        $member = $this->member();
        $this->actingAs($this->staff());

        $this->post(route('staff.manual-time.store'), ['member_id' => $member->id, 'action' => 'Check In'])
            ->assertSessionHas('status');

        $visit = CheckIn::sole();
        $this->assertSame('Manual', $visit->method);
        $this->assertNull($visit->time_out);

        $this->post(route('staff.manual-time.store'), ['member_id' => $member->id, 'action' => 'Check Out'])
            ->assertSessionHas('status');

        $this->assertNotNull($visit->fresh()->time_out);
        $this->assertSame(1, CheckIn::count());
    }

    public function test_a_second_check_in_is_refused_while_one_is_open(): void
    {
        $member = $this->member();
        $this->actingAs($this->staff());

        $this->post(route('staff.checkins.store'), ['member_id' => $member->id, 'action' => 'Check In']);
        $this->post(route('staff.checkins.store'), ['member_id' => $member->id, 'action' => 'Check In'])
            ->assertSessionHasErrors('member_id');

        $this->assertSame(1, CheckIn::count());
    }

    public function test_checking_out_someone_who_is_not_in_is_refused(): void
    {
        $member = $this->member();

        $this->actingAs($this->staff())
            ->post(route('staff.checkins.store'), ['member_id' => $member->id, 'action' => 'Check Out'])
            ->assertSessionHasErrors('member_id');
    }

    public function test_the_check_in_log_can_be_filtered(): void
    {
        $member = $this->member();
        // Now, not an hour ago: just after midnight an hour ago is yesterday's log.
        CheckIn::create(['member_id' => $member->id, 'time_in' => now(), 'method' => 'QR Code']);
        $this->actingAs($this->staff());

        $this->get(route('staff.checkins', ['filter' => 'QR Code']))->assertOk()->assertSee('QR Code');
        $this->get(route('staff.checkins', ['filter' => 'Manual']))->assertOk()->assertSee('No logs found.');
        $this->get(route('staff.checkins', ['filter' => 'Currently In']))->assertOk()->assertSee($member->name);
    }

    public function test_the_scanner_reads_a_member_code_and_records_the_visit(): void
    {
        $member = $this->member();
        $this->actingAs($this->staff());

        // The first scan checks the member in straight away.
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])
            ->assertOk()
            ->assertJson(['action' => 'Check In', 'method' => 'QR CODE', 'membership' => 'ACTIVE']);

        $visit = CheckIn::sole();
        $this->assertSame('QR Code', $visit->method);
        $this->assertNull($visit->time_out);

        // The second scan checks them out of that same visit.
        $this->travel(8)->seconds(); // past the scanner's cooldown
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])
            ->assertOk()
            ->assertJson(['action' => 'Check Out']);

        $this->assertNotNull($visit->fresh()->time_out);
        $this->assertSame(1, CheckIn::count());

        // And a third scan starts a new visit.
        $this->travel(8)->seconds(); // past the scanner's cooldown
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])
            ->assertJson(['action' => 'Check In']);

        $this->assertSame(2, CheckIn::count());
    }

    public function test_the_same_code_is_refused_for_seven_seconds_after_a_scan(): void
    {
        $member = $this->member();

        $this->postJson(route('scan.record'), ['code' => $member->qr_code])->assertOk();

        // Held up a moment too long: refused, nothing recorded, no notification.
        $this->travel(4)->seconds();
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Jaspher Sibayan was just scanned. Wait 3 seconds before scanning again.');
        $this->assertNull(CheckIn::sole()->time_out);
        $this->assertSame(1, StaffNotification::count());

        // Another member is not held up by it.
        $other = $this->member(['name' => 'Second Member', 'contact' => '09170000008']);
        $this->postJson(route('scan.record'), ['code' => $other->qr_code])->assertOk();

        // Seven seconds on, the scan goes through and checks them out.
        $this->travel(3)->seconds();
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])
            ->assertOk()
            ->assertJson(['action' => 'Check Out']);

        // And the check out starts a new cooldown.
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])->assertUnprocessable();
        $this->assertSame(1, CheckIn::where('member_id', $member->id)->count());
    }

    public function test_a_first_qr_check_in_notifies_the_staff(): void
    {
        $member = $this->member();

        $this->postJson(route('scan.record'), ['code' => $member->qr_code])->assertOk();

        $note = StaffNotification::sole();
        $this->assertSame('New member checked in for the first time', $note->title);
        $this->assertSame('QR-code', $note->kind);
        $this->assertStringContainsString('Jaspher Sibayan', $note->body);
    }

    public function test_checking_in_twice_within_five_minutes_is_flagged(): void
    {
        $member = $this->member();

        // In, out, and in again within a minute.
        foreach (range(1, 3) as $scan) {
            $this->travel(8)->seconds(); // past the scanner's cooldown
            $this->postJson(route('scan.record'), ['code' => $member->qr_code])->assertOk();
        }

        $this->assertSame(
            ['New member checked in for the first time', 'QR time out', 'Unusual check-in pattern'],
            StaffNotification::orderBy('id')->pluck('title')->all(),
        );
        $this->assertSame(3, StaffNotification::where('kind', 'QR-code')->count());

        // A visit after a proper gap is a plain time in.
        CheckIn::query()->update(['time_in' => now()->subHour()]);
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])->assertOk(); // out
        $this->travel(8)->seconds(); // past the scanner's cooldown
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])->assertOk(); // in

        $this->assertSame(['QR time out', 'QR time in'], StaffNotification::orderByDesc('id')->take(2)->pluck('title')->reverse()->values()->all());
        $this->assertSame('Jaspher Sibayan timed in using a QR code.', StaffNotification::latest('id')->first()->body);
    }

    public function test_a_scan_near_the_end_date_reminds_staff_once(): void
    {
        $member = $this->member(['expires_at' => today()->addDays(2)]);
        CheckIn::create(['member_id' => $member->id, 'time_in' => now()->subDays(3), 'time_out' => now()->subDays(3), 'method' => 'QR Code']);

        $this->postJson(route('scan.record'), ['code' => $member->qr_code])->assertOk(); // in
        $this->assertSame('Membership ending soon', StaffNotification::latest('id')->first()->title);

        // Out, and back the next day: a plain time in this time.
        CheckIn::query()->update(['time_in' => now()->subDay()]);
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])->assertOk(); // out
        $this->travel(8)->seconds(); // past the scanner's cooldown
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])->assertOk(); // in

        $this->assertSame(1, StaffNotification::where('title', 'Membership ending soon')->count());
        $this->assertSame('QR time in', StaffNotification::latest('id')->first()->title);
    }

    public function test_repeat_scans_of_bad_codes_post_one_alert(): void
    {
        $expired = $this->member(['expires_at' => today()->subDay()]);

        foreach (range(1, 3) as $try) {
            $this->postJson(route('scan.record'), ['code' => $expired->qr_code])->assertUnprocessable();
            $this->postJson(route('scan.record'), ['code' => "FP-FAKE{$try}"])->assertUnprocessable();
        }

        $this->assertSame(1, StaffNotification::where('title', 'Expired member turned away')->count());
        $this->assertSame(1, StaffNotification::where('title', 'Unrecognized QR code scanned')->count());
        $this->assertSame(2, StaffNotification::where('kind', 'QR-code')->count());
    }

    public function test_a_manual_check_in_is_filed_under_manual(): void
    {
        $member = $this->member();

        $this->actingAs($this->staff())
            ->post(route('staff.checkins.store'), ['member_id' => $member->id, 'action' => 'Check In']);

        $this->assertSame('Manual', StaffNotification::sole()->kind);
    }

    public function test_every_manual_time_in_and_out_shows_under_manual(): void
    {
        $member = $this->member();
        $this->actingAs($this->staff());

        // A member's first visit, then a time out, then a later visit.
        $this->post(route('staff.manual-time.store'), ['member_id' => $member->id, 'action' => 'Check In']);
        $this->post(route('staff.manual-time.store'), ['member_id' => $member->id, 'action' => 'Check Out']);
        CheckIn::query()->update(['time_in' => now()->subHour()]);
        $this->post(route('staff.manual-time.store'), ['member_id' => $member->id, 'action' => 'Check In']);

        // A walk-in, in and out.
        $this->post(route('staff.manual-time.store'), [
            'guest_name' => 'Juan Cruz', 'action' => 'Check In',
            'walk_in_type' => 'regular', 'payment_confirmed' => 1, 'payment_method' => 'Cash',
        ]);
        $this->post(route('staff.manual-time.store'), ['guest_name' => 'Juan Cruz', 'action' => 'Check Out']);

        $this->assertSame(
            ['New member checked in for the first time', 'Manual time out', 'Manual time in', 'Walk-in timed in', 'Manual time out'],
            StaffNotification::orderBy('id')->pluck('title')->all(),
        );
        $this->assertSame(5, StaffNotification::where('kind', 'Manual')->count());
        $this->assertStringContainsString('was timed in by Front Desk Staff and paid ₱100 (regular, Cash)', StaffNotification::where('title', 'Walk-in timed in')->sole()->body);

        $this->get(route('staff.notifications', ['filter' => 'Manual']))->assertOk()
            ->assertSee('Walk-in Juan Cruz was timed in');
    }

    public function test_an_expired_member_timed_in_by_hand_is_flagged(): void
    {
        $member = $this->member(['expires_at' => today()->subDay()]);

        $this->actingAs($this->staff())
            ->post(route('staff.manual-time.store'), ['member_id' => $member->id, 'action' => 'Check In']);

        $note = StaffNotification::sole();
        $this->assertSame('Expired member timed in', $note->title);
        $this->assertSame('Manual', $note->kind);
        $this->assertSame('danger', $note->level);
    }

    public function test_the_owner_reports_show_sales_for_the_chosen_period(): void
    {
        $member = $this->member(['plan' => 'Student']);
        Payment::create(['member_id' => $member->id, 'name' => $member->name, 'paid_on' => today(), 'kind' => 'Monthly', 'amount' => 800, 'method' => 'Gcash']);
        Payment::create(['name' => 'Walk In Guest', 'paid_on' => today(), 'kind' => 'Walk-in', 'amount' => 100, 'method' => 'Cash']);
        Payment::create(['name' => 'Old Payer', 'paid_on' => today()->subYears(2), 'kind' => 'Walk-in', 'amount' => 80, 'method' => 'Cash']);

        $this->actingAs($this->owner());

        // Its own page in the sidebar, apart from the audit logs.
        $this->get(route('dashboard'))->assertSee(route('reports'))->assertSee(route('audit-logs'));
        $this->get(route('audit-logs'))->assertOk()->assertDontSee('Download Sales CSV');
        $this->get(route('audit-logs', ['tab' => 'reports']))->assertRedirect(route('reports'));

        $this->get(route('reports'))->assertOk()
            ->assertSee('₱900.00')        // total this month
            ->assertSee('₱800.00')        // memberships
            ->assertSee('₱100.00')        // walk-ins
            ->assertSee('Jaspher Sibayan')
            ->assertSee('Walk In Guest')
            ->assertDontSee('Old Payer');

        $this->get(route('reports', ['period' => 'all']))->assertOk()->assertSee('₱980.00')->assertSee('Old Payer');

        $csv = $this->get(route('reports.export', ['period' => 'month']))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Jaspher Sibayan",Monthly,Student,Gcash,800.00', $csv);
        $this->assertStringNotContainsString('Old Payer', $csv);
    }

    public function test_staff_cannot_open_the_reports(): void
    {
        $this->actingAs($this->staff())->get(route('reports'))->assertRedirect(route('staff.dashboard'));
    }

    public function test_long_lists_are_paged_ten_at_a_time(): void
    {
        foreach (range(1, 12) as $i) {
            StaffNotification::create(['title' => "Note {$i}", 'body' => "Body {$i}.", 'kind' => 'Manual', 'level' => 'info']);
            \App\Models\AuditLog::record("did thing {$i}", 'Tester');
            \App\Models\Staff::create(['name' => sprintf('Staffer %02d', $i), 'role' => 'Staff', 'shift_start' => '06:00', 'status' => 'Active']);
        }

        $this->actingAs($this->owner());

        // Notifications, newest first, in both portals; the filter is kept.
        $this->get(route('staff.notifications'))->assertOk()
            ->assertSee('Showing 1–10 of 12')->assertSee('Body 12.')->assertDontSee('Body 2.');
        $this->get(route('notifications', ['page' => 2]))->assertOk()
            ->assertSee('Showing 11–12 of 12')->assertSee('Body 2.')->assertDontSee('Body 12.');
        $this->get(route('staff.notifications', ['filter' => 'Manual']))->assertSee('filter=Manual&amp;page=2', false);

        // The staff list, by name.
        $this->get(route('staff.index'))->assertOk()
            ->assertSee('12 people')->assertSee('Staffer 10')->assertDontSee('Staffer 11');
        $this->get(route('staff.index', ['page' => 2]))->assertSee('Staffer 12');

        // The audit log, numbered like the rest instead of Newer / Older.
        $this->get(route('audit-logs'))->assertOk()
            ->assertSee('Showing 1–10 of 12')->assertSee('did thing 12')->assertDontSee('Older →');
        $this->get(route('audit-logs', ['page' => 2]))->assertSee('did thing 1');
    }

    public function test_members_can_be_filtered_to_the_expired_in_both_portals(): void
    {
        $this->member(['name' => 'Still Paying']);
        $this->member(['name' => 'Lapsed Lifter', 'contact' => '09170000009', 'expires_at' => today()->subDay()]);

        $this->actingAs($this->staff());
        $this->get(route('staff.members', ['filter' => 'Expired']))->assertOk()
            ->assertSee('filter=Expired', false)
            ->assertSee('Lapsed Lifter')
            ->assertDontSee('Still Paying');

        $this->actingAs($this->owner());
        $this->get(route('members.index', ['filter' => 'Expired']))->assertOk()
            ->assertSee('filter=Expired', false)
            ->assertSee('Lapsed Lifter')
            ->assertDontSee('Still Paying');
    }

    public function test_sign_ups_approvals_and_renewals_show_under_manual(): void
    {
        $member = $this->member(['name' => 'Kyn Renewer', 'expires_at' => today()->subDay()]);

        $this->actingAs($this->staff())
            ->post(route('staff.members.renew', $member), ['method' => 'Cash']);

        $this->assertSame('Manual', StaffNotification::where('title', 'Membership renewed')->sole()->kind);
        $this->get(route('staff.notifications', ['filter' => 'Manual']))->assertOk()->assertSee('Kyn Renewer renewed');
        $this->get(route('staff.notifications', ['filter' => 'QR-code']))->assertOk()->assertDontSee('Kyn Renewer');
        $this->get(route('staff.notifications'))->assertOk()->assertDontSee('filter=Members', false);
    }

    public function test_an_expired_member_turned_away_notifies_the_staff(): void
    {
        $member = $this->member(['expires_at' => today()->subDay()]);

        $this->postJson(route('scan.record'), ['code' => $member->qr_code])->assertUnprocessable();

        $note = StaffNotification::sole();
        $this->assertSame('Expired member turned away', $note->title);
        $this->assertSame('QR-code', $note->kind);
        $this->assertSame(0, CheckIn::count());
    }

    public function test_one_notification_can_be_marked_read(): void
    {
        $first = StaffNotification::create(['title' => 'A', 'body' => 'B', 'kind' => 'QR-code', 'level' => 'success']);
        StaffNotification::create(['title' => 'C', 'body' => 'D', 'kind' => 'Manual', 'level' => 'info']);

        $this->actingAs($this->staff());
        $this->get(route('staff.notifications', ['filter' => 'QR-code']))->assertOk()->assertSee('A')->assertDontSee('>C<', false);

        $this->post(route('staff.notifications.read-one', $first))->assertRedirect();

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertSame(1, StaffNotification::unreadIn('staff')->count());
    }

    public function test_the_owner_portal_shows_the_qr_notifications_too(): void
    {
        $member = $this->member();
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])->assertOk();
        $note = StaffNotification::sole();

        $this->actingAs($this->owner());

        // The sidebar link and its unread badge, on any owner page.
        $this->get(route('dashboard'))->assertOk()
            ->assertSee(route('notifications'))
            ->assertSee('notif-badge', false);

        $this->get(route('notifications', ['filter' => 'QR-code']))->assertOk()
            ->assertSee('New member checked in for the first time')
            ->assertSee(route('notifications.read-one', $note));

        $this->getJson(route('notifications.count'))->assertJson(['count' => 1]);

        $this->post(route('notifications.read-one', $note))->assertRedirect();
        $this->assertTrue($note->fresh()->isReadIn('owner'));
        // The owner reading it leaves it unread for the staff, and adds no column.
        $this->assertNull($note->fresh()->read_at);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('staff_notifications', 'owner_read_at'));
    }

    public function test_staff_cannot_open_the_owner_notifications(): void
    {
        $this->actingAs($this->staff())
            ->get(route('notifications'))
            ->assertRedirect(route('staff.dashboard'));
    }

    public function test_the_scanner_lives_only_on_the_front_page(): void
    {
        $member = $this->member();
        $this->actingAs($this->staff());

        // No longer in the staff menu; the old address opens the front page.
        $this->get(route('staff.dashboard'))->assertOk()->assertDontSee('qr_code_scanner');
        $this->get('/staff/scanner')->assertRedirect('/');

        // Its own page: none of the staff shell, but a way back to it.
        $this->get('/')
            ->assertOk()
            ->assertDontSee('class="sidebar"', false)
            ->assertSee(route('staff.dashboard'), false)
            // The page posts each scan to the record endpoint with the session's token.
            ->assertSee(json_encode(route('scan.record')), false)
            ->assertSee(csrf_token(), false);

        // A scan sent the way the page sends it lands in the database.
        $this->postJson(route('scan.record'), ['code' => $member->qr_code], ['X-CSRF-TOKEN' => csrf_token()])
            ->assertOk()
            ->assertJson(['action' => 'Check In']);

        $this->assertDatabaseHas('check_ins', ['member_id' => $member->id, 'method' => 'QR Code', 'time_out' => null]);
    }

    public function test_the_front_page_scanner_records_without_a_sign_in(): void
    {
        $member = $this->member();

        // Anyone can open it; the way out is the sign-in.
        $this->get('/')
            ->assertOk()
            ->assertSee('QR Check-in Scanner')
            ->assertSee(json_encode(route('scan.record')), false)
            // A profile icon that leads to the sign-in.
            ->assertSee('class="profile-btn" href="'.route('login').'"', false)
            ->assertSee('aria-label="Staff / Owner login"', false);

        // The same check in and check out as the staff scanner, on the same tables.
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])
            ->assertOk()
            ->assertJson(['action' => 'Check In']);
        $this->assertDatabaseHas('check_ins', ['member_id' => $member->id, 'method' => 'QR Code', 'time_out' => null]);

        $this->travel(8)->seconds(); // past the scanner's cooldown
        $this->postJson(route('scan.record'), ['code' => $member->qr_code])
            ->assertJson(['action' => 'Check Out']);
        $this->assertSame(1, CheckIn::whereNotNull('time_out')->count());

        // So it shows in both portals' attendance screens.
        $this->actingAs($this->staff())->get(route('staff.checkins'))->assertOk()->assertSee($member->name);
        $this->actingAs($this->owner())->get(route('checkins.index'))->assertOk()->assertSee($member->name);
    }

    public function test_the_front_page_scanner_still_checks_codes_and_memberships(): void
    {
        $this->postJson(route('scan.record'), ['code' => 'FP-NOPE'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');

        $expired = $this->member(['expires_at' => now()->subDay()]);
        $this->postJson(route('scan.record'), ['code' => $expired->qr_code])
            ->assertStatus(422);

        $this->assertSame(0, CheckIn::count());
    }

    public function test_the_front_page_scanner_is_rate_limited(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->postJson(route('scan.record'), ['code' => 'FP-GUESS'.$i]);
        }

        $this->postJson(route('scan.record'), ['code' => 'FP-GUESS'])->assertStatus(429);
    }

    public function test_signed_in_users_see_the_front_page_scanner_with_a_way_back_to_their_portal(): void
    {
        $this->actingAs($this->staff())->get('/')->assertOk()->assertSee(route('staff.dashboard'), false);
        $this->actingAs($this->owner())->get('/')->assertOk()->assertSee(route('dashboard'), false)->assertSee('Owner portal');
    }

    public function test_an_unknown_code_is_rejected(): void
    {
        $this->actingAs($this->staff())
            ->postJson(route('scan.record'), ['code' => 'FP-NOPE'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');

        $this->assertSame(0, CheckIn::count());
    }

    public function test_the_scanner_turns_away_an_expired_member(): void
    {
        $member = $this->member(['expires_at' => today()->subDay()]);

        $this->actingAs($this->staff())
            ->postJson(route('scan.record'), ['code' => $member->qr_code])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code' => 'Membership expired']);

        $this->assertSame(0, CheckIn::count());
    }

    public function test_an_expired_member_already_inside_can_still_be_checked_out(): void
    {
        $member = $this->member(['expires_at' => today()->subDay()]);
        CheckIn::create(['member_id' => $member->id, 'time_in' => now()->subHour(), 'method' => 'QR Code']);

        $this->actingAs($this->staff())
            ->postJson(route('scan.record'), ['code' => $member->qr_code])
            ->assertOk()
            ->assertJson(['action' => 'Check Out']);

        $this->assertNotNull(CheckIn::sole()->time_out);
    }

    public function test_a_member_whose_last_day_is_today_can_still_check_in(): void
    {
        $member = $this->member(['expires_at' => today()]);

        $this->actingAs($this->staff())
            ->postJson(route('scan.record'), ['code' => $member->qr_code])
            ->assertOk()
            ->assertJson(['action' => 'Check In']);
    }

    public function test_a_hand_typed_code_matches_whatever_its_case_or_spacing(): void
    {
        $member = $this->member();

        $this->actingAs($this->staff())
            ->postJson(route('scan.record'), ['code' => '  '.mb_strtolower($member->qr_code).' '])
            ->assertOk()
            ->assertJson(['action' => 'Check In']);

        $this->assertSame($member->id, CheckIn::sole()->member_id);
    }

    public function test_staff_can_add_edit_and_remove_a_member(): void
    {
        $this->actingAs($this->staff());

        $this->post(route('staff.members.store'), [
            'name' => 'Liza Mendoza',
            'plan' => 'Student',
            'contact' => '09181234567',
        ])->assertSessionHas('status');

        $member = Member::where('name', 'Liza Mendoza')->sole();
        $this->assertEquals(800, $member->amount);
        $this->assertNotNull($member->qr_code);

        $this->patch(route('staff.members.update', $member), [
            'name' => 'Liza Mendoza-Cruz',
            'plan' => 'Regular',
            'contact' => '09181234568',
        ])->assertSessionHas('status');

        $this->assertSame('Regular', $member->fresh()->plan);

        $this->delete(route('staff.members.destroy', $member))->assertSessionHas('status');
        $this->assertSame(0, Member::count());
    }

    public function test_renewing_an_expired_member_runs_a_month_from_today_and_keeps_the_qr_code(): void
    {
        $member = $this->member(['expires_at' => today()->subDays(5)]);
        $code = $member->qr_code;

        $this->actingAs($this->staff())
            ->post(route('staff.members.renew', $member), ['method' => 'Gcash'])
            ->assertSessionHas('status');

        $member->refresh();
        $this->assertTrue($member->expires_at->isSameDay(today()->addMonth()));
        $this->assertSame($code, $member->qr_code);
        $this->assertSame('Active', $member->status);

        $payment = Payment::sole();
        $this->assertSame($member->id, $payment->member_id);
        $this->assertSame('Monthly', $payment->kind);
        $this->assertSame('Gcash', $payment->method);
        $this->assertEquals(1000, $payment->amount);
        $this->assertSame(1, StaffNotification::where('title', 'Membership renewed')->count());

        // The same code checks them in again straight away.
        $this->postJson(route('scan.record'), ['code' => $code])
            ->assertOk()
            ->assertJson(['action' => 'Check In']);
    }

    public function test_renewing_early_keeps_the_days_already_paid_for(): void
    {
        $member = $this->member(['expires_at' => today()->addDays(3)]);

        $this->actingAs($this->staff())
            ->post(route('staff.members.renew', $member), ['method' => 'Cash'])
            ->assertSessionHas('status');

        $this->assertTrue($member->fresh()->expires_at->isSameDay(today()->addDays(3)->addMonth()));
    }

    public function test_a_renewal_needs_a_known_payment_method(): void
    {
        $member = $this->member(['expires_at' => today()->subDay()]);

        $this->actingAs($this->staff())
            ->post(route('staff.members.renew', $member), ['method' => 'Bitcoin'])
            ->assertSessionHasErrors('method');

        $this->assertSame(0, Payment::count());
        $this->assertTrue($member->fresh()->expires_at->isSameDay(today()->subDay()));
    }

    public function test_the_members_page_shows_a_renew_button(): void
    {
        $this->member();

        $this->actingAs($this->staff());
        $this->get(route('staff.members'))->assertOk()->assertSee('data-open="renew-member"', false);
        $this->get(route('staff.members', ['view' => 'grid']))->assertOk()->assertSee('data-open="renew-member"', false);
    }

    public function test_staff_can_record_a_members_payment_and_a_walk_in(): void
    {
        $member = $this->member();
        $this->actingAs($this->staff());

        $this->post(route('staff.payments.store'), [
            'member_id' => $member->id,
            'paid_on' => today()->toDateString(),
            'kind' => 'Monthly',
            'amount' => 700,
            'method' => 'Gcash',
        ])->assertSessionHas('status');

        // A member on file names the payment, so the typed name is not needed.
        $this->assertSame($member->name, Payment::sole()->name);

        $this->post(route('staff.payments.store'), [
            'name' => 'Walk-in Guest',
            'paid_on' => today()->toDateString(),
            'kind' => 'Walk-in',
            'amount' => 80,
            'method' => 'Cash',
        ])->assertSessionHas('status');

        $this->assertSame(2, Payment::count());
    }

    public function test_a_payment_needs_a_member_or_a_name(): void
    {
        $this->actingAs($this->staff())
            ->post(route('staff.payments.store'), [
                'paid_on' => today()->toDateString(),
                'kind' => 'Walk-in',
                'amount' => 80,
                'method' => 'Cash',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_notifications_can_all_be_marked_read(): void
    {
        StaffNotification::create(['title' => 'A', 'body' => 'B', 'kind' => 'Manual', 'level' => 'warning']);

        $this->actingAs($this->staff())
            ->post(route('staff.notifications.read'))
            ->assertSessionHas('status');

        $this->assertSame(0, StaffNotification::unreadIn('staff')->count());
    }

    public function test_staff_marking_all_read_leaves_the_owner_notifications_unread(): void
    {
        $note = StaffNotification::create(['title' => 'A', 'body' => 'B', 'kind' => 'Manual', 'level' => 'warning']);

        $this->actingAs($this->staff())->post(route('staff.notifications.read'));
        $this->post(route('staff.notifications.read-one', $note));

        $this->assertSame(0, StaffNotification::unreadIn('staff')->count());
        $this->assertSame(1, StaffNotification::unreadIn('owner')->count());

        // The owner still sees it unread, with its badge.
        $this->actingAs($this->owner());
        $this->getJson(route('notifications.count'))->assertJson(['count' => 1]);
        $this->get(route('notifications'))->assertSee(route('notifications.read-one', $note));

        // And the owner marking theirs read does not touch the staff's.
        StaffNotification::create(['title' => 'C', 'body' => 'D', 'kind' => 'QR-code', 'level' => 'info']);
        $this->post(route('notifications.read'));

        $this->assertSame(0, StaffNotification::unreadIn('owner')->count());
        $this->assertSame(1, StaffNotification::unreadIn('staff')->count());
    }

    public function test_signing_out_returns_to_the_sign_in(): void
    {
        $this->actingAs($this->staff())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
