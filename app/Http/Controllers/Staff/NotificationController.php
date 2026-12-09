<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\StaffNotification;
use Illuminate\Http\Request;

/**
 * The notifications page. The staff portal and the owner portal both show it,
 * each inside its own layout and under its own urls, reading the same list.
 * Each portal keeps its own read state, so marking notifications read in the
 * staff portal leaves them unread for the owner, and the other way round.
 */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter');
        if (! in_array($filter, StaffNotification::FILTERS, true)) {
            $filter = 'All';
        }

        $portal = $this->portal($request);
        $staff = $portal === 'staff';

        return view('staff.notifications', [
            'layout' => $staff ? 'staff.layout' : 'layouts.app',
            // Route names are 'staff.notifications…' in the staff portal and
            // plain 'notifications…' in the owner portal.
            'routes' => $staff ? 'staff.notifications' : 'notifications',
            'portal' => $portal,
            'filter' => $filter,
            'filters' => array_merge(['All'], StaffNotification::FILTERS),
            'notifications' => StaffNotification::query()
                ->when($filter !== 'All', fn ($query) => $query->where('kind', $filter))
                ->latest()->latest('id')->paginate(10)->withQueryString(),
            'unread' => StaffNotification::unreadIn($portal)->count(),
        ]);
    }

    // Used by the sidebar badge to refresh the number without reloading.
    public function count(Request $request)
    {
        return response()->json([
            'count' => StaffNotification::unreadIn($this->portal($request))->count(),
            // Sign-ups waiting for their payment to be confirmed, for the Members badge.
            'pending' => Member::pending()->count(),
        ]);
    }

    public function markRead(Request $request, StaffNotification $notification)
    {
        $column = StaffNotification::readColumn($this->portal($request));
        $notification->{$column} ??= now();
        $notification->save();

        return back();
    }

    public function markAllRead(Request $request)
    {
        $portal = $this->portal($request);
        StaffNotification::unreadIn($portal)->update([StaffNotification::readColumn($portal) => now()]);

        return back()->with('status', 'All notifications marked as read');
    }

    // The staff portal's routes are named 'staff.…'; the owner portal's are not.
    private function portal(Request $request): string
    {
        return $request->routeIs('staff.*') ? 'staff' : 'owner';
    }
}
