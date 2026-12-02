<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\StaffNotification;
use Illuminate\Http\Request;

/**
 * The notifications page. The staff portal and the owner portal both show it,
 * each inside its own layout and under its own urls, reading the same list.
 */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter');
        if (! in_array($filter, StaffNotification::FILTERS, true)) {
            $filter = 'All';
        }

        $staff = $request->routeIs('staff.*');

        return view('staff.notifications', [
            'layout' => $staff ? 'staff.layout' : 'layouts.app',
            // Route names are 'staff.notifications…' in the staff portal and
            // plain 'notifications…' in the owner portal.
            'routes' => $staff ? 'staff.notifications' : 'notifications',
            'filter' => $filter,
            'filters' => array_merge(['All'], StaffNotification::FILTERS),
            'notifications' => StaffNotification::query()
                ->when($filter !== 'All', fn ($query) => $query->where('kind', $filter))
                ->latest()->latest('id')->paginate(10)->withQueryString(),
            'unread' => StaffNotification::unread()->count(),
        ]);
    }

    // Used by the sidebar badge to refresh the number without reloading.
    public function count()
    {
        return response()->json([
            'count' => StaffNotification::unread()->count(),
            // Sign-ups waiting for their payment to be confirmed, for the Members badge.
            'pending' => Member::pending()->count(),
        ]);
    }

    public function markRead(StaffNotification $notification)
    {
        $notification->read_at ??= now();
        $notification->save();

        return back();
    }

    public function markAllRead()
    {
        StaffNotification::unread()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read');
    }
}
