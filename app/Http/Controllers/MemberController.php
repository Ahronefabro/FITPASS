<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'All');
        $view = $request->query('view') === 'grid' ? 'grid' : 'table';
        $search = trim((string) $request->query('q', ''));

        $members = Member::query()
            ->when(in_array($filter, Plan::names(), true), fn ($q) => $q->where('plan', $filter))
            ->when($filter === 'Expiring soon', fn ($q) => $q->expiringSoon())
            ->when($filter === 'Expired', fn ($q) => $q->expired())
            // Search by name, contact number, or QR code. Grouped in one closure so the
            // OR conditions don't break the filter above.
            ->when($search !== '', function ($q) use ($search) {
                $term = '%'.addcslashes($search, '\\%_').'%';

                $q->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)
                      ->orWhere('contact', 'like', $term)
                      ->orWhere('qr_code', 'like', $term);
                });
            })
            ->orderBy('name')
            // Ten a page, like every other list.
            ->paginate(10)
            ->withQueryString();

        return view('owner.members', [
            'cards' => $this->summaryCards(),
            'filter' => $filter,
            'view' => $view,
            'search' => $search,
            'members' => $members,
            'plans' => Plan::names(),
            // The owner edits plans and prices on this page.
            'planRows' => Plan::withCount(['members' => fn ($q) => $q->withoutGlobalScope('approved')])->orderBy('id')->get(),
            'types' => Member::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'plan' => ['required', Rule::exists('plans', 'name')],
            'membership_type' => ['required', Rule::in(Member::TYPES)],
            'amount' => 'required|numeric|min:0',
            'joined_at' => 'required|date',
            'expires_at' => 'required|date|after_or_equal:joined_at',
        ]);

        $member = Member::create($data);
        AuditLog::record("added new member {$member->name}");

        return back()->with('status', "{$member->name} was added");
    }
}