<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\TicketMessage;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SupportTicketController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:support.view', only: ['index', 'show']),
            new Middleware('permission:support.reply', only: ['reply']),
            new Middleware('permission:support.update_status', only: ['updateStatus']),
            new Middleware('permission:support.assign', only: ['assign']),
        ];
    }
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }
    public function index(Request $request)
    {
        $query = SupportTicket::with(['user', 'assignedAdmin'])
            ->withCount('messages')
            ->latest();

        if ($request->filled('status') && in_array($request->status, ['open', 'pending', 'closed', 'resolved'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority') && in_array($request->priority, ['high', 'medium', 'low', 'urgent'], true)) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('assigned')) {
            if ($request->assigned === 'unassigned') {
                $query->whereNull('assigned_to');
            } elseif ($request->assigned === 'me') {
                $query->where('assigned_to', auth()->id());
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', '%' . $search . '%')
                  ->orWhere('id', is_numeric($search) ? (int) $search : -1)
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('first_name', 'like', '%' . $search . '%')
                         ->orWhere('last_name', 'like', '%' . $search . '%')
                         ->orWhere('email', 'like', '%' . $search . '%');
                  });
            });
        }

        $statsRow = SupportTicket::selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_count,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
            SUM(CASE WHEN status IN ('closed', 'resolved') THEN 1 ELSE 0 END) as closed_count,
            SUM(CASE WHEN priority IN ('high', 'urgent') AND status NOT IN ('closed', 'resolved') THEN 1 ELSE 0 END) as high_open_count,
            SUM(CASE WHEN assigned_to IS NULL AND status NOT IN ('closed', 'resolved') THEN 1 ELSE 0 END) as unassigned_count
        ")->first();

        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'open' => (int) ($statsRow->open_count ?? 0),
            'pending' => (int) ($statsRow->pending_count ?? 0),
            'closed' => (int) ($statsRow->closed_count ?? 0),
            'high_open' => (int) ($statsRow->high_open_count ?? 0),
            'unassigned' => (int) ($statsRow->unassigned_count ?? 0),
        ];

        $perPage = in_array((int) $request->input('per_page'), [10, 15, 25, 50, 100], true) ? (int) $request->input('per_page') : 15;
        $tickets = $query->paginate($perPage)->withQueryString();

        return view('admin.support.index', compact('tickets', 'stats'));
    }

    public function show($id)
    {
        $ticket = SupportTicket::with(['user', 'messages.sender', 'rating'])->findOrFail($id);
        
        // Mark as pending if it was open and admin is viewing it (optional logic)
        // if ($ticket->status === 'open') {
        //     $ticket->update(['status' => 'pending', 'assigned_to' => auth()->id()]);
        // }

        $admins = \App\Models\User::where('user_type', \App\Models\User::TYPE_ADMIN)->get();

        return view('admin.support.show', compact('ticket', 'admins'));
    }

    public function reply(Request $request, $id)
    {
        $request->validate([
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,docx|max:5120',
        ]);

        $ticket = SupportTicket::findOrFail($id);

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

        // If ticket was closed, re-opening it is usually not standard for admins unless explicit
        if ($ticket->status === 'open') {
            $ticket->update(['status' => 'pending', 'assigned_to' => auth()->id()]);
        }

        // Send notification to user
        try {
            $title = __('رد جديد على تذكرتك');
            $body = __('تم الرد على تذكرتك: ') . $ticket->subject;
            $this->notificationService->sendToUser(
                $ticket->user,
                Notification::TYPE_SUPPORT_REPLY,
                $title,
                $body,
                ['ticket_id' => $ticket->id]
            );
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to send support reply notification: " . $e->getMessage());
        }

        return back()->with('success', __('Reply sent successfully.'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:open,pending,closed',
        ]);

        $ticket = SupportTicket::findOrFail($id);
        $ticket->update(['status' => $request->status]);

        return back()->with('success', __('Ticket status updated to ' . $request->status));
    }

    public function assign(Request $request, $id)
    {
        $ticket = SupportTicket::findOrFail($id);
        $ticket->update(['assigned_to' => auth()->id()]);

        return back()->with('success', __('Ticket assigned to you.'));
    }
}
