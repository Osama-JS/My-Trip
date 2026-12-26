<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InsurancePolicy;
use App\Models\InsuranceQuote;
use App\Models\InsuranceApiLog;
use App\Models\Setting;
use App\Services\SitataInsuranceService;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class InsurancePolicyController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:insurance.policies.view', only: ['index', 'show']),
            new Middleware('permission:insurance.policies.download_pdf', only: ['downloadPdf']),
            new Middleware('permission:insurance.policies.cancel', only: ['cancel']),
            new Middleware('permission:insurance.profits.view', only: ['profits']),
            new Middleware('permission:settings.insurance.view', only: ['settings']),
            new Middleware('permission:settings.insurance.edit', only: ['updateSettings', 'toggleEnabled']),
            new Middleware('permission:settings.insurance.test', only: ['testConnection']),
        ];
    }
    protected SitataInsuranceService $insuranceService;

    public function __construct(SitataInsuranceService $insuranceService)
    {
        $this->insuranceService = $insuranceService;
    }

    /**
     * Display a listing of insurance policies with key financial metrics
     */
    public function index(Request $request)
    {
        $query = InsurancePolicy::with(['user', 'flightBooking', 'tripBooking', 'hotelBooking'])->latest();

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('booking_type')) {
            $query->where('booking_type', $request->booking_type);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('policy_number', 'like', "%{$s}%")
                  ->orWhere('certificate_number', 'like', "%{$s}%")
                  ->orWhereHas('user', function ($uq) use ($s) {
                      $uq->where('name', 'like', "%{$s}%")
                         ->orWhere('email', 'like', "%{$s}%")
                         ->orWhere('phone', 'like', "%{$s}%");
                  });
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $policies = $query->paginate(in_array((int) request('per_page'), [10, 15, 25, 50, 100]) ? (int) request('per_page') : 15)->withQueryString();

        // Financial & Operational Metrics
        $totalPolicies = InsurancePolicy::count();
        $activePolicies = InsurancePolicy::where('status', 'active')->count();
        $totalRevenue = InsurancePolicy::where('status', '!=', 'cancelled')->sum('selling_price');
        $totalCost = InsurancePolicy::where('status', '!=', 'cancelled')->sum('net_cost');
        $totalProfit = InsurancePolicy::where('status', '!=', 'cancelled')->sum('platform_profit');

        $stats = [
            'total_policies'  => $totalPolicies,
            'active_policies' => $activePolicies,
            'total_revenue'   => $totalRevenue,
            'total_cost'      => $totalCost,
            'total_profit'    => $totalProfit,
        ];

        return view('admin.insurance.index', compact('policies', 'stats'));
    }

    /**
     * Display the specified insurance policy details
     */
    public function show($id)
    {
        $policy = InsurancePolicy::with(['user', 'quote', 'logs', 'flightBooking', 'tripBooking', 'hotelBooking'])->findOrFail($id);
        return view('admin.insurance.show', compact('policy'));
    }

    /**
     * Profit Margins & Financial Analytics Dashboard
     */
    public function profits(Request $request)
    {
        $startDate = $request->get('start_date', now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        $query = InsurancePolicy::where('status', '!=', 'cancelled')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        $totalRevenue = (clone $query)->sum('selling_price');
        $totalCost = (clone $query)->sum('net_cost');
        $totalProfit = (clone $query)->sum('platform_profit');
        $totalCount = (clone $query)->count();

        $avgProfitMargin = $totalRevenue > 0 ? (($totalProfit / $totalRevenue) * 100) : 0;

        // Breakdown by Booking Type
        $byType = (clone $query)
            ->select('booking_type', 
                DB::raw('count(*) as count'), 
                DB::raw('sum(selling_price) as revenue'), 
                DB::raw('sum(net_cost) as cost'), 
                DB::raw('sum(platform_profit) as profit')
            )
            ->groupBy('booking_type')
            ->get();

        // Recent Profit Transactions
        $recentPolicies = (clone $query)->latest()->take(20)->get();

        return view('admin.insurance.profits', compact(
            'totalRevenue', 'totalCost', 'totalProfit', 'totalCount', 'avgProfitMargin', 'byType', 'recentPolicies', 'startDate', 'endDate'
        ));
    }

    /**
     * Insurance Settings Management View (Encrypted Staging & Production split)
     */
    public function settings()
    {
        $staging = \App\Services\SitataConfig::forMode(\App\Services\SitataConfig::MODE_STAGING);
        $live = \App\Services\SitataConfig::forMode(\App\Services\SitataConfig::MODE_LIVE);

        $settings = [
            'insurance_enabled'              => \App\Services\SitataConfig::isEnabled() ? '1' : '0',
            'sitata_active_mode'             => \App\Services\SitataConfig::activeMode(),
            'sitata_staging_organization_id' => $staging['organization_id'],
            'sitata_staging_has_key'         => \App\Services\SitataConfig::hasStoredApiKey(\App\Services\SitataConfig::MODE_STAGING),
            'sitata_staging_public_token'    => $staging['public_token'],
            'sitata_staging_api_url'         => $staging['api_url'],
            'sitata_live_organization_id'    => $live['organization_id'],
            'sitata_live_has_key'            => \App\Services\SitataConfig::hasStoredApiKey(\App\Services\SitataConfig::MODE_LIVE),
            'sitata_live_public_token'       => $live['public_token'],
            'sitata_live_api_url'            => $live['api_url'],
            'insurance_currency'             => $staging['currency'] ?: 'SAR',
            'insurance_emergency_phone'      => Setting::get('insurance_emergency_phone', config('insurance.emergency_phone', '+1-800-456-7890')),
            'insurance_emergency_email'      => Setting::get('insurance_emergency_email', config('insurance.emergency_email', 'assistance@sitata.com')),
        ];

        return view('admin_v2.insurance.settings', compact('settings'));
    }

    /**
     * Update Insurance Settings (Requires Admin Password Confirmation + Encrypts Private Keys)
     */
    public function updateSettings(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'admin_password'                 => 'required|string',
            'sitata_active_mode'             => 'required|in:staging,live',
            'sitata_staging_organization_id' => 'nullable|string|max:120',
            'sitata_staging_api_key'         => 'nullable|string|max:255',
            'sitata_staging_public_token'    => 'nullable|string|max:255',
            'sitata_staging_api_url'         => 'nullable|string|max:255',
            'sitata_live_organization_id'    => 'nullable|string|max:120',
            'sitata_live_api_key'            => 'nullable|string|max:255',
            'sitata_live_public_token'       => 'nullable|string|max:255',
            'sitata_live_api_url'            => 'nullable|string|max:255',
            'insurance_currency'             => 'nullable|string|in:SAR,USD,EUR,GBP,AED',
            'insurance_emergency_phone'      => 'nullable|string|max:50',
            'insurance_emergency_email'      => 'nullable|email|max:120',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('admin.insurance.settings')
                ->withErrors($validator)
                ->withInput($request->except(['admin_password', 'sitata_staging_api_key', 'sitata_live_api_key']));
        }

        $validated = $validator->validated();

        // Mandatory Admin Password Confirmation for security/financial provider changes
        if (!\Illuminate\Support\Facades\Hash::check($validated['admin_password'], auth()->user()->password)) {
            try {
                \App\Services\AuditService::log('settings.sitata_password_confirmation_failed', null, null, [
                    'admin_id' => auth()->id(),
                ]);
            } catch (\Throwable $e) {
            }

            $msg = app()->getLocale() === 'ar'
                ? 'كلمة مرور المدير غير صحيحة. لم يتم حفظ التعديلات.'
                : __('Incorrect admin password. Changes were not saved.');

            return redirect()
                ->route('admin.insurance.settings')
                ->with('error', $msg)
                ->withErrors(['admin_password' => $msg])
                ->withInput($request->except(['admin_password', 'sitata_staging_api_key', 'sitata_live_api_key']));
        }

        $stagingUrl = \App\Services\SitataConfig::normalizeApiUrl(
            (string) ($validated['sitata_staging_api_url'] ?? ''),
            \App\Services\SitataConfig::DEFAULT_STAGING_URL
        );
        $liveUrl = \App\Services\SitataConfig::normalizeApiUrl(
            (string) ($validated['sitata_live_api_url'] ?? ''),
            \App\Services\SitataConfig::DEFAULT_LIVE_URL
        );

        if (!filter_var($stagingUrl, FILTER_VALIDATE_URL) || !filter_var($liveUrl, FILTER_VALIDATE_URL)) {
            return redirect()
                ->route('admin.insurance.settings')
                ->withErrors(['sitata_staging_api_url' => __('Please enter valid Sitata API URLs.')])
                ->withInput($request->except(['admin_password', 'sitata_staging_api_key', 'sitata_live_api_key']));
        }

        $prevMode = \App\Services\SitataConfig::activeMode();
        $prevEnabled = \App\Services\SitataConfig::isEnabled() ? '1' : '0';

        $newEnabled = $request->boolean('insurance_enabled') ? '1' : '0';
        $newMode = $validated['sitata_active_mode'];

        // Disable legacy mock mode permanently — all insurance must come directly from Sitata API
        Setting::set('insurance_mock_mode', '0');
        Setting::set('insurance_enabled', $newEnabled);
        Setting::set('sitata_active_mode', $newMode);

        // Staging environment
        Setting::set('sitata_staging_organization_id', trim((string) ($validated['sitata_staging_organization_id'] ?? '')));
        Setting::set('sitata_staging_public_token', trim((string) ($validated['sitata_staging_public_token'] ?? '')));
        Setting::set('sitata_staging_api_url', $stagingUrl);

        $keysRotated = [];
        if (!empty($validated['sitata_staging_api_key'])) {
            \App\Services\SitataConfig::storeEncryptedApiKey(\App\Services\SitataConfig::MODE_STAGING, $validated['sitata_staging_api_key']);
            $keysRotated[] = 'staging';
        }

        // Production (Live) environment
        Setting::set('sitata_live_organization_id', trim((string) ($validated['sitata_live_organization_id'] ?? '')));
        Setting::set('sitata_live_public_token', trim((string) ($validated['sitata_live_public_token'] ?? '')));
        Setting::set('sitata_live_api_url', $liveUrl);

        if (!empty($validated['sitata_live_api_key'])) {
            \App\Services\SitataConfig::storeEncryptedApiKey(\App\Services\SitataConfig::MODE_LIVE, $validated['sitata_live_api_key']);
            $keysRotated[] = 'live';
        }

        Setting::set('insurance_currency', $validated['insurance_currency'] ?? 'SAR');
        Setting::set('insurance_emergency_phone', trim((string) ($validated['insurance_emergency_phone'] ?? '+1-800-456-7890')));
        Setting::set('insurance_emergency_email', trim((string) ($validated['insurance_emergency_email'] ?? 'assistance@sitata.com')));

        try {
            \App\Services\AuditService::log('settings.sitata_updated', null, [
                'mode' => $prevMode,
                'enabled' => $prevEnabled,
            ], [
                'mode' => $newMode,
                'enabled' => $newEnabled,
                'keys_rotated' => $keysRotated,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Sitata settings audit log warning: ' . $e->getMessage());
        }

        return redirect()
            ->route('admin.insurance.settings')
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم حفظ وتشفير إعدادات التأمين (Sitata) بنجاح.'
                : __('Sitata insurance settings updated and encrypted successfully.'));
    }

    /**
     * Instant AJAX toggle for enabling/disabling Travel Insurance across the platform.
     */
    public function toggleEnabled(Request $request)
    {
        $prevEnabled = \App\Services\SitataConfig::isEnabled() ? '1' : '0';
        $newEnabled = $request->boolean('enabled') ? '1' : '0';

        Setting::set('insurance_enabled', $newEnabled);

        try {
            \App\Services\AuditService::log('settings.insurance_enabled_toggled', null, [
                'insurance_enabled' => $prevEnabled,
            ], [
                'insurance_enabled' => $newEnabled,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Insurance toggle audit warning: ' . $e->getMessage());
        }

        $isAr = app()->getLocale() === 'ar';
        $msg = $newEnabled === '1'
            ? ($isAr ? 'تم تفعيل عرض وبيع التأمين في المنصة بنجاح.' : 'Travel insurance enabled across the platform.')
            : ($isAr ? 'تم إيقاف عرض وبيع التأمين في المنصة بنجاح.' : 'Travel insurance disabled across the platform.');

        return response()->json([
            'success' => true,
            'enabled' => $newEnabled === '1',
            'message' => $msg,
        ]);
    }

    /**
     * Test live connection to Sitata API (Staging or Production)
     */
    public function testConnection(Request $request)
    {
        $mode = $request->input('mode') === 'live'
            ? \App\Services\SitataConfig::MODE_LIVE
            : \App\Services\SitataConfig::MODE_STAGING;

        $stored = \App\Services\SitataConfig::forMode($mode);
        $apiKey = trim((string) $request->input('api_key', '')) ?: $stored['api_key'];
        $orgId = trim((string) $request->input('organization_id', '')) ?: $stored['organization_id'];
        $apiUrl = trim((string) $request->input('api_url', '')) ?: $stored['api_url'];

        $result = $this->insuranceService->testConnection([
            'api_key'         => $apiKey,
            'organization_id' => $orgId,
            'api_url'         => $apiUrl,
        ]);

        return response()->json($result, !empty($result['success']) ? 200 : 400);
    }

    /**
     * Cancel policy from admin (real Sitata POST /subscriptions/{id}/close)
     */
    public function cancel(Request $request, $id)
    {
        $policy = InsurancePolicy::findOrFail($id);
        $reason = trim((string) ($request->input('reason') ?: $request->input('cancel_reason') ?: 'Cancelled by Admin'));

        $result = $this->insuranceService->cancelPolicy($policy, $reason);

        if (empty($result['success'])) {
            return redirect()->back()->with('error', $result['message'] ?? __('Could not cancel insurance policy with Sitata.'));
        }

        \App\Services\AuditService::log('insurance.policy_cancelled', $policy, ['status' => 'active'], [
            'status' => 'cancelled',
            'reason' => $reason,
            'external_policy_id' => $policy->external_policy_id,
        ]);

        return redirect()->back()->with('success', $result['message'] ?? __('Policy cancelled successfully with Sitata.'));
    }

    /**
     * Download or stream the official insurance PDF
     */
    public function downloadPdf($id)
    {
        $policy = InsurancePolicy::findOrFail($id);
        $invoiceService = app(InvoiceService::class);

        $pdfPath = $policy->pdf_path;
        if (!$pdfPath || !InvoiceService::resolveAbsolutePath($pdfPath)) {
            $pdfPath = $invoiceService->generateInsurancePolicyPdf($policy);
            if ($pdfPath) {
                $policy->update(['pdf_path' => $pdfPath]);
            }
        }

        $absPath = InvoiceService::resolveAbsolutePath($pdfPath);
        if ($absPath) {
            return response()->download($absPath, 'Insurance_Policy_' . $policy->policy_number . '.pdf');
        }

        return redirect()->back()->with('error', __('Could not generate PDF file.'));
    }
}
