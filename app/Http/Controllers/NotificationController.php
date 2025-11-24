<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = auth()->user()->notifications()->paginate(15);

        auth()->user()->unreadNotifications->markAsRead();

        if (Auth::user()->user_type == 'admin') {
            return view('backend.notification.index', compact('notifications'));
        }

        if (Auth::user()->user_type == 'seller') {
            return view('seller.notification.index', compact('notifications'));
        }

        if (Auth::user()->user_type == 'customer') {
            return view('frontend.user.customer.notification.index', compact('notifications'));
        }
    }


    public function show($id)
    {
        $user = auth()->user();

        $notification = $user->notifications()->where('id', $id)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        if ($user->user_type == 'admin') {
            return view('backend.notification.show', compact('notification'));
        } elseif ($user->user_type == 'seller') {
            return view('seller.notification.show', compact('notification'));
        } elseif ($user->user_type == 'customer') {
            return view('frontend.user.customer.notification.show', compact('notification'));
        }

        abort(403, 'Unauthorized');
    }
    public function destroy($id)
    {
        $user = auth()->user();

        $notification = $user->notifications()->where('id', $id)->first();

        if ($notification) {
            $notification->delete();
        }

        return redirect()->route('all_orders.index')->with('success', 'Notification deleted.');
    }


}
