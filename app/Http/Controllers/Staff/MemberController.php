<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Payment;
use App\Models\StaffNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $plans  = Plan::names();
        $filter = $request->query('filter', 'All');
        $view   = $request->query('view') === 'grid' ? 'grid' : 'table';
        $search = trim((string) $request->query('q', ''));

        $query = Member::orderBy('name');

        // TODO: if app sign-ups waiting for payment are also returned by Member::orderBy(),
        // exclude them here (the inverse of whatever Member::pending() checks),
        // otherwise they show in both the "Waiting for Payment" table and the Member List.

        if ($filter === 'Expiring soon') {
            $query->expiringSoon();
        } elseif ($filter === 'Expired') {
            $query->expired();
        } elseif (collect($plans)->contains($filter)) {
            $query->where('plan', $filter);
        } else {
            $filter = 'All'; // unknown value in the URL
        }

        // Search by name, contact number, or QR code (works together with the filter chips).
        // Grouped in one closure so the OR conditions don't break the filter above.
        if ($search !== '') {
            $term = '%'.addcslashes($search, '\\%_').'%';

            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                  ->orWhere('contact', 'like', $term)
                  ->orWhere('qr_code', 'like', $term);
            });
        }

        // Ten a page in both views, like every other list.
        $members = $query->paginate(10)->withQueryString();

        // Deleted the last row of the last page, or a bad ?page=99
        if ($members->currentPage() > $members->lastPage()) {
            return redirect($request->fullUrlWithQuery(['page' => $members->lastPage()]));
        }

        // Member counts per plan in one query: ['Regular' => 12, 'Student' => 5, ...]
        $planCounts = Member::whereIn('plan', $plans)
            ->selectRaw('plan, COUNT(*) as total')
            ->groupBy('plan')
            ->pluck('total', 'plan');

        // Keep the old card titles for the built-in plans; any new plan uses its own name.
        $labels = ['Student' => 'Students', 'Senior' => 'Seniors'];

        $planCards = collect($plans)->map(fn ($name) => [
            $labels[$name] ?? $name,
            $planCounts[$name] ?? 0,
            'On the '.strtolower($name).' rate',
        ])->all();

        return view('staff.members', [
            'members' => $members,
            'filter' => $filter,
            'view' => $view,
            'search' => $search,
            'pending' => Member::pending()->oldest()->get(),
            'plans' => $plans,
            'methods' => Payment::METHODS,
            'prices' => Plan::prices(),
            'cards' => array_merge([
                ['Total Members', Member::count(), Member::whereDate('joined_at', '>=', now()->startOfMonth())->count().' joined this month'],
                ['Active', Member::active()->count(), Member::expiringSoon()->count().' expiring soon'],
            ], $planCards),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        // The staff form only asks for the three fields the Flutter screen had,
        // so the rest of the membership starts on sensible front-desk defaults.
        $member = Member::create($data + [
            'membership_type' => 'Monthly Unlimited',
            'amount' => Plan::priceOf($data['plan']),
            'joined_at' => today(),
            'expires_at' => today()->addMonth(),
        ]);

        AuditLog::record("added member {$member->name}");

        return back()->with('status', "{$member->name} added successfully");
    }

    public function update(Request $request, Member $member)
    {
        $member->update($this->validated($request));
        AuditLog::record("updated member {$member->name}");

        return back()->with('status', "{$member->name} updated successfully");
    }

    public function destroy(Member $member)
    {
        $member->delete();
        AuditLog::record("deleted member {$member->name}");

        return back()->with('status', "{$member->name} deleted successfully");
    }

    /**
     * An app sign-up paid at the desk: the payment goes on record and the
     * membership starts today.
     */
    public function approve(Request $request, int $pending)
    {
        $member = Member::pending()->findOrFail($pending);
        $data = $request->validate(['method' => ['required', Rule::in(Payment::METHODS)]]);

        DB::transaction(function () use ($member, $data) {
            $member->approve();

            Payment::create([
                'member_id' => $member->id,
                'name' => $member->name,
                'paid_on' => today(),
                'kind' => 'Monthly',
                'amount' => $member->amount,
                'method' => $data['method'],
            ]);
        });

        AuditLog::record("approved app sign-up {$member->name}");
        StaffNotification::create([
            'title' => 'New member approved',
            'body' => "{$member->name} was approved by {$request->user()->name} and is now an active {$member->plan} member until {$member->expires_at->format('F j, Y')}.",
            'kind' => 'Manual',
            'level' => 'success',
        ]);

        return back()->with('status', "{$member->name} is now an active member");
    }

    /**
     * Another month paid at the desk: the payment goes on record and the
     * membership is extended. The member keeps the same QR code.
     */
    public function renew(Request $request, Member $member)
    {
        $data = $request->validate(['method' => ['required', Rule::in(Payment::METHODS)]]);

        DB::transaction(function () use ($member, $data) {
            $member->renew();

            Payment::create([
                'member_id' => $member->id,
                'name' => $member->name,
                'paid_on' => today(),
                'kind' => 'Monthly',
                'amount' => $member->amount,
                'method' => $data['method'],
            ]);
        });

        $until = $member->expires_at->format('F j, Y');

        AuditLog::record("renewed {$member->name}'s membership until {$until}");
        StaffNotification::create([
            'title' => 'Membership renewed',
            'body' => "{$member->name} renewed with {$request->user()->name} and is now an active {$member->plan} member until {$until}.",
            'kind' => 'Manual',
            'level' => 'success',
        ]);

        return back()->with('status', "{$member->name} renewed until {$until}");
    }

    public function reject(int $pending)
    {
        $member = Member::pending()->findOrFail($pending);
        $member->delete();
        AuditLog::record("rejected app sign-up {$member->name}");

        return back()->with('status', "Sign-up from {$member->name} removed");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'plan' => ['required', Rule::exists('plans', 'name')],
            'contact' => 'nullable|string|max:32',
        ]);
    }
}