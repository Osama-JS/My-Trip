<?php

namespace App\Http\Controllers;

use App\Models\InsurancePolicy;
use App\Models\InsuranceQuote;
use App\Models\Setting;
use App\Services\SitataInsuranceService;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InsuranceController extends Controller
{
    protected SitataInsuranceService $insuranceService;

    public function __construct(SitataInsuranceService $insuranceService)
    {
        $this->insuranceService = $insuranceService;
    }

    /**
     * AJAX Endpoint to calculate real-time quote for Flight, Hotel, or Trip booking
     */
    public function getQuote(Request $request)
    {
        if (!\App\Services\SitataConfig::isEnabled()) {
            return response()->json([
                'success' => false,
                'message' => __('Insurance service is currently unavailable.'),
            ], 403);
        }

        $validated = $request->validate([
            'origin_country'      => 'nullable|string|max:100',
            'destination_country' => 'nullable|string|max:100',
            'region_code'         => 'nullable|string|max:20',
            'departure_date'      => 'nullable|date',
            'return_date'         => 'nullable|date',
            'trip_cost'           => 'nullable|numeric|min:0',
            'passengers_count'    => 'nullable|integer|min:1|max:20',
            'passengers_ages'     => 'nullable|array|max:20',
            'passengers_ages.*'   => 'nullable|integer|min:0|max:100',
            'passengers_dobs'     => 'nullable|array|max:20',
            'passengers_dobs.*'   => 'nullable|date',
            'product_identifier'  => 'nullable|string|max:120',
            'booking_type'        => 'nullable|string|in:flight,trip,hotel,standalone',
            'currency'            => 'nullable|string|max:10',
        ]);

        try {
            $quote = $this->insuranceService->getQuote($validated);
            return response()->json($quote, !empty($quote['success']) ? 200 : 422);
        } catch (\Throwable $e) {
            Log::error('Insurance Quote Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => config('app.debug')
                    ? $e->getMessage()
                    : __('Could not calculate travel insurance quote at this time.'),
            ], 500);
        }
    }

    /**
     * Customer Dashboard: List user's insurance policies
     */
    public function customerPolicies(Request $request)
    {
        $user = auth()->user();
        $query = InsurancePolicy::where('user_id', $user->id)
            ->with(['flightBooking', 'tripBooking', 'hotelBooking']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('policy_number', 'like', "%{$search}%")
                  ->orWhere('certificate_number', 'like', "%{$search}%")
                  ->orWhere('destination_country', 'like', "%{$search}%");
            });
        }

        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;
        $today = now()->toDateString();

        if ($dateFrom && $dateFrom > $today) {
            $dateFrom = $today;
        }
        if ($dateTo && $dateTo > $today) {
            $dateTo = $today;
        }
        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $policies = $query->latest()->paginate(10)->withQueryString();

        return view('frontend.customer.insurances.index', compact('policies'));
    }

    /**
     * Customer direct download of official insurance certificate PDF
     */
    public function downloadPdf($id)
    {
        $user = auth()->user();
        $policy = InsurancePolicy::where('id', $id)
            ->where('user_id', $user->id)
            ->firstOrFail();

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
            return response()->download($absPath, 'Travel_Insurance_' . $policy->policy_number . '.pdf');
        }

        return redirect()->back()->with('error', __('Could not generate insurance document.'));
    }
}
