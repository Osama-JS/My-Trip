<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\TicketMessage;
use App\Models\TicketRating;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    public function index(Request $request)
    {
        $query = auth()->user()->supportTickets();

        $status = $request->get('status');
        $category = $request->get('category');
        $priority = $request->get('priority');
        $search = $request->get('search');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        if ($status && in_array($status, ['open', 'pending', 'closed'])) {
            $query->where('status', $status);
        }

        if ($category && in_array($category, ['technical', 'financial', 'booking', 'general'])) {
            $query->where('category', $category);
        }

        if ($priority && in_array($priority, ['low', 'medium', 'high', 'urgent'])) {
            $query->where('priority', $priority);
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                  ->orWhereHas('messages', function($mq) use ($search) {
                      $mq->where('message', 'like', "%{$search}%");
                  });
            });
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $tickets = $query->latest('updated_at')->paginate(10)->withQueryString();

        // Fetch counts for stats boxes
        $stats = [
            'total'   => auth()->user()->supportTickets()->count(),
            'open'    => auth()->user()->supportTickets()->where('status', 'open')->count(),
            'pending' => auth()->user()->supportTickets()->where('status', 'pending')->count(),
            'closed'  => auth()->user()->supportTickets()->where('status', 'closed')->count(),
        ];

        return view('frontend.customer.support.index', compact('tickets', 'stats'));
    }

    public function create()
    {
        return view('frontend.customer.support.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'category' => 'required|string',
            'priority' => 'required|in:low,medium,high,urgent',
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,docx|max:5120',
        ]);

        $ticket = SupportTicket::create([
            'user_id' => auth()->id(),
            'subject' => $request->subject,
            'category' => $request->category,
            'priority' => $request->priority,
            'status' => 'open',
        ]);

        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('tickets/attachments', 'local');
                $attachments[] = $path;
            }
        }

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'sender_id' => auth()->id(),
            'message' => $request->message,
            'attachments' => $attachments,
        ]);

        try {
            app(\App\Services\NotificationService::class)->sendToAdmins(
                __('تذكرة دعم فني جديدة #:id', ['id' => $ticket->id]),
                __('قام العميل :name بفتح تذكرة دعم جديدة: :subject', [
                    'name' => auth()->user()->full_name ?? auth()->user()->email,
                    'subject' => $ticket->subject,
                ]),
                ['ticket_id' => $ticket->id, 'priority' => $ticket->priority, 'category' => $ticket->category]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Failed to notify admins of new ticket #{$ticket->id}: " . $e->getMessage());
        }

        return redirect()->route('customer.support.show', $ticket->id)->with('success', __('Ticket created successfully.'));
    }

    public function show($id)
    {
        $ticket = auth()->user()->supportTickets()->with(['messages.sender', 'rating'])->findOrFail($id);
        return view('frontend.customer.support.show', compact('ticket'));
    }

    public function reply(Request $request, $id)
    {
        $ticket = auth()->user()->supportTickets()->findOrFail($id);

        if ($ticket->status === 'closed') {
            return back()->with('error', __('You cannot reply to a closed ticket.'));
        }

        $request->validate([
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,docx|max:5120',
        ]);

        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('tickets/attachments', 'local');
                $attachments[] = $path;
            }
        }

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'sender_id' => auth()->id(),
            'message' => $request->message,
            'attachments' => $attachments,
        ]);

        // If ticket was pending (answered by admin), it goes back to open/pending status
        // Usually, we keep it as pending or mark as open for admin to see new reply
        if ($ticket->status === 'pending') {
            $ticket->update(['status' => 'open']);
        }

        try {
            app(\App\Services\NotificationService::class)->sendToAdmins(
                __('رد جديد على تذكرة دعم #:id', ['id' => $ticket->id]),
                __('أضاف العميل :name رداً جديداً على التذكرة: :subject', [
                    'name' => auth()->user()->full_name ?? auth()->user()->email,
                    'subject' => $ticket->subject,
                ]),
                ['ticket_id' => $ticket->id]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Failed to notify admins of ticket reply #{$ticket->id}: " . $e->getMessage());
        }

        return back()->with('success', __('Reply sent successfully.'));
    }

    public function rate(Request $request, $id)
    {
        $ticket = auth()->user()->supportTickets()->findOrFail($id);

        if ($ticket->status !== 'closed') {
            return back()->with('error', __('You can only rate closed tickets.'));
        }

        if ($ticket->rating) {
            return back()->with('error', __('You have already rated this ticket.'));
        }

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        TicketRating::create([
            'ticket_id' => $ticket->id,
            'user_id' => auth()->id(),
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return back()->with('success', __('Thank you for your feedback!'));
    }
}
