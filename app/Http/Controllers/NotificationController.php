<?php

namespace App\Http\Controllers;

use App\Enums\NotificationType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The notification centre buyers and suppliers share. Admins have theirs in
 * the panel.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $onlyUnread = $request->query('show') === 'unread';

        return view('notifications.index', [
            'user' => $user,
            'notifications' => ($onlyUnread ? $user->unreadNotifications() : $user->notifications())
                ->paginate(20)
                ->withQueryString(),
            'unreadCount' => $user->unreadNotifications()->count(),
            'onlyUnread' => $onlyUnread,
            'types' => NotificationType::forRole($user->role),
        ]);
    }

    /**
     * Marks one notification as read and goes where it points.
     */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($notification);
        $notification->markAsRead();

        return redirect()->to($notification->data['url'] ?? route('notifications.index'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', __('notifications.all_read'));
    }

    /**
     * The form sends the kinds to email; everything else is muted.
     */
    public function updatePreferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['nullable', 'array'],
            'email.*' => ['string'],
        ]);

        $muted = collect(NotificationType::forRole($request->user()->role))
            ->map(fn (NotificationType $type): string => $type->value)
            ->diff($data['email'] ?? [])
            ->values()
            ->all();

        $request->user()->forceFill(['muted_email_notifications' => $muted])->save();

        return back()->with('status', __('notifications.preferences_saved'));
    }
}
