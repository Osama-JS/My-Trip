<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\Country;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CompanyController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:companies.view', only: ['index', 'getData', 'show', 'getActivecompanies']),
            new Middleware('permission:companies.create', only: ['create', 'store']),
            new Middleware('permission:companies.edit', only: ['edit', 'update']),
            new Middleware('permission:companies.toggle_status', only: ['toggleStatus']),
            new Middleware('permission:companies.delete', only: ['destroy']),
        ];
    }
     /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $locale = app()->getLocale();
        $column = $locale === 'ar' ? 'name_ar' : 'name_en';
        $countries = Country::whereNotNull('phonecode')->where('phonecode', '!=', '')->orderBy($column)->get();

        $stats = [
            'total' => Company::count(),
            'active' => Company::where('active', true)->count(),
            'inactive' => Company::where('active', false)->count(),
        ];
        return view('admin.companies.index', compact('stats', 'countries'));
    }


    public function getData(Request $request)
    {
        $query = Company::query();

        if ($request->filled('status')) {
            if (in_array($request->status, ['active', '1', 1, true], true)) {
                $query->where('active', true);
            } elseif (in_array($request->status, ['inactive', '0', 0, false], true)) {
                $query->where('active', false);
            }
        }

        $companies = $query->latest()->get();
        $user = auth()->user();
        $canManage = $user && $user->can('manage companies');

        return response()->json([
            'data' => $companies->map(function ($company) use ($canManage) {
                $statusBadge = '
                <div class="form-check form-switch d-inline-flex align-items-center p-0 m-0">
                    <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="status_switch_' . $company->id . '" ' . ($company->active ? 'checked' : '') . ($canManage ? ' onclick="togglecompanytatus(' . $company->id . ')"' : ' disabled') . ' style="width: 36px; height: 18px; cursor: pointer;">
                    <label class="form-check-label fw-medium text-dark small cursor-pointer" for="status_switch_' . $company->id . '">' . ($company->active ? __('Active') : __('Inactive')) . '</label>
                </div>';

                $actionsHtml = '<div class="dropdown">
                    <button type="button" class="btn btn-white btn-sm rounded-circle border shadow-sm" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" style="width:32px; height:32px; padding:0; display:inline-flex; align-items:center; justify-content:center; background-color:#ffffff !important; border-color:#e2e8f0 !important;">
                        <i class="fas fa-ellipsis-v text-muted"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-3 py-2" style="z-index: 1060;">
                        <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="javascript:void(0);" onclick="viewCompany(' . $company->id . ')"><i class="fa fa-eye text-info me-3 w-15px"></i> '.__('View').'</a>';

                if ($canManage) {
                    $actionsHtml .= '
                        <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="' . route('admin.companies.agents', $company->id) . '"><i class="fas fa-users text-secondary me-3 w-15px"></i> '.__('Manage Agents').'</a>
                        <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="javascript:void(0);" onclick="editCompany('.$company->id.')"><i class="fas fa-pencil-alt text-primary me-3 w-15px"></i> '.__('Edit').'</a>
                        <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="javascript:void(0);" onclick="togglecompanytatus('.$company->id.')"><i class="fas fa-ban text-warning me-3 w-15px"></i> '.__('Toggle Status').'</a>
                        <div class="dropdown-divider my-1"></div>
                        <a class="dropdown-item text-danger py-2 px-3 d-flex align-items-center" href="javascript:void(0);" onclick="deletecompanie('.$company->id.')"><i class="fa fa-trash text-danger me-3 w-15px"></i> '.__('Delete').'</a>';
                }

                $actionsHtml .= '
                    </div>
                </div>';

                return [
                    'id'    => $company->id,
                    'logo'  => '<img src="' . $company->logo_url . '" class="rounded-circle shadow-sm border border-2 border-white" style="width: 40px; height: 40px; object-fit: cover;" alt="">',
                    'info'  => '<div>
                                <strong class="text-dark">' . $company->name . '</strong><br>
                                <span class="text-muted small">' . $company->en_name . '</span>
                               </div>',
                    'contact' => '<div>
                                    <span class="text-dark fw-medium">' . $company->email . '</span><br>
                                    <small class="text-muted">' . ($company->phone_code ? '+'.$company->phone_code.' ' : '') . ($company->phone ?? '---') . '</small>
                                  </div>',
                    'notes' => $company->notes ? '<span class="text-muted small">' . \Illuminate\Support\Str::limit($company->notes, 60) . '</span>' : '<span class="text-muted">---</span>',
                    'status' => $statusBadge,
                    'actions' => $actionsHtml
                ];
            })
        ]);
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $request->merge([
            'active' => $request->boolean('active'), 
        ]); 
        $validated = $request->validate([
            'name'   => 'required|string|max:100',
            'en_name' => 'nullable|string|max:100',
            'logo'   => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'email'  => 'required|email',
            'phone'  => 'nullable|string|max:100',
            'phone_code' => 'nullable|string|max:10',
            'notes'  => 'nullable|string',
            'active' => 'sometimes|boolean',
            'bank_name' => 'nullable|string|max:255',
            'beneficiary_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:255',
            'iban_number' => 'nullable|string|max:255',
            'commission_type' => 'nullable|in:percentage,fixed',
            'commission_value' => 'nullable|numeric|min:0',
        ]);

        if ($request->hasFile('logo')) {
            $validated['logo'] = app(\App\Services\ImageUploadService::class)->storeAsWebp($request->file('logo'), 'companies/logos', 'public', 600, 85);
        }

        $validated['commission_type'] = $request->input('commission_type', 'percentage');
        $validated['commission_value'] = $request->input('commission_value', 0.00);
        $validated['commission_rate'] = $validated['commission_type'] === 'percentage' ? $validated['commission_value'] : 0.00;

        Company::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Company created successfully'
        ]);

    }

    /**
     * Display the specified resource.
     */
    public function show(Company $company)
    {
         return response()->json([
            'success' => true,
            'Company' => $company,
            'logo_url' => $company->logo_url
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Company $company)
    {
         $request->merge([
             'active' => $request->boolean('active'),
         ]);
       $validated = $request->validate([
            'name' => 'required|string|max:100',
            'en_name' => 'nullable|string|max:100',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'email' => 'nullable|email',
            'phone' => 'nullable',
            'phone_code' => 'nullable|string|max:10',
            'notes' => 'nullable',
            'active' => 'sometimes|boolean',
            'bank_name' => 'nullable|string|max:255',
            'beneficiary_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:255',
            'iban_number' => 'nullable|string|max:255',
            'commission_type' => 'nullable|in:percentage,fixed',
            'commission_value' => 'nullable|numeric|min:0',
        ]);

        if ($request->hasFile('logo')) {
            if ($company->logo) {
                \Storage::disk('public')->delete($company->logo);
            }
            $validated['logo'] = app(\App\Services\ImageUploadService::class)->storeAsWebp($request->file('logo'), 'companies/logos', 'public', 600, 85);
        }

        $data = $request->only([
            'name', 'en_name', 'email', 'phone', 'phone_code', 'notes',
            'bank_name', 'beneficiary_name', 'account_number', 'iban_number',
            'commission_type', 'commission_value'
        ]);
        $data['commission_type'] = $request->input('commission_type', 'percentage');
        $data['commission_value'] = $request->input('commission_value', 0.00);
        $data['commission_rate'] = $data['commission_type'] === 'percentage' ? $data['commission_value'] : 0.00;
        $data['active'] = $request->boolean('active');
        if (isset($validated['logo'])) {
            $data['logo'] = $validated['logo'];
        }
        $company->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Company updated successfully'
        ]);
    }

     /**
     * Toggle user status.
     */
    public function toggleStatus(Company $company)
    {
        $company->update(['active' => !$company->active]);

        return response()->json([
            'success' => true,
            'message' => $company->active ? __('company activated') : __('company deactivated'),
        ]);
        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Company $company)
    {
       try {

            $company->delete();
            return response()->json([
                'success' => true,
                'message' => 'Company deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete Company'
            ], 500);
        }
    }




}
