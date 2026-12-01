<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Contact;
use App\Models\Member;
use App\Models\Attendance;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $isPanitia = $user->isPanitia();

        if ($isPanitia) {
            $eventIds = $user->assignedEventIds();
            $totalMembers = Payment::whereIn('event_id', $eventIds)->distinct('member_id')->count('member_id');
            $totalEvents = count($eventIds);
            $totalPayments = Payment::whereIn('event_id', $eventIds)->count();
            $pendingPayments = Payment::whereIn('event_id', $eventIds)
                ->whereIn('status', [Payment::STATUS_PENDING, 'pending'])
                ->count();
            $registeredCount = Payment::whereIn('event_id', $eventIds)
                ->whereIn('status', [Payment::STATUS_VALID, Payment::STATUS_REGISTERED])
                ->count();
            $totalAttendances = Attendance::whereIn('event_id', $eventIds)->count();
            $totalRevenue = Payment::with('event')
                ->whereIn('event_id', $eventIds)
                ->where('status', Payment::STATUS_VALID)
                ->get()
                ->sum(fn ($p) => (float) ($p->event->price ?? 0));
            $recentPayments = Payment::with('event')
                ->whereIn('event_id', $eventIds)
                ->latest()
                ->take(5)
                ->get();
            $contacts = collect();
        } else {
            $totalMembers = Member::count();
            $totalEvents = Event::count();
            $totalPayments = Payment::count();
            $pendingPayments = Payment::whereIn('status', [Payment::STATUS_PENDING, 'pending'])->count();
            $registeredCount = Payment::whereIn('status', [Payment::STATUS_VALID, Payment::STATUS_REGISTERED])->count();
            $totalAttendances = Attendance::count();

            $totalRevenue = Payment::with('event')
                ->where('status', Payment::STATUS_VALID)
                ->get()
                ->sum(fn ($p) => (float) ($p->event->price ?? 0));

            $recentPayments = Payment::with('event')->latest()->take(5)->get();
            $contacts = Contact::orderBy('created_at', 'desc')->take(10)->get();
        }

        return view('admin.dashboard.index', compact(
            'totalMembers',
            'totalEvents',
            'totalPayments',
            'pendingPayments',
            'registeredCount',
            'totalAttendances',
            'totalRevenue',
            'recentPayments',
            'contacts'
        ));
    }
}