<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\SiteNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $this->mine($request)->latest('created_at')->latest('id')->paginate(20);

        return view('admin.notifications.index', compact('notifications'));
    }

    /** Opens a notification: marks it read, then goes to the record it points at. */
    public function open(Request $request, int $notification): RedirectResponse
    {
        $item = $this->mine($request)->findOrFail($notification);
        $item->update(['read_at' => $item->read_at ?? now()]);

        $url = $item->data['url'] ?? null;

        // Only follow links back into this app (guards against a tampered `data.url`).
        return $url && str_starts_with($url, url('/'))
            ? redirect($url)
            : redirect()->route('admin.notifications.index');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->mine($request)->unread()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }

    /** Polled by the bell icon. */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['count' => $this->mine($request)->unread()->count()]);
    }

    /** Stores the browser's FCM token so Firebase pushes reach this admin. */
    public function storeDeviceToken(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:512']]);

        DeviceToken::updateOrCreate(
            ['token' => $data['token']],
            ['user_id' => $request->user()->id, 'user_agent' => substr((string) $request->userAgent(), 0, 255)],
        );

        return response()->json(['ok' => true]);
    }

    private function mine(Request $request): Builder
    {
        return SiteNotification::query()
            ->where('notifiable_type', $request->user()::class)
            ->where('notifiable_id', $request->user()->id)
            ->where('channel', 'in_app');
    }
}
