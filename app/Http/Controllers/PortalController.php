<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $subscriber = $request->user()->subscriber;
        abort_unless($subscriber, 403, 'This account is not linked to a subscriber.');

        return view('portal.dashboard', [
            'subscriber' => $subscriber->load('plan'),
            'invoices' => $subscriber->invoices()->with('payments')->latest('period_start')->paginate(15),
            'notifications' => $request->user()->unreadNotifications()->latest()->limit(5)->get(),
        ]);
    }

    public function payments(Request $request): View
    {
        $subscriber = $request->user()->subscriber;
        abort_unless($subscriber, 403, 'This account is not linked to a subscriber.');

        return view('portal.payments', [
            'payments' => \App\Models\Payment::whereHas('invoice', fn ($query) => $query->where('subscriber_id', $subscriber->id))
                ->with('invoice')->latest('paid_at')->paginate(20),
            'total' => \App\Models\Payment::whereHas('invoice', fn ($query) => $query->where('subscriber_id', $subscriber->id))->sum('amount'),
        ]);
    }

    public function markNotificationRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->unreadNotifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return back();
    }
}
