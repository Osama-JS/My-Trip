<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PaymentLogController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:payments.view', only: ['index']),
            new Middleware('permission:payments.view|payments.payload.view', only: ['show']),
        ];
    }
    /**
     * Display a listing of payment logs.
     */
    public function index(Request $request)
    {
        $query = Payment::with(['user', 'payable', 'booking.user', 'booking.trip'])->latest();

        // Search by transaction ID, booking ID, payment method, or customer details
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                  ->orWhere('trip_booking_id', 'like', "%{$search}%")
                  ->orWhere('payable_id', 'like', "%{$search}%")
                  ->orWhere('payment_method', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('booking.user', function ($buq) use ($search) {
                      $buq->where('first_name', 'like', "%{$search}%")
                          ->orWhere('last_name', 'like', "%{$search}%")
                          ->orWhere('email', 'like', "%{$search}%")
                          ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by Gateway
        if ($request->filled('gateway')) {
            $query->where('payment_gateway', $request->gateway);
        }

        // Filter by Status (normalize paid/completed/approved/success)
        if ($request->filled('status')) {
            if (in_array($request->status, ['paid', 'success', 'completed', 'approved'], true)) {
                $query->whereIn('status', ['paid', 'success', 'completed', 'approved']);
            } else {
                $query->where('status', $request->status);
            }
        }

        $payments = $query->paginate(in_array((int) request('per_page'), [10, 20, 25, 50, 100]) ? (int) request('per_page') : 20)->withQueryString();

        return view('admin.payments.index', compact('payments'));
    }


     /**
     * Display the specified payment detail (raw response).
     */
    public function show($id)
    {
        $payment = Payment::with(['booking.user', 'booking.trip'])->findOrFail($id);
        return response()->json($payment);
    }
}
