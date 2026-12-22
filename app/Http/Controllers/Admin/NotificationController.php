<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\NotificationService; // ✅ هنا
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class NotificationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:notifications.view', only: ['index', 'getData', 'searchUsers', 'headerFeed']),
            new Middleware('permission:notifications.send', only: ['send']),
            new Middleware('permission:notifications.mark_read', only: ['markAsRead', 'markAllRead']),
            new Middleware('permission:notifications.delete', only: ['destroy']),
        ];
    }
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Header notifications & live operational action center feed.
     */
    public function headerFeed(Request $request)
    {
        $user = auth()->user();
        $filter = $request->get('filter', 'all');

        $unreadNotificationsCount = 0;
        $mappedNotifications = collect();

        if ($user && Schema::hasTable('notifications')) {
            $baseQuery = Notification::where('user_id', $user->id);
            $unreadNotificationsCount = (clone $baseQuery)->where('is_read', false)->count();

            $listQuery = (clone $baseQuery)->latest()->limit(12);
            if ($filter === 'unread') {
                $listQuery->where('is_read', false);
            }

            $mappedNotifications = $listQuery->get()->map(function (Notification $n) {
                $meta = $this->resolveNotificationMeta($n);

                return [
                    'id'          => $n->id,
                    'type'        => $n->type,
                    'type_label'  => $this->getTypeLabel((string) $n->type),
                    'title'       => $n->title,
                    'content'     => Str::limit((string) $n->content, 90),
                    'is_read'     => (bool) $n->is_read,
                    'time_ago'    => $n->created_at ? $n->created_at->diffForHumans() : '',
                    'created_at'  => $n->created_at ? $n->created_at->format('Y-m-d H:i') : '',
                    'icon_class'  => $meta['icon'],
                    'color_class' => $meta['color'],
                    'url'         => $meta['url'],
                ];
            })->values();
        }

        // Live Operational Action Center alerts for admins
        $actionAlerts = [];

        $pendingTransfers = 0;
        if (Schema::hasTable('bank_transfers')) {
            $pendingTransfers = (int) DB::table('bank_transfers')->where('status', 'pending')->count();
        }
        $actionAlerts[] = [
            'key'      => 'pending_transfers',
            'title'    => __('Pending Bank Transfers'),
            'subtitle' => $pendingTransfers > 0 ? __('Awaiting admin approval') : __('All transfers reviewed'),
            'count'    => $pendingTransfers,
            'url'      => Route::has('admin.bank-transfers.index') ? route('admin.bank-transfers.index') : '#',
            'icon'     => 'fa-solid fa-building-columns',
            'color'    => 'warning',
        ];

        $openTickets = 0;
        if (Schema::hasTable('support_tickets')) {
            $openTickets = (int) DB::table('support_tickets')->whereIn('status', ['open', 'in_progress'])->count();
        }
        $actionAlerts[] = [
            'key'      => 'open_tickets',
            'title'    => __('Open Support Tickets'),
            'subtitle' => $openTickets > 0 ? __('Customer inquiries need response') : __('Support inbox is clear'),
            'count'    => $openTickets,
            'url'      => Route::has('admin.support.index') ? route('admin.support.index') : '#',
            'icon'     => 'fa-solid fa-headset',
            'color'    => 'danger',
        ];

        $pendingTripBookings = 0;
        if (Schema::hasTable('trip_bookings')) {
            $pendingTripBookings = (int) DB::table('trip_bookings')->where('status', 'pending')->count();
        }
        $actionAlerts[] = [
            'key'      => 'pending_trip_bookings',
            'title'    => __('Pending Trip Bookings'),
            'subtitle' => $pendingTripBookings > 0 ? __('Bookings awaiting review') : __('No pending trip bookings'),
            'count'    => $pendingTripBookings,
            'url'      => Route::has('admin.trip-bookings.index') ? route('admin.trip-bookings.index') : '#',
            'icon'     => 'fa-solid fa-suitcase-rolling',
            'color'    => 'info',
        ];

        $failedJobs = 0;
        if (Schema::hasTable('failed_jobs')) {
            $failedJobs = (int) DB::table('failed_jobs')->count();
        }
        $actionAlerts[] = [
            'key'      => 'failed_jobs',
            'title'    => __('Failed Background Jobs'),
            'subtitle' => $failedJobs > 0 ? __('Queue errors detected') : __('All queues running smoothly'),
            'count'    => $failedJobs,
            'url'      => Route::has('admin.system.health') ? route('admin.system.health') : '#',
            'icon'     => 'fa-solid fa-triangle-exclamation',
            'color'    => 'danger',
        ];

        $actionTotalCount = (int) collect($actionAlerts)->sum('count');
        $totalBadgeCount = $unreadNotificationsCount + $actionTotalCount;

        return response()->json([
            'success'           => true,
            'unread_count'      => $unreadNotificationsCount,
            'action_count'      => $actionTotalCount,
            'total_badge_count' => $totalBadgeCount,
            'notifications'     => $mappedNotifications,
            'action_alerts'     => $actionAlerts,
            'fetched_at'        => now()->format('H:i:s'),
        ]);
    }

    /**
     * Mark a single notification as read for the authenticated admin.
     */
    public function markAsRead(Request $request, int $id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => __('Notification not found'),
            ], 404);
        }

        if (!$notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        $unreadCount = Notification::where('user_id', auth()->id())
            ->where('is_read', false)
            ->count();

        return response()->json([
            'success'      => true,
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Mark all notifications as read for the authenticated admin.
     */
    public function markAllRead(Request $request)
    {
        Notification::where('user_id', auth()->id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'success'      => true,
            'unread_count' => 0,
            'message'      => __('All notifications marked as read.'),
        ]);
    }

    /**
     * Show the notifications management page.
     */
    public function index()
    {
        $stats = [
            'total' => Notification::count(),
            'unread' => Notification::where('is_read', false)->count(),
            'today' => Notification::whereDate('created_at', today())->count(),
            'users_with_fcm' => User::whereNotNull('fcm_token')->where('fcm_token', '!=', '')->count(),
            'total_users' => User::count(),
        ];

        return view('admin.notifications.index', compact('stats'));
    }

    /**
     * Get notifications history for DataTable / Admin V2 table.
     */
    public function getData(Request $request)
    {
        $query = Notification::with('user')->latest();

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by read status
        if ($request->input('status') === 'read') {
            $query->where('is_read', true);
        } elseif ($request->input('status') === 'unread') {
            $query->where('is_read', false);
        }

        // Search title, content, or recipient user
        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('content', 'like', "%{$term}%")
                  ->orWhereHas('user', function ($uq) use ($term) {
                      $uq->where('first_name', 'like', "%{$term}%")
                         ->orWhere('last_name', 'like', "%{$term}%")
                         ->orWhere('email', 'like', "%{$term}%");
                  });
            });
        }

        // Filter by date range
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $perPage = in_array((int) request('per_page'), [10, 15, 25, 50, 100], true)
            ? (int) request('per_page')
            : 15;
        $notifications = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'data' => $notifications->map(function (Notification $n) {
                $meta = $this->resolveNotificationMeta($n);
                $isBroadcast = $n->user_id === null;

                if ($n->user) {
                    $userName = trim(($n->user->first_name ?? '') . ' ' . ($n->user->last_name ?? ''))
                        ?: ($n->user->name ?? __('User'));
                    $userEmail = $n->user->email ?: '-';
                    $userInitials = mb_strtoupper(mb_substr($userName, 0, 1));
                } else {
                    $userName = __('All Users');
                    $userEmail = '-';
                    $userInitials = 'ALL';
                }

                return [
                    'id'           => $n->id,
                    'type'         => $n->type,
                    'type_label'   => $this->getTypeLabel((string) $n->type),
                    'icon_class'   => $meta['icon'],
                    'color_class'  => $meta['color'],
                    'title'        => $n->title,
                    'content'      => Str::limit((string) $n->content, 85),
                    'full_content' => (string) $n->content,
                    'is_broadcast' => $isBroadcast,
                    'user_name'    => $userName,
                    'user_email'   => $userEmail,
                    'user_initials'=> $userInitials,
                    'is_read'      => (bool) $n->is_read,
                    'created_at'   => $n->created_at ? $n->created_at->format('Y-m-d H:i') : '-',
                    'time_ago'     => $n->created_at ? $n->created_at->diffForHumans() : '',
                ];
            }),
            'pagination' => [
                'current_page' => $notifications->currentPage(),
                'last_page'    => $notifications->lastPage(),
                'per_page'     => $notifications->perPage(),
                'total'        => $notifications->total(),
                'from'         => $notifications->firstItem() ?? 0,
                'to'           => $notifications->lastItem() ?? 0,
            ],
        ]);
    }

    /**
     * Search users for autocomplete.
     */
    public function searchUsers(Request $request)
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $users = User::where(function ($q) use ($query) {
            $q->where('first_name', 'like', "%{$query}%")
              ->orWhere('last_name', 'like', "%{$query}%")
              ->orWhere('email', 'like', "%{$query}%")
              ->orWhere('phone', 'like', "%{$query}%");
        })
        ->select('id', 'first_name', 'last_name','email', 'phone', 'fcm_token')
        ->limit(20)
        ->get()
        ->map(function ($user) {
            return [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'has_fcm' => !empty($user->fcm_token),
            ];
        });

        return response()->json($users);
    }

    /**
     * Send notification (broadcast or targeted).
     */
    public function send(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title_ar' => 'required|string|max:255',
            'title_en' => 'required|string|max:255',
            'body_ar' => 'required|string|max:1000',
            'body_en' => 'required|string|max:1000',
            'type' => 'required|string|in:general,promotion,new_trip,booking_reminder,favorite_trip_update',
            'target' => 'required|in:all,selected',
            'user_ids' => 'required_if:target,selected|array',
            'user_ids.*' => 'integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $type = $request->type;
        $titleAr = $request->title_ar;
        $titleEn = $request->title_en;
        $bodyAr = $request->body_ar;
        $bodyEn = $request->body_en;

        // Use Arabic as default (or based on app locale)
        $title = $titleAr;
        $body = $bodyAr;

        $data = [
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'body_ar' => $bodyAr,
            'body_en' => $bodyEn,
            'sent_by' => auth()->user()->last_name ?? 'Admin',
        ];

        $sentCount = 0;

        try {
            if ($request->target === 'all') {
                // Broadcast to all active users (DB in-app + FCM push if available)
                $this->notificationService->sendToAll($type, $title, $body, $data);
                $sentCount = User::where('status', 'active')->count();

                Log::info("Admin broadcast notification sent to {$sentCount} users", [
                    'type' => $type,
                    'title' => $title,
                    'admin' => auth()->user()->last_name ?? 'Admin',
                ]);
            } else {
                // Targeted notification to selected users
                $userIds = $request->user_ids;
                $this->notificationService->sendToUsers($userIds, $type, $title, $body, $data);
                $sentCount = count($userIds);

                Log::info("Admin targeted notification sent to {$sentCount} users", [
                    'type' => $type,
                    'title' => $title,
                    'user_ids' => $userIds,
                    'admin' => auth()->user()->name ?? 'Admin',
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => __('Notification sent successfully to :count users', ['count' => $sentCount]),
                'sent_count' => $sentCount,
            ]);
        } catch (\Exception $e) {
            Log::error("Admin notification send error: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('Failed to send notification: ') . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a notification from history.
     */
    public function destroy($id)
    {
        $notification = Notification::find($id);
        if (!$notification) {
            return response()->json(['success' => false, 'message' => __('Notification not found')], 404);
        }

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => __('Notification deleted successfully'),
        ]);
    }

    /**
     * Resolve UI icon, badge color, and target URL for a notification item.
     */
    private function resolveNotificationMeta(Notification $n): array
    {
        $type = (string) $n->type;
        $data = is_array($n->data) ? $n->data : [];

        $url = $data['url'] ?? null;
        if (!$url && !empty($data['ticket_id']) && Route::has('admin.support.show')) {
            $url = route('admin.support.show', $data['ticket_id']);
        } elseif (!$url && !empty($data['trip_booking_id']) && Route::has('admin.trip_bookings.show')) {
            $url = route('admin.trip_bookings.show', $data['trip_booking_id']);
        }

        [$icon, $color] = match ($type) {
            Notification::TYPE_BOOKING_CONFIRMED    => ['fa-solid fa-circle-check', 'success'],
            Notification::TYPE_BOOKING_CANCELLED    => ['fa-solid fa-ban', 'danger'],
            Notification::TYPE_PAYMENT_SUCCESS      => ['fa-solid fa-credit-card', 'success'],
            Notification::TYPE_PAYMENT_FAILED       => ['fa-solid fa-triangle-exclamation', 'danger'],
            Notification::TYPE_BOOKING_REMINDER     => ['fa-solid fa-clock', 'warning'],
            'booking_expiry_warning'                => ['fa-solid fa-hourglass-half', 'warning'],
            Notification::TYPE_FAVORITE_TRIP_UPDATE => ['fa-solid fa-heart', 'info'],
            Notification::TYPE_SUPPORT_REPLY        => ['fa-solid fa-headset', 'primary'],
            'wallet_refund', 'wallet_transaction'   => ['fa-solid fa-wallet', 'success'],
            'ticket_uploaded'                       => ['fa-solid fa-ticket', 'info'],
            'insurance_issued'                      => ['fa-solid fa-shield-halved', 'success'],
            'admin_alert'                           => ['fa-solid fa-bell-concierge', 'danger'],
            'agent_booking'                         => ['fa-solid fa-briefcase', 'primary'],
            Notification::TYPE_NEW_TRIP             => ['fa-solid fa-plane-departure', 'primary'],
            Notification::TYPE_PROMOTION            => ['fa-solid fa-tag', 'warning'],
            default                                 => ['fa-solid fa-bell', 'primary'],
        };

        return [
            'icon'  => $icon,
            'color' => $color,
            'url'   => $url,
        ];
    }

    /**
     * Get human-readable type label.
     */
    private function getTypeLabel(string $type): string
    {
        return match ($type) {
            'booking_confirmed'      => __('Booking Confirmed'),
            'booking_cancelled'      => __('Booking Cancelled'),
            'payment_success'        => __('Payment Success'),
            'payment_failed'         => __('Payment Failed'),
            'booking_reminder'       => __('Booking Reminder'),
            'booking_expiry_warning' => __('Booking Expiry Warning'),
            'favorite_trip_update'   => __('Favorite Update'),
            'support_reply'          => __('Support Reply'),
            'wallet_refund'          => __('Wallet Refund'),
            'wallet_transaction'     => __('Wallet Transaction'),
            'ticket_uploaded'        => __('Ticket Uploaded'),
            'insurance_issued'       => __('Insurance Issued'),
            'admin_alert'            => __('Admin Alert'),
            'agent_booking'          => __('Agent Booking'),
            'new_trip'               => __('New Trip'),
            'promotion'              => __('Promotion'),
            'general'                => __('General'),
            default                  => $type,
        };
    }
}
