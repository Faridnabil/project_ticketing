<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use App\Notifications\OffersNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

class NotificationController extends Controller
{
    public function sendNotification(Request $request)
    {
        // $user = User::where('name')->get();
        $user = User::first();

        $offerData = [
            'name' => 'Testing',
            'body' => 'You received a notification',
            'thanks' => 'Thanks You',
            'Text' => 'Check out the offer',
            'Url' => url('/'),
            'terting_id' => rand(111, 999),
        ];

        Notification::send($user, new OffersNotification($offerData));
        dd('Tak is Complete');
    }
    public function markAsRead(Request $request, $notification)
    {
        $user = $request->user();
        $notif = $user->notifications()->findOrFail($notification);
        $notif->markAsRead();

        if ($request->expectsJson() || $request->ajax()) {
            $unread = $user->unreadNotifications()->get();
            $commentCount = $unread->filter(fn ($n) => isset($n->data['type']) && $n->data['type'] === 'comment')->count();
            $otherCount = $unread->count() - $commentCount;

            return response()->json([
                'success' => true,
                'unread_total' => $unread->count(),
                'unread_other' => $otherCount,
                'unread_comment' => $commentCount,
            ]);
        }

        return redirect()->back();
    }

    public function markAllAsRead(Request $request)
    {
        $user = $request->user() ?? Auth::user();
        if ($user) {
            $user->unreadNotifications->markAsRead();
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'unread_total' => 0,
                'unread_other' => 0,
                'unread_comment' => 0,
            ]);
        }

        return redirect()->back();
    }
}
