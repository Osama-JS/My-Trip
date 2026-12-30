<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class WalletController extends Controller
{
    #[OA\Get(
        path: "/api/user/wallet",
        summary: "Get Customer Wallet Details",
        operationId: "getWalletDetails",
        description: "Returns the authenticated customer's wallet balance and currency.",
        tags: ["Wallet"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: "Wallet details retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Wallet details retrieved successfully."),
                        new OA\Property(property: "data", type: "object", properties: [
                            new OA\Property(property: "balance", type: "number", format: "float", example: 150.50),
                            new OA\Property(property: "total_credit", type: "number", format: "float", example: 500.00),
                            new OA\Property(property: "total_debit", type: "number", format: "float", example: 349.50),
                            new OA\Property(property: "currency", type: "string", example: "SAR"),
                            new OA\Property(property: "status", type: "string", example: "active")
                        ])
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function getWallet(Request $request)
    {
        $wallet = app(\App\Services\WalletService::class)->getOrCreateWallet($request->user()->id);

        $totalCredit = $wallet->transactions()->where('type', 'credit')->sum('amount');
        $totalDebit = $wallet->transactions()->where('type', 'debit')->sum('amount');

        return response()->json([
            'error' => false,
            'message' => __('Wallet details retrieved successfully.'),
            'data' => [
                'balance' => (float) $wallet->balance,
                'total_credit' => (float) $totalCredit,
                'total_debit' => (float) $totalDebit,
                'currency' => $wallet->currency,
                'status' => $wallet->status,
            ]
        ]);
    }

    #[OA\Get(
        path: "/api/user/wallet/transactions",
        summary: "Get Wallet Transactions History",
        operationId: "getWalletTransactions",
        description: "Returns a paginated list of the customer's wallet transactions with search and filter support.",
        tags: ["Wallet"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "page",
                in: "query",
                description: "Page number for pagination",
                required: false,
                schema: new OA\Schema(type: "integer", default: 1)
            ),
            new OA\Parameter(
                name: "type",
                in: "query",
                description: "Filter by transaction type (credit or debit)",
                required: false,
                schema: new OA\Schema(type: "string", enum: ["credit", "debit"])
            ),
            new OA\Parameter(
                name: "search",
                in: "query",
                description: "Search in transaction description",
                required: false,
                schema: new OA\Schema(type: "string")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Transactions retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "error", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Transactions retrieved successfully."),
                        new OA\Property(property: "data", type: "object", properties: [
                            new OA\Property(property: "transactions", type: "object", properties: [
                                new OA\Property(property: "current_page", type: "integer", example: 1),
                                new OA\Property(property: "data", type: "array", items: new OA\Items(
                                    properties: [
                                        new OA\Property(property: "id", type: "integer", example: 101),
                                        new OA\Property(property: "wallet_id", type: "integer", example: 1),
                                        new OA\Property(property: "amount", type: "number", format: "float", example: 50.00),
                                        new OA\Property(property: "type", type: "string", example: "credit"),
                                        new OA\Property(property: "balance_before", type: "number", format: "float", example: 100.00),
                                        new OA\Property(property: "balance_after", type: "number", format: "float", example: 150.00),
                                        new OA\Property(property: "description", type: "string", example: "Refund for booking #12345"),
                                        new OA\Property(property: "reference_id", type: "integer", example: 12345),
                                        new OA\Property(property: "reference_type", type: "string", example: "App\\Models\\FlightBooking"),
                                        new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2024-05-01T12:00:00Z")
                                    ]
                                )),
                                new OA\Property(property: "total", type: "integer", example: 50),
                                new OA\Property(property: "per_page", type: "integer", example: 15)
                            ])
                        ])
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function getTransactions(Request $request)
    {
        $wallet = app(\App\Services\WalletService::class)->getOrCreateWallet($request->user()->id);

        $query = $wallet->transactions()->orderBy('created_at', 'desc');

        // Filtering by type
        if ($request->has('type') && in_array($request->type, ['credit', 'debit'])) {
            $query->where('type', $request->type);
        }

        // Searching in description
        if ($request->has('search') && !empty($request->search)) {
            $query->where('description', 'like', '%' . $request->search . '%');
        }

        $perPage = min(max((int) $request->get('per_page', 15), 1), 100);
        $transactions = $query->paginate($perPage);

        return response()->json([
            'error' => false,
            'message' => __('Transactions retrieved successfully.'),
            'data' => [
                'transactions' => $transactions
            ]
        ]);
    }

    /**
     * Build filtered wallet statement query & computed summary balances.
     */
    private function buildStatementData(Request $request): array
    {
        $user   = $request->user();
        $wallet = app(\App\Services\WalletService::class)->getOrCreateWallet($user->id);

        $dateFrom = $request->filled('date_from') ? \Carbon\Carbon::parse($request->input('date_from'))->startOfDay() : null;
        $dateTo   = $request->filled('date_to') ? \Carbon\Carbon::parse($request->input('date_to'))->endOfDay() : null;
        $type     = in_array($request->input('type'), ['credit', 'debit'], true) ? $request->input('type') : 'all';

        // Opening balance before date_from (sum of credits - debits prior to date_from)
        $openingBalance = 0.0;
        if ($dateFrom) {
            $priorCredit = (float) $wallet->transactions()->where('created_at', '<', $dateFrom)->where('type', 'credit')->sum('amount');
            $priorDebit  = (float) $wallet->transactions()->where('created_at', '<', $dateFrom)->where('type', 'debit')->sum('amount');
            $openingBalance = round($priorCredit - $priorDebit, 2);
        }

        $query = $wallet->transactions()->orderBy('created_at', 'asc')->orderBy('id', 'asc');
        if ($dateFrom) {
            $query->where('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->where('created_at', '<=', $dateTo);
        }
        if ($type !== 'all') {
            $query->where('type', $type);
        }

        $transactions = $query->get();
        $totalCredit  = round((float) $transactions->where('type', 'credit')->sum('amount'), 2);
        $totalDebit   = round((float) $transactions->where('type', 'debit')->sum('amount'), 2);

        $closingBalance = $type === 'all'
            ? round($openingBalance + $totalCredit - $totalDebit, 2)
            : (float) $wallet->balance;

        $lang = $request->input('lang');
        if (!in_array($lang, ['ar', 'en'], true)) {
            $lang = app()->getLocale() === 'ar' ? 'ar' : 'en';
        }
        $isAr = $lang === 'ar';

        $periodLabel = match (true) {
            $dateFrom && $dateTo => $dateFrom->format('Y-m-d') . ' → ' . $dateTo->format('Y-m-d'),
            $dateFrom !== null   => ($isAr ? 'من ' : 'From ') . $dateFrom->format('Y-m-d'),
            $dateTo !== null     => ($isAr ? 'حتى ' : 'Until ') . $dateTo->format('Y-m-d'),
            default              => $isAr ? 'جميع الفترات' : 'All Periods',
        };

        $typeLabel = match ($type) {
            'credit' => $isAr ? 'إيداعات فقط' : 'Credits Only',
            'debit'  => $isAr ? 'مسحوبات فقط' : 'Debits Only',
            default  => $isAr ? 'جميع الحركات' : 'All Transactions',
        };

        return [
            'user'           => $user,
            'wallet'         => $wallet,
            'transactions'   => $transactions,
            'openingBalance' => $openingBalance,
            'totalCredit'    => $totalCredit,
            'totalDebit'     => $totalDebit,
            'closingBalance' => $closingBalance,
            'periodLabel'    => $periodLabel,
            'typeLabel'      => $typeLabel,
            'type'           => $type,
            'dateFrom'       => $dateFrom?->format('Y-m-d'),
            'dateTo'         => $dateTo?->format('Y-m-d'),
            'isAr'           => $isAr,
            'lang'           => $lang,
        ];
    }

    /**
     * GET /api/user/wallet/statement
     * Returns JSON wallet statement summary & filtered transactions.
     */
    public function getStatement(Request $request)
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
            'type'      => 'nullable|in:all,credit,debit',
            'lang'      => 'nullable|in:ar,en',
        ]);

        $d = $this->buildStatementData($request);

        return response()->json([
            'error'   => false,
            'message' => __('Wallet statement retrieved successfully.'),
            'data'    => [
                'wallet_id'       => $d['wallet']->id,
                'currency'        => $d['wallet']->currency,
                'period'          => $d['periodLabel'],
                'type'            => $d['type'],
                'opening_balance' => $d['openingBalance'],
                'total_credit'    => $d['totalCredit'],
                'total_debit'     => $d['totalDebit'],
                'closing_balance' => $d['closingBalance'],
                'count'           => $d['transactions']->count(),
                'transactions'    => $d['transactions']->values(),
            ],
        ]);
    }

    /**
     * GET /api/user/wallet/statement/pdf
     * Generates and streams a formal bilingual (AR/EN) PDF wallet statement via mPDF.
     */
    public function downloadStatementPdf(Request $request)
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
            'type'      => 'nullable|in:all,credit,debit',
            'lang'      => 'nullable|in:ar,en',
        ]);

        $d    = $this->buildStatementData($request);
        $isAr = $d['isAr'];
        $user = $d['user'];

        $siteName = trim((string) \App\Models\Setting::get($isAr ? 'site_name_ar' : 'site_name_en', 'FlyVio')) ?: 'FlyVio';
        $statementNo = 'WS-' . $d['wallet']->id . '-' . now()->format('YmdHis');

        $html = view('invoices.wallet_statement', [
            'isAr'           => $isAr,
            'siteName'       => $siteName,
            'companyEmail'   => \App\Models\Setting::get('contact_email', ''),
            'companyPhone'   => \App\Models\Setting::get('contact_phone', ''),
            'companyTaxNo'   => \App\Models\Setting::get('tax_number', ''),
            'statementNo'    => $statementNo,
            'issuedAt'       => now()->format('Y-m-d H:i'),
            'customerName'   => trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? $user->email),
            'customerEmail'  => $user->email,
            'customerPhone'  => $user->phone ?? '',
            'wallet'         => $d['wallet'],
            'periodLabel'    => $d['periodLabel'],
            'typeLabel'      => $d['typeLabel'],
            'openingBalance' => $d['openingBalance'],
            'totalCredit'    => $d['totalCredit'],
            'totalDebit'     => $d['totalDebit'],
            'closingBalance' => $d['closingBalance'],
            'transactions'   => $d['transactions'],
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4',
            'margin_left'   => 12,
            'margin_right'  => 12,
            'margin_top'    => 14,
            'margin_bottom' => 16,
            'default_font'  => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont'   => true,
        ]);

        if ($isAr) {
            $mpdf->SetDirectionality('rtl');
        }

        $mpdf->SetTitle($isAr ? "كشف حساب المحفظة - {$statementNo}" : "Wallet Statement - {$statementNo}");
        $mpdf->SetHTMLFooter(
            '<div style="text-align:center;font-size:7.5pt;color:#94a3b8;font-family:dejavusans;">'
            . ($isAr ? "صفحة {PAGENO} من {nbpg} — {$siteName}" : "Page {PAGENO} of {nbpg} — {$siteName}")
            . '</div>'
        );
        $mpdf->WriteHTML($html);

        $fileName = "flyvio-wallet-statement-{$d['wallet']->id}-" . now()->format('Ymd') . '.pdf';
        return response($mpdf->Output($fileName, \Mpdf\Output\Destination::STRING_RETURN), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * POST /api/user/wallet/topup/initiate
     * Initiates an electronic wallet top-up using any enabled online payment gateway.
     */
    public function initiateTopUp(Request $request)
    {
        $min = max(1, (float) \App\Models\Setting::get('wallet_topup_min', 10));
        $max = max($min, (float) \App\Models\Setting::get('wallet_topup_max', 50000));

        $validated = $request->validate([
            'amount'         => "required|numeric|min:{$min}|max:{$max}",
            'payment_method' => 'required|string|in:mada,visa_master,apple_pay,tap,tabby,tamara',
        ]);

        $method = $validated['payment_method'];
        if (!\App\Helpers\PaymentHelper::isMethodEnabled($method, 'wallet_topup')) {
            return response()->json([
                'error'   => true,
                'message' => __('Selected payment method is currently unavailable.'),
                'data'    => null,
            ], 422);
        }

        $user   = $request->user();
        $wallet = app(\App\Services\WalletService::class)->getOrCreateWallet($user->id);

        if ($wallet->status !== 'active') {
            return response()->json([
                'error'   => true,
                'message' => __('Your wallet is currently inactive.'),
                'data'    => null,
            ], 422);
        }

        $amount    = round((float) $validated['amount'], 2);
        $reference = 'TOP-' . strtoupper(\Illuminate\Support\Str::random(10));

        $topUp = \App\Models\WalletTopUp::create([
            'user_id'         => $user->id,
            'wallet_id'       => $wallet->id,
            'reference'       => $reference,
            'amount'          => $amount,
            'currency'        => $wallet->currency ?: 'SAR',
            'payment_gateway' => in_array($method, ['mada', 'visa_master', 'apple_pay'], true) ? 'hyperpay' : $method,
            'payment_method'  => $method,
            'status'          => 'pending',
        ]);

        $checkoutUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'payments.web.checkout',
            now()->addHours(2),
            [
                'booking_id' => $topUp->id,
                'method'     => $method,
                'type'       => 'wallet_topup',
            ]
        );

        return response()->json([
            'error'   => false,
            'message' => __('Wallet top-up initiated successfully.'),
            'data'    => [
                'topup_id'     => $topUp->id,
                'reference'    => $topUp->reference,
                'amount'       => (float) $topUp->amount,
                'currency'     => $topUp->currency,
                'checkout_url' => $checkoutUrl,
                'status'       => $topUp->status,
            ],
        ]);
    }

    /**
     * POST /api/user/wallet/topup/verify
     * Idempotently confirms a paid WalletTopUp and credits the user's wallet ONCE.
     */
    public function verifyTopUp(Request $request)
    {
        $validated = $request->validate([
            'topup_id' => 'required|integer',
        ]);

        $user  = $request->user();
        $topUp = \App\Models\WalletTopUp::where('id', $validated['topup_id'])
            ->where('user_id', $user->id)
            ->first();

        if (!$topUp) {
            return response()->json([
                'error'   => true,
                'message' => __('Top-up request not found.'),
                'data'    => null,
            ], 404);
        }

        $walletService = app(\App\Services\WalletService::class);
        $wallet        = $walletService->getOrCreateWallet($user->id);

        if ($topUp->status === 'paid' && $topUp->credited_at !== null) {
            return response()->json([
                'error'   => false,
                'message' => __('Wallet top-up already completed.'),
                'data'    => [
                    'topup_id' => $topUp->id,
                    'status'   => 'paid',
                    'balance'  => (float) $wallet->fresh()->balance,
                    'currency' => $wallet->currency,
                ],
            ]);
        }

        // Authoritative server-side verification: requires a confirmed paid Payment record
        $paidPayment = \App\Models\Payment::where('payable_type', \App\Models\WalletTopUp::class)
            ->where('payable_id', $topUp->id)
            ->where('status', 'paid')
            ->latest()
            ->first();

        if (!$paidPayment) {
            return response()->json([
                'error'   => true,
                'message' => __('Top-up payment has not been confirmed yet.'),
                'data'    => [
                    'topup_id' => $topUp->id,
                    'status'   => $topUp->status,
                ],
            ], 422);
        }

        if (abs((float) $paidPayment->amount - (float) $topUp->amount) > 0.01) {
            \Illuminate\Support\Facades\Log::warning('Wallet top-up amount mismatch', [
                'topup_id' => $topUp->id,
                'expected' => $topUp->amount,
                'paid'     => $paidPayment->amount,
            ]);
            return response()->json([
                'error'   => true,
                'message' => __('Payment amount mismatch.'),
                'data'    => null,
            ], 422);
        }

        $isAr = app()->getLocale() === 'ar';
        $tx = $walletService->creditOnce(
            $wallet->id,
            (float) $topUp->amount,
            $isAr
                ? "شحن المحفظة إلكترونياً ({$topUp->reference})"
                : "Electronic wallet top-up ({$topUp->reference})",
            \App\Models\WalletTopUp::class,
            $topUp->id
        );

        $topUp->update([
            'status'      => 'paid',
            'credited_at' => $topUp->credited_at ?? now(),
        ]);

        if ($tx) {
            try {
                app(\App\Services\NotificationService::class)->sendToUser(
                    $user,
                    \App\Models\Notification::TYPE_WALLET_TRANSACTION,
                    $isAr ? 'تم شحن المحفظة بنجاح' : 'Wallet Top-Up Successful',
                    $isAr
                        ? "تم إضافة مبلغ {$topUp->amount} {$topUp->currency} إلى محفظتك. المرجع: {$topUp->reference}"
                        : "Amount {$topUp->amount} {$topUp->currency} has been added to your wallet. Ref: {$topUp->reference}",
                    ['topup_id' => $topUp->id, 'reference' => $topUp->reference, 'amount' => $topUp->amount]
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Wallet top-up notification failed: ' . $e->getMessage());
            }
        }

        return response()->json([
            'error'   => false,
            'message' => __('Wallet topped up successfully.'),
            'data'    => [
                'topup_id' => $topUp->id,
                'status'   => 'paid',
                'balance'  => (float) $wallet->fresh()->balance,
                'currency' => $wallet->currency,
            ],
        ]);
    }
}
