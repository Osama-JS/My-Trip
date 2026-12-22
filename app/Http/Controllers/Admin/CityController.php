<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CityController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:cities.view', only: ['index', 'getData', 'show']),
            new Middleware('permission:cities.create', only: ['create', 'store']),
            new Middleware('permission:cities.edit', only: ['edit', 'update']),
            new Middleware('permission:cities.toggle_status', only: ['toggleStatus']),
            new Middleware('permission:cities.delete', only: ['destroy']),
            new Middleware('permission:cities.view|trips.view|trips.create|trips.edit', only: ['byCountry']),
        ];
    }
     /**
     * Display the cities management page.
     */
    public function index()
    {
        $locale = app()->getLocale();
        $column = $locale === 'ar' ? 'name_ar' : 'name_en';
        $countries = Country::active()->orderBy($column)->get();

        $stats = [
            'total' => City::count(),
            'active' => City::where('active', true)->count(),
            'inactive' => City::where('active', false)->count(),
            'disabled' => City::where('active', false)->count(),
            'countries_count' => Country::has('cities')->count(),
        ];

        return view('admin.cities.index', compact('countries', 'stats'));
    }


    /**
     * Get cities data for DataTable.
     */
    public function getData(Request $request)
    {
        $query = City::with('country');

        // Filter by country if specified
        if ($request->has('country_id') && $request->country_id) {
            $query->where('country_id', $request->country_id);
        }

        $cities = $query->get();

        $data = $cities->map(function ($city) {
            return [
                'id' => $city->id,
                'title_ar' => $city->title_ar,
                'title_en' => $city->title_en,
                'country' => $city->country ?
                    '<span class="d-flex align-items-center"><img src="' . $city->country->flag_url . '" width="20" height="20" class="rounded-circle me-2">' . $city->country->name . '</span>'
                    : '---',
                'status' => $city->active
                    ? '<span class="badge badge-success">' . __('Active') . '</span>'
                    : '<span class="badge badge-danger">' . __('Inactive') . '</span>',
                'actions' => $this->getActionButtons($city),
            ];
        });

        return response()->json(['data' => $data]);

    }

     /**
     * Generate action buttons HTML.
     */
    private function getActionButtons($city): string
    {
        $user = auth()->user();
        $canManage = $user && ($user->can('manage locations') || $user->can('manage cities'));

        $editBtn = $canManage ? '<button class="btn btn-primary btn-sm me-1" onclick="editCity(' . $city->id . ')" title="' . __('Edit') . '"><i class="fas fa-edit"></i></button>' : '';
        $toggleBtn = $canManage ? '<button class="btn btn-' . ($city->active ? 'warning' : 'success') . ' btn-sm me-1" onclick="toggleCityStatus(' . $city->id . ')" title="' . __('Toggle Status') . '"><i class="fas fa-' . ($city->active ? 'ban' : 'check') . '"></i></button>' : '';
        $deleteBtn = $canManage ? '<button class="btn btn-danger btn-sm" onclick="deleteCity(' . $city->id . ')" title="' . __('Delete') . '"><i class="fas fa-trash"></i></button>' : '';

        return '<div class="d-flex">' . $editBtn . $toggleBtn . $deleteBtn . '</div>';
    }


    /**
     * Store a newly created city.
     */
    public function store(Request $request)
    {
        $request->merge([
            'active' => $request->boolean('active'), 
        ]); 

        $validator = Validator::make($request->all(), [
            'country_id' => 'required|exists:countries,id',
            'title_ar' => 'required|string|max:255',
            'title_en' => 'required|string|max:255',
            'active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $data = $request->only(['country_id', 'title_ar','title_en']);
        
        $data['active'] = $request->boolean('active', true);
       
       City::create($data);
        
        
        return response()->json([
            'success' => true,
            'message' => __('City added successfully'),
        ]);
    }

    /**
     * Display the specified city.
     */
    public function show(City $city)
    {
        $city->load('country');

        return response()->json([
            'success' => true,
            'city' => $city,
            'country_name' => $city->country ? $city->country->name : null,
        ]);
    }

    /**
     * Update the specified city.
     */
    public function update(Request $request, City $city)
    {
         $request->merge([
             'active' => $request->boolean('active'),
         ]);
        $validator = Validator::make($request->all(), [
            'country_id' => 'required|exists:countries,id',
            'title_ar' => 'required|string|max:255',
            'title_en' => 'required|string|max:255',
            'active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $data = $request->only(['country_id', 'title_ar','title_en']);
        $data['active'] = $request->boolean('active');

        $city->update($data);

        return response()->json([
            'success' => true,
            'message' => __('City updated successfully'),
        ]);
    }

    /**
     * Toggle city status.
     */
    public function toggleStatus(City $city)
    {
        $city->update(['active' => !$city->active]);

        return response()->json([
            'success' => true,
            'message' => $city->active ? __('City activated') : __('City deactivated'),
        ]);
    }

    /**
     * Remove the specified city.
     */
    public function destroy(City $city)
    {
        $city->delete();

        return response()->json([
            'success' => true,
            'message' => __('City deleted successfully'),
        ]);
    }


     /**
     * Get cities by country for dropdown.
     */
    public function byCountry(Country $country)
    {
        $locale = app()->getLocale();
        $orderBy = $locale === 'ar' ? 'title_ar' : 'title_en';

        $cities = $country->cities()->active()->orderBy($orderBy)->get(['id', 'title_ar', 'title_en']);

        return response()->json($cities);
    }

}
