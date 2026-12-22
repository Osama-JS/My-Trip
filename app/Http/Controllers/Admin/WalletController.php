<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class WalletController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:wallets.view', only: ['index', 'show']),
            new Middleware('permission:wallets.credit_debit', only: ['addTransaction']),
        ];
    }
    protected $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    public function index(Request $request)
    {
        $query = Wallet::with('user')->withCount('transactions');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && in_array($request->status, ['active', 'frozen', 'suspended', 'inactive'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->input('balance_filter') === 'positive') {
            $query->where('balance', '>', 0);
        } elseif ($request->input('balance_filter') === 'zero') {
            $query->where('balance', '<=', 0);
        }

        match ($request->input('sort')) {
            'balance_asc' => $query->orderBy('balance', 'asc'),
            'latest'      => $query->latest('id'),
            default       => $query->orderByDesc('balance'),
        };

        $wallets = $query->paginate(in_array((int) request('per_page'), [10, 15, 25, 50, 100]) ? (int) request('per_page') : 15)->withQueryString();

        $stats = [
            'total_balance'    => (float) Wallet::sum('balance'),
            'total_wallets'    => (int) Wallet::count(),
            'positive_wallets' => (int) Wallet::where('balance', '>', 0)->count(),
            'total_credits'    => (float) \App\Models\WalletTransaction::where('type', 'credit')->sum('amount'),
            'total_debits'     => (float) \App\Models\WalletTransaction::where('type', 'debit')->sum('amount'),
        ];

        return view('admin.wallets.index', compact('wallets', 'stats'));
    }

    public function show($id)
    {
        $wallet = Wallet::with(['user', 'transactions' => function($q) {
            $q->orderBy('created_at', 'desc');
        }])->findOrFail($id);

        return view('admin.wallets.show', compact('wallet'));
    }

    public function addTransaction(Request $request, $id)
    {
        $request->validate([
            'type' => 'required|in:credit,debit',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
        ]);

        $wallet = Wallet::findOrFail($id);

        try {
            if ($request->type == 'credit') {
                $tx = $this->walletService->credit($wallet->id, $request->amount, $request->description, 'Admin Action', auth()->id());
            } else {
                $tx = $this->walletService->debit($wallet->id, $request->amount, $request->description, 'Admin Action', auth()->id());
            }

            \App\Services\AuditService::log('wallet.manual_' . $request->type, $wallet, [
                'balance_before' => $tx->balance_before,
            ], [
                'amount' => $request->amount,
                'balance_after' => $tx->balance_after,
                'description' => $request->description,
                'transaction_id' => $tx->id,
            ]);

            $wallet->loadMissing('user');
            if ($wallet->user) {
                $isCredit = $request->type === 'credit';
                app(\App\Services\NotificationService::class)->sendToUser(
                    $wallet->user,
                    \App\Models\Notification::TYPE_WALLET_TRANSACTION,
                    $isCredit ? __('تم شحن رصيد محفظتك') : __('تم خصم مبلغ من محفظتك'),
                    $isCredit
                        ? __('تمت إضافة :amount ريال إلى محفظتك. الرصيد الحالي: :balance ريال. السبب: :desc', [
                            'amount' => number_format((float) $request->amount, 2),
                            'balance' => number_format((float) $tx->balance_after, 2),
                            'desc' => $request->description,
                        ])
                        : __('تم خصم :amount ريال من محفظتك. الرصيد الحالي: :balance ريال. السبب: :desc', [
                            'amount' => number_format((float) $request->amount, 2),
                            'balance' => number_format((float) $tx->balance_after, 2),
                            'desc' => $request->description,
                        ]),
                    [
                        'wallet_id' => $wallet->id,
                        'transaction_id' => $tx->id,
                        'transaction_type' => $request->type,
                        'amount' => (float) $request->amount,
                        'balance_after' => (float) $tx->balance_after,
                    ]
                );
            }

            return back()->with('success', __('Transaction added successfully.'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
