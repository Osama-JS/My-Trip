<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\TripBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AgentBookingController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $company = $user->company;
        $query = TripBooking::whereHas('trip', function ($q) use ($company) {
            $q->where('company_id', $company->id);
        })->with(['trip', 'user']);

        // Stats (unfiltered)
        $stats = [
            'total'     => (clone $query)->count(),
            'received'  => (clone $query)->where('booking_state', TripBooking::STATE_RECEIVED)->count(),
            'confirmed' => (clone $query)->where('booking_state', TripBooking::STATE_CONFIRMED)->count(),
            'cancelled' => (clone $query)->where('booking_state', TripBooking::STATE_CANCELLED)->count(),
        ];

        // Apply Filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function($q) use ($search) {
                $q->where('first_name', 'like', "%$search%")
                  ->orWhere('last_name', 'like', "%$search%")
                  ->orWhere('email', 'like', "%$search%");
            });
        }

        if ($request->filled('trip_id')) {
            $query->where('trip_id', $request->trip_id);
        }

        if ($request->filled('status')) {
            $query->where('booking_state', $request->status);
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $bookings = $query->latest()->paginate(10)->withQueryString();

        $trips = \App\Models\Trip::where('company_id', $company->id)->get();
        $states = [
            TripBooking::STATE_RECEIVED,
            TripBooking::STATE_PREPARING,
            TripBooking::STATE_CONFIRMED,
            TripBooking::STATE_TICKETS_SENT,
            TripBooking::STATE_CANCELLED,
        ];

        return view('frontend.agent.bookings.index', compact('bookings', 'stats', 'trips', 'states'));
    }

    public function show(TripBooking $booking)
    {
        $this->authorizeAgent($booking);
        $booking->load([
            'passengers', 
            'trip.images', 
            'trip.toCountry', 
            'trip.toCity', 
            'trip.fromCountry', 
            'trip.fromCity', 
            'user', 
            'package', 
            'season'
        ]);
        return view('frontend.agent.bookings.show', compact('booking'));
    }

    public function uploadTickets(Request $request, TripBooking $booking)
    {
        $this->authorizeAgent($booking);

        $request->validate([
            'tickets_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        if ($request->hasFile('tickets_file')) {
            $path = $request->file('tickets_file')->store('bookings/tickets', 'local');
            $booking->update([
                'ticket_file_path' => $path,
                'booking_state'    => TripBooking::STATE_TICKETS_SENT,
            ]);

            try {
                // Notify passenger/user via in-app, push, and email
                if ($booking->user) {
                    app(\App\Services\NotificationService::class)->sendToUser(
                        $booking->user,
                        \App\Models\Notification::TYPE_TICKET_UPLOADED,
                        __('Tickets Uploaded'),
                        __('Your tickets for :trip have been uploaded. You can download them from your dashboard.', [
                            'trip' => $booking->trip->title ?? ('#' . $booking->id),
                        ]),
                        ['booking_id' => $booking->id, 'type' => 'trip']
                    );
                    $booking->user->notify(new \App\Notifications\TicketUploadedNotification($booking));
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning("Failed to send ticket uploaded notification for TripBooking #{$booking->id}: " . $e->getMessage());
            }
        }

        return back()->with('success', __('Tickets uploaded successfully and sent to customer'));
    }

    protected function authorizeAgent(TripBooking $booking)
    {
        if ($booking->trip->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized action.');
        }
    }
}
