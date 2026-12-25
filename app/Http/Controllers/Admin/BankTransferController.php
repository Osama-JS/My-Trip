<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankTransfer;
use App\Models\Payment;
use App\Services\InvoiceService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class BankTransferController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:bank_transfers.view', only: ['index', 'getData', 'show']),
            new Middleware('permission:bank_transfers.approve', only: ['approve']),
            new Middleware('permission:bank_transfers.reject', only: ['reject']),
        ];
    }
    private function buildSummaryStats(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $query = DB::table('bank_transfers')
            ->leftJoin('trip_bookings', 'bank_transfers.trip_booking_id', '=', 'trip_bookings.id');

        if ($dateFrom && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $query->whereDate('bank_transfers.created_at', '>=', $dateFrom);
        }
        if ($dateTo && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $query->whereDate('bank_transfers.created_at', '<=', $dateTo);
        }

        $row = $query->selectRaw("
            COUNT(*) as total_count,
            COALESCE(SUM(COALESCE(trip_bookings.total_price, 0)), 0) as total_amount,
            SUM(CASE WHEN bank_transfers.status = 'pending' THEN 1 ELSE 0 END) as pending_count,
            COALESCE(SUM(CASE WHEN bank_transfers.status = 'pending' THEN COALESCE(trip_bookings.total_price, 0) ELSE 0 END), 0) as pending_amount,
            SUM(CASE WHEN bank_transfers.status = 'approved' THEN 1 ELSE 0 END) as approved_count,
            COALESCE(SUM(CASE WHEN bank_transfers.status = 'approved' THEN COALESCE(trip_bookings.total_price, 0) ELSE 0 END), 0) as approved_amount,
            SUM(CASE WHEN bank_transfers.status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
            COALESCE(SUM(CASE WHEN bank_transfers.status = 'rejected' THEN COALESCE(trip_bookings.total_price, 0) ELSE 0 END), 0) as rejected_amount
        ")->first();

        return [
            'total_count' => (int) ($row->total_count ?? 0),
            'total_amount' => (float) ($row->total_amount ?? 0),
            'pending_count' => (int) ($row->pending_count ?? 0),
            'pending_amount' => (float) ($row->pending_amount ?? 0),
            'approved_count' => (int) ($row->approved_count ?? 0),
            'approved_amount' => (float) ($row->approved_amount ?? 0),
            'rejected_count' => (int) ($row->rejected_count ?? 0),
            'rejected_amount' => (float) ($row->rejected_amount ?? 0),
        ];
    }

    public function index()
    {
        $stats = $this->buildSummaryStats();
        return view('admin.bank_transfers.index', compact('stats'));
    }

    public function getData(Request $request)
    {
        try {
            $dateFrom = $request->filled('date_from') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->date_from)
                ? (string) $request->date_from
                : null;
            $dateTo = $request->filled('date_to') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->date_to)
                ? (string) $request->date_to
                : null;

            $query = BankTransfer::with(['user', 'booking.trip']);

            if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected'], true)) {
                $query->where('status', $request->status);
            }

            if ($dateFrom) {
                $query->whereDate('created_at', '>=', $dateFrom);
            }

            if ($dateTo) {
                $query->whereDate('created_at', '<=', $dateTo);
            }

            $transfers = $query->latest()->get();
            $sarLabel = e(__('SAR'));

            $data = $transfers->map(function ($row) use ($sarLabel) {
                $isAr = app()->getLocale() === 'ar';
                $statusBadge = $row->status === 'approved'
                    ? '<span class="badge bg-success-subtle text-success border border-success border-opacity-25 px-3 py-1 rounded-pill fw-bold"><i class="fa-solid fa-circle-check me-1"></i>' . e($isAr ? 'معتمدة' : __('Approved')) . '</span>'
                    : ($row->status === 'rejected'
                        ? '<span class="badge bg-danger-subtle text-danger border border-danger border-opacity-25 px-3 py-1 rounded-pill fw-bold"><i class="fa-solid fa-circle-xmark me-1"></i>' . e($isAr ? 'مرفوضة' : __('Rejected')) . '</span>'
                        : '<span class="badge bg-warning-subtle text-warning border border-warning border-opacity-25 px-3 py-1 rounded-pill fw-bold"><i class="fa-solid fa-clock me-1"></i>' . e($isAr ? 'معلقة' : __('Pending')) . '</span>');

                $avatarUrl = e($row->user ? $row->user->profile_photo_url : asset('images/default-avatar.png'));
                $userName = e($row->user ? $row->user->full_name : __('Guest'));
                $userEmail = e($row->user ? $row->user->email : '');

                $userInfo = '
                <div class="d-flex align-items-center gap-2">
                    <img src="' . $avatarUrl . '" class="rounded-circle shadow-sm border border-2 border-white flex-shrink-0" style="width: 36px; height: 36px; object-fit: cover;" alt="">
                    <div class="text-truncate" style="max-width: 190px;">
                        <strong class="text-dark d-block text-truncate">' . $userName . '</strong>
                        <small class="text-muted d-block text-truncate">' . $userEmail . '</small>
                    </div>
                </div>';

                $tripTitle = ($row->booking && $row->booking->trip) ? e($row->booking->trip->title) : '—';
                $rawAmount = (float) ($row->booking->total_price ?? 0);
                $senderName = e((string) ($row->sender_name ?? '—'));
                $receiptNo = e((string) ($row->receipt_number ?? '—'));
                $reviewUrl = e(route('admin.bank-transfers.show', $row->id));
                $reviewLabel = e($isAr ? 'مراجعة' : __('Review'));
                $bookingRef = ($row->booking && !empty($row->booking->booking_reference))
                    ? '<div class="text-muted small font-mono mt-1">' . e($row->booking->booking_reference) . '</div>'
                    : '';

                return [
                    'id' => (int) $row->id,
                    'user' => $userInfo,
                    'trip' => '<span class="fw-medium">' . $tripTitle . '</span>' . $bookingRef,
                    'amount' => '<strong class="text-dark font-mono">' . number_format($rawAmount, 2) . ' <span class="text-muted small fw-semibold">' . $sarLabel . '</span></strong>',
                    'amount_raw' => $rawAmount,
                    'sender_name' => '<span class="fw-medium text-dark">' . $senderName . '</span>',
                    'receipt_number' => '<code class="bg-light border px-2 py-1 rounded text-dark fw-bold">' . $receiptNo . '</code>',
                    'status' => $statusBadge,
                    'status_raw' => $row->status,
                    'created_at' => '<span class="text-muted small font-mono">' . e($row->created_at ? $row->created_at->format('Y-m-d H:i') : '—') . '</span>',
                    'actions' => '<div class="v2-actions-inline" style="justify-content: center;">
                                    <a href="' . $reviewUrl . '" class="v2-action-btn v2-action-btn-view bt-review-btn" title="' . $reviewLabel . '">
                                        <i class="fa-regular fa-eye"></i>
                                        <span>' . $reviewLabel . '</span>
                                    </a>
                                  </div>',
                ];
            });

            return response()->json([
                'data' => $data,
                'summary' => $this->buildSummaryStats($dateFrom, $dateTo),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('BankTransferController::getData failed', [
                'error' => $e->getMessage(),
            ]);
            return response()->json(['error' => __('Unable to load bank transfers right now.')], 500);
        }
    }

    public function show($id)
    {
        $transfer = BankTransfer::with(['user', 'booking.trip', 'booking.passengers'])->findOrFail($id);
        return view('admin.bank_transfers.show', compact('transfer'));
    }

    public function approve(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $transfer = BankTransfer::with('booking')->where('id', $id)->lockForUpdate()->firstOrFail();

            if ($transfer->status !== 'pending') {
                DB::rollBack();
                return back()->with('error', __('This transfer has already been processed.'));
            }

            // Lock the booking row to prevent double-approval or approving an already paid/cancelled booking
            $booking = \App\Models\TripBooking::where('id', $transfer->trip_booking_id)->lockForUpdate()->firstOrFail();

            if (in_array($booking->status, ['confirmed', 'paid'], true)) {
                DB::rollBack();
                return back()->with('error', __('This booking has already been paid or confirmed.'));
            }

            if ($booking->status === 'cancelled') {
                DB::rollBack();
                return back()->with('error', __('Cannot approve a bank transfer for a cancelled booking.'));
            }

            // 1. Update Transfer Status
            $transfer->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now()
            ]);

            // Auto-close any other duplicate pending transfers for this same booking
            BankTransfer::where('trip_booking_id', $booking->id)
                ->where('id', '!=', $transfer->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'rejection_reason' => __('Superseded by approved transfer #' . $transfer->id),
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => now(),
                ]);

            // 2. Update Booking Status
            $oldState = $booking->booking_state;
            $booking->update([
                'status' => 'confirmed',
                'booking_state' => \App\Models\TripBooking::STATE_PREPARING // Move to preparing after payment
            ]);

            // Create History for the state change
            \App\Models\BookingHistory::create([
                'trip_booking_id' => $booking->id,
                'user_id' => auth()->id(),
                'action' => 'payment_approved',
                'description' => __('Booking state moved to Preparing after bank transfer approval.'),
                'previous_state' => $oldState,
                'new_state' => \App\Models\TripBooking::STATE_PREPARING,
            ]);

            // 3. Create Payment Record
            $payment = Payment::create([
                'trip_booking_id' => $booking->id,
                'payable_id' => $booking->id,
                'payable_type' => \App\Models\TripBooking::class,
                'user_id' => $transfer->user_id,
                'amount' => $booking->total_price,
                'payment_gateway' => 'bank_transfer',
                'payment_method' => 'manual',
                'transaction_id' => 'BT-' . strtoupper(Str::random(12)),
                'status' => 'paid',
                'raw_response' => [
                    'bank_transfer_id' => $transfer->id,
                    'user_reference' => $transfer->receipt_number,
                    'sender_name' => $transfer->sender_name
                ]
            ]);

            // 4. Generate Invoice & Send Notification
            $invoiceService = app(InvoiceService::class);
            $invoicePath = $invoiceService->generateInvoice($booking);
            
            if ($invoicePath) {
                $payment->update(['invoice_path' => $invoicePath]);
            }

            $notificationService = app(NotificationService::class);
            $notificationService->sendToUser(
                $booking->user,
                'payment_success',
                __('Payment Approved'),
                __('Your bank transfer for booking #:id has been approved. Your trip is now confirmed.', ['id' => $booking->id]),
                ['booking_id' => $booking->id]
            );

            // Also send confirmation email to customer
            if ($booking->user && !empty($booking->user->email)) {
                app(\App\Services\MailService::class)->sendAnnouncement(
                    $booking->user,
                    __('تم اعتماد حوالتك البنكية وتأكيد الحجز #:id', ['id' => $booking->id]),
                    __('تمت مراجعة واعتماد الحوالة البنكية لحجز الرحلة رقم #:id بنجاح، وحجزك مؤكد الآن.', ['id' => $booking->id]),
                    route('customer.bookings.show', $booking->id),
                    __('عرض تفاصيل الحجز')
                );
            }

            // Notify company agents if trip belongs to a partner company
            $booking->loadMissing('trip');
            if ($booking->trip && !empty($booking->trip->company_id)) {
                $notificationService->sendToCompanyAgents(
                    (int) $booking->trip->company_id,
                    __('حجز جديد مؤكد (حوالة بنكية) #:id', ['id' => $booking->id]),
                    __('تم اعتماد الحوالة البنكية لحجز رحلة (:trip) — يرجى مراجعة الطلب ورفع التذاكر.', [
                        'trip' => $booking->trip->title ?? ('#' . $booking->id),
                    ]),
                    ['booking_id' => $booking->id, 'type' => 'trip']
                );
            }

            DB::commit();

            \App\Services\AuditService::log('bank_transfer.approved', $transfer, [
                'status' => 'pending',
            ], [
                'status' => 'approved',
                'trip_booking_id' => $booking->id,
                'amount' => $booking->total_price,
                'payment_id' => $payment->id,
            ]);

            return redirect()->route('admin.bank-transfers.index')->with('success', __('Bank transfer approved successfully.'));

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', __('Error: ') . $e->getMessage());
        }
    }

    public function reject(Request $request, $id)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:1000'
        ]);

        $transfer = BankTransfer::findOrFail($id);

        if ($transfer->status !== 'pending') {
            return back()->with('error', __('This transfer has already been processed.'));
        }

        $transfer->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now()
        ]);

        // Notify user
        $transfer->load('user');
        $notificationService = app(NotificationService::class);
        $notificationService->sendToUser(
            $transfer->user,
            'payment_failed',
            __('Payment Rejected'),
            __('Your bank transfer for booking #:id was rejected. Reason: :reason', ['id' => $transfer->trip_booking_id, 'reason' => $request->rejection_reason]),
            ['booking_id' => $transfer->trip_booking_id]
        );

        // Also email customer with rejection reason
        if ($transfer->user && !empty($transfer->user->email)) {
            app(\App\Services\MailService::class)->sendAnnouncement(
                $transfer->user,
                __('تم رفض الحوالة البنكية للحجز #:id', ['id' => $transfer->trip_booking_id]),
                __('نعتذر، تم رفض الحوالة البنكية لحجزك رقم #:id. السبب: :reason', [
                    'id' => $transfer->trip_booking_id,
                    'reason' => $request->rejection_reason,
                ]),
                route('customer.bookings.show', $transfer->trip_booking_id),
                __('مراجعة الحجز')
            );
        }

        return redirect()->route('admin.bank-transfers.index')->with('success', __('Bank transfer rejected successfully.'));
    }
}
