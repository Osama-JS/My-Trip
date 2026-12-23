@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'إضافة برنامج سياحي جديد' : 'Add New Tour Package')

@section('content')
@php $isAr = app()->getLocale() == 'ar'; @endphp
<div class="container-fluid p-0">

    <!-- Top Action & Navigation Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <a href="{{ route('admin.trips.index') }}" class="btn-icon" title="{{ $isAr ? 'رجوع للرحلات' : 'Back to Trips' }}">
                <i class="fa-solid fa-arrow-right rtl:rotate-0"></i>
            </a>
            <div>
                <h1 style="font-size: 1.4rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.15rem;">
                    {{ $isAr ? 'إنشاء برنامج سياحي جديد' : 'Create New Tour Package' }}
                </h1>
                <span style="color: var(--text-muted); font-size: 0.8rem;">
                    {{ $isAr ? 'أدخل تفاصيل البرنامج، المدن، الأسعار، ومواعيد السفر.' : 'Enter package itineraries, destination logistics, and pricing.' }}
                </span>
            </div>
        </div>

        <div style="display: flex; gap: 0.6rem;">
            <a href="{{ route('admin.trips.index') }}" class="btn btn-secondary" style="border-radius: var(--radius-md); font-weight: 700;">
                {{ $isAr ? 'إلغاء' : 'Cancel' }}
            </a>
            <button type="submit" form="addTripsForm" class="btn btn-primary" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-save me-1"></i> {{ $isAr ? 'حفظ البرنامج السياحي' : 'Save Package' }}
            </button>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: var(--radius-md);">
            <div class="d-flex align-items-center gap-2 mb-2 fw-bold">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>{{ $isAr ? 'يرجى مراجعة الأخطاء التالية قبل الحفظ:' : 'Please fix the following errors before saving:' }}</span>
            </div>
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.trips.store') }}" method="POST" id="addTripsForm" novalidate>
        @csrf

        <div class="admin-card p-0 mb-4" style="overflow: hidden;">
            <!-- Tabs Navigation -->
            <div class="border-bottom p-2" style="background: var(--bg-card); border-color: var(--border-light) !important;">
                <ul class="nav nav-pills gap-2 flex-wrap" id="tripTabs" role="tablist">
                    <li class="nav-item">
                        <button class="btn btn-sm btn-primary active" id="general-tab" data-bs-toggle="pill" data-bs-target="#general" type="button" role="tab" style="font-weight: 700; border-radius: var(--radius-md);">
                            <i class="fa-solid fa-circle-info me-1"></i> {{ $isAr ? 'المعلومات العامة' : 'General Information' }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="btn btn-sm btn-outline-secondary" id="program-tab" data-bs-toggle="pill" data-bs-target="#program" type="button" role="tab" style="font-weight: 700; border-radius: var(--radius-md);">
                            <i class="fa-solid fa-list-check me-1"></i> {{ $isAr ? 'تفاصيل العرض والسياسات' : 'Program & Policies' }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="btn btn-sm btn-outline-secondary" id="logistics-tab" data-bs-toggle="pill" data-bs-target="#logistics" type="button" role="tab" style="font-weight: 700; border-radius: var(--radius-md);">
                            <i class="fa-solid fa-map-location-dot me-1"></i> {{ $isAr ? 'الوجهات واللوجستيات' : 'Logistics & Destinations' }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="btn btn-sm btn-outline-secondary" id="pricing-tab" data-bs-toggle="pill" data-bs-target="#pricing" type="button" role="tab" style="font-weight: 700; border-radius: var(--radius-md);">
                            <i class="fa-solid fa-money-bill-wave me-1"></i> {{ $isAr ? 'التسعير والسعة' : 'Pricing & Capacity' }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="btn btn-sm btn-outline-secondary" id="visibility-tab" data-bs-toggle="pill" data-bs-target="#visibility" type="button" role="tab" style="font-weight: 700; border-radius: var(--radius-md);">
                            <i class="fa-solid fa-sliders me-1"></i> {{ $isAr ? 'الحالة والظهور' : 'Visibility & Status' }}
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Tabs Content -->
            <div class="p-4">
                <div class="tab-content" id="tripTabsContent">
                    <!-- Tab 1: General Info -->
                    <div class="tab-pane fade show active" id="general" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label font-bold text-sm mb-0">{{ $isAr ? 'عنوان الرحلة (بالعربية)' : 'Title (Arabic)' }} <span class="text-danger">*</span></label>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill translate-field-btn" data-source="title_ar" data-target="title_en" data-lang="en" style="font-size: 0.72rem; font-weight: 700;">
                                        <i class="fa-solid fa-language me-1"></i> {{ $isAr ? 'ترجمة إلى الإنجليزية' : 'To EN' }}
                                    </button>
                                </div>
                                <input type="text" name="title_ar" class="form-control @error('title_ar') is-invalid @enderror" required placeholder="مثال: جولة استكشافية في إسطنبول وطرابزون 8 أيام" value="{{ old('title_ar') }}">
                                @error('title_ar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label font-bold text-sm mb-0">{{ $isAr ? 'عنوان الرحلة (بالإنجليزية)' : 'Title (English)' }} <span class="text-danger">*</span></label>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill translate-field-btn" data-source="title_en" data-target="title_ar" data-lang="ar" style="font-size: 0.72rem; font-weight: 700;">
                                        <i class="fa-solid fa-language me-1"></i> {{ $isAr ? 'ترجمة إلى العربية' : 'To AR' }}
                                    </button>
                                </div>
                                <input type="text" name="title_en" class="form-control @error('title_en') is-invalid @enderror" required placeholder="e.g. 8 Days Istanbul & Trabzon Discovery" value="{{ old('title_en') }}">
                                @error('title_en') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label font-bold text-sm mb-0">{{ $isAr ? 'وصف الرحلة (بالعربية)' : 'Description (Arabic)' }} <span class="text-danger">*</span></label>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill translate-field-btn" data-source="description_ar" data-target="description_en" data-lang="en" style="font-size: 0.72rem; font-weight: 700;">
                                        <i class="fa-solid fa-language me-1"></i> {{ $isAr ? 'ترجمة إلى الإنجليزية' : 'To EN' }}
                                    </button>
                                </div>
                                <textarea name="description_ar" class="form-control @error('description_ar') is-invalid @enderror" rows="5" required placeholder="اكتب نبذة شاملة عن البرنامج السياحي...">{{ old('description_ar') }}</textarea>
                                @error('description_ar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label font-bold text-sm mb-0">{{ $isAr ? 'وصف الرحلة (بالإنجليزية)' : 'Description (English)' }} <span class="text-danger">*</span></label>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill translate-field-btn" data-source="description_en" data-target="description_ar" data-lang="ar" style="font-size: 0.72rem; font-weight: 700;">
                                        <i class="fa-solid fa-language me-1"></i> {{ $isAr ? 'ترجمة إلى العربية' : 'To AR' }}
                                    </button>
                                </div>
                                <textarea name="description_en" class="form-control @error('description_en') is-invalid @enderror" rows="5" required placeholder="Enter comprehensive package overview...">{{ old('description_en') }}</textarea>
                                @error('description_en') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Program Details & Policies -->
                    <div class="tab-pane fade" id="program" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label font-bold text-sm mb-0">{{ $isAr ? 'ما يشمله العرض (بالعربية)' : 'Includes (Arabic)' }}</label>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill translate-field-btn" data-source="includes_ar" data-target="includes_en" data-lang="en" style="font-size: 0.72rem; font-weight: 700;">
                                        <i class="fa-solid fa-language me-1"></i> {{ $isAr ? 'ترجمة إلى الإنجليزية' : 'To EN' }}
                                    </button>
                                </div>
                                <textarea name="includes_ar" class="form-control @error('includes_ar') is-invalid @enderror" rows="3" placeholder="تذاكر الطيران، الإقامة، وجبة الإفطار...">{{ old('includes_ar') }}</textarea>
                                @error('includes_ar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label font-bold text-sm mb-0">{{ $isAr ? 'ما يشمله العرض (بالإنجليزية)' : 'Includes (English)' }}</label>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill translate-field-btn" data-source="includes_en" data-target="includes_ar" data-lang="ar" style="font-size: 0.72rem; font-weight: 700;">
                                        <i class="fa-solid fa-language me-1"></i> {{ $isAr ? 'ترجمة إلى العربية' : 'To AR' }}
                                    </button>
                                </div>
                                <textarea name="includes_en" class="form-control @error('includes_en') is-invalid @enderror" rows="3" placeholder="Flight tickets, accommodation, breakfast...">{{ old('includes_en') }}</textarea>
                                @error('includes_en') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label font-bold text-sm mb-0">{{ $isAr ? 'ما لا يشمله العرض (بالعربية)' : 'Excludes (Arabic)' }}</label>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill translate-field-btn" data-source="excludes_ar" data-target="excludes_en" data-lang="en" style="font-size: 0.72rem; font-weight: 700;">
                                        <i class="fa-solid fa-language me-1"></i> {{ $isAr ? 'ترجمة إلى الإنجليزية' : 'To EN' }}
                                    </button>
                                </div>
                                <textarea name="excludes_ar" class="form-control @error('excludes_ar') is-invalid @enderror" rows="3" placeholder="المصاريف الشخصية، الجولات الاختيارية...">{{ old('excludes_ar') }}</textarea>
                                @error('excludes_ar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label font-bold text-sm mb-0">{{ $isAr ? 'ما لا يشمله العرض (بالإنجليزية)' : 'Excludes (English)' }}</label>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill translate-field-btn" data-source="excludes_en" data-target="excludes_ar" data-lang="ar" style="font-size: 0.72rem; font-weight: 700;">
                                        <i class="fa-solid fa-language me-1"></i> {{ $isAr ? 'ترجمة إلى العربية' : 'To AR' }}
                                    </button>
                                </div>
                                <textarea name="excludes_en" class="form-control @error('excludes_en') is-invalid @enderror" rows="3" placeholder="Personal expenses, optional activities...">{{ old('excludes_en') }}</textarea>
                                @error('excludes_en') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label font-bold text-sm mb-0">{{ $isAr ? 'سياسة الأطفال (بالعربية)' : 'Children Policy (Arabic)' }}</label>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill translate-field-btn" data-source="children_policy_ar" data-target="children_policy_en" data-lang="en" style="font-size: 0.72rem; font-weight: 700;">
                                        <i class="fa-solid fa-language me-1"></i> {{ $isAr ? 'ترجمة إلى الإنجليزية' : 'To EN' }}
                                    </button>
                                </div>
                                <textarea name="children_policy_ar" class="form-control @error('children_policy_ar') is-invalid @enderror" rows="3" placeholder="تفاصيل أسعار الأطفال والرضع...">{{ old('children_policy_ar') }}</textarea>
                                @error('children_policy_ar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label font-bold text-sm mb-0">{{ $isAr ? 'سياسة الأطفال (بالإنجليزية)' : 'Children Policy (English)' }}</label>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill translate-field-btn" data-source="children_policy_en" data-target="children_policy_ar" data-lang="ar" style="font-size: 0.72rem; font-weight: 700;">
                                        <i class="fa-solid fa-language me-1"></i> {{ $isAr ? 'ترجمة إلى العربية' : 'To AR' }}
                                    </button>
                                </div>
                                <textarea name="children_policy_en" class="form-control @error('children_policy_en') is-invalid @enderror" rows="3" placeholder="Children & infant pricing policy...">{{ old('children_policy_en') }}</textarea>
                                @error('children_policy_en') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Tab 3: Logistics -->
                    <div class="tab-pane fade" id="logistics" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'الشركة المنظمة (B2B Company)' : 'Tour Provider Company' }} <span class="text-danger">*</span></label>
                                <select name="company_id" class="select2 form-select @error('company_id') is-invalid @enderror" required>
                                    <option value="">{{ $isAr ? 'اختر الشركة المنظمة...' : 'Select Company...' }}</option>
                                    @foreach($companies ?? [] as $company)
                                        <option value="{{ $company->id }}" {{ old('company_id') == $company->id ? 'selected' : '' }}>{{ $company->name }}</option>
                                    @endforeach
                                </select>
                                @error('company_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'مدة الرحلة' : 'Duration' }}</label>
                                <input type="text" name="duration" class="form-control @error('duration') is-invalid @enderror" maxlength="100" placeholder="{{ $isAr ? 'مثال: 8 أيام / 7 ليالي' : 'e.g. 8 Days / 7 Nights' }}" value="{{ old('duration') }}">
                                @error('duration') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'دولة المغادرة' : 'From Country' }} <span class="text-danger">*</span></label>
                                <select name="from_country_id" id="from_country_id" class="select2 form-select @error('from_country_id') is-invalid @enderror" required>
                                    <option value="">{{ $isAr ? 'اختر دولة المغادرة...' : 'Select Country...' }}</option>
                                    @foreach($countries ?? [] as $country)
                                        <option value="{{ $country->id }}" {{ old('from_country_id') == $country->id ? 'selected' : '' }}>{{ $country->name }}</option>
                                    @endforeach
                                </select>
                                @error('from_country_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'مدينة المغادرة' : 'From City' }} <span class="text-danger">*</span></label>
                                <select name="from_city_id" id="from_city_id" class="select2 form-select @error('from_city_id') is-invalid @enderror" required>
                                    <option value="">{{ $isAr ? 'اختر المدينة...' : 'Select City...' }}</option>
                                </select>
                                @error('from_city_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'دولة الوصول (الوجهة)' : 'Destination Country' }} <span class="text-danger">*</span></label>
                                <select name="to_country_id" id="to_country_id" class="select2 form-select @error('to_country_id') is-invalid @enderror" required>
                                    <option value="">{{ $isAr ? 'اختر دولة الوجهة...' : 'Select Country...' }}</option>
                                    @foreach($countries ?? [] as $country)
                                        <option value="{{ $country->id }}" {{ old('to_country_id') == $country->id ? 'selected' : '' }}>{{ $country->name }}</option>
                                    @endforeach
                                </select>
                                @error('to_country_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'مدينة الوصول (الوجهة)' : 'Destination City' }} <span class="text-danger">*</span></label>
                                <select name="to_city_id" id="to_city_id" class="select2 form-select @error('to_city_id') is-invalid @enderror" required>
                                    <option value="">{{ $isAr ? 'اختر المدينة...' : 'Select City...' }}</option>
                                </select>
                                @error('to_city_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Tab 4: Pricing & Capacity -->
                    <div class="tab-pane fade" id="pricing" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'السعر الأساسي للشخص (SAR)' : 'Base Price (SAR)' }}</label>
                                <input type="number" step="0.01" min="0" name="price" id="tripPrice" class="form-control font-bold @error('price') is-invalid @enderror" placeholder="0.00" value="{{ old('price') }}">
                                @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'السعر قبل الخصم (SAR)' : 'Old Price Before Discount (SAR)' }}</label>
                                <input type="number" step="0.01" min="0" name="price_before_discount" id="tripPriceBefore" class="form-control @error('price_before_discount') is-invalid @enderror" placeholder="0.00" value="{{ old('price_before_discount') }}">
                                @error('price_before_discount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'تاريخ انتهاء صلاحية العرض' : 'Offer Expiry Date' }}</label>
                                <input type="date" name="expiry_date" class="form-control @error('expiry_date') is-invalid @enderror" value="{{ old('expiry_date') }}">
                                @error('expiry_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'الحد الأقصى للأشخاص (السعة)' : 'Max Capacity' }}</label>
                                <input type="number" name="personnel_capacity" class="form-control @error('personnel_capacity') is-invalid @enderror" min="1" placeholder="e.g. 20" value="{{ old('personnel_capacity', 20) }}">
                                @error('personnel_capacity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'السعة الأساسية (للمجموعة)' : 'Base Capacity' }}</label>
                                <input type="number" name="base_capacity" class="form-control @error('base_capacity') is-invalid @enderror" min="0" placeholder="1" value="{{ old('base_capacity', 1) }}">
                                @error('base_capacity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'سعر الراكب الإضافي (SAR)' : 'Extra Passenger Price (SAR)' }}</label>
                                <input type="number" step="0.01" min="0" name="extra_passenger_price" class="form-control @error('extra_passenger_price') is-invalid @enderror" placeholder="0.00" value="{{ old('extra_passenger_price', 0) }}">
                                @error('extra_passenger_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'عدد التذاكر المتاحة' : 'Available Tickets' }}</label>
                                <input type="number" min="0" step="1" name="tickets" class="form-control @error('tickets') is-invalid @enderror" placeholder="{{ $isAr ? 'مثال: 20' : 'e.g. 20' }}" value="{{ old('tickets') }}">
                                @error('tickets') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 d-flex align-items-end">
                                <div class="w-100 p-2 px-3 rounded-3 d-flex justify-content-between align-items-center" style="background: var(--bg-body); border: 1px solid var(--border-light);">
                                    <span class="small text-muted fw-semibold">{{ $isAr ? 'الفرق / الوفر المحسوب تلقائياً:' : 'Calculated Savings / Margin:' }}</span>
                                    <strong class="text-success" id="calculatedProfitPreview">0.00 SAR</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 5: Visibility & Status -->
                    <div class="tab-pane fade" id="visibility" role="tabpanel">
                        <div class="row g-4">
                            <!-- Categories Card -->
                            <div class="col-12">
                                <div class="p-3 p-md-4 rounded-3 border" style="background: var(--bg-body); border-color: var(--border-light) !important;">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <span class="d-inline-flex align-items-center justify-content-center rounded-2" style="width: 34px; height: 34px; background: rgba(59, 130, 246, 0.12); color: #2563eb;">
                                            <i class="fa-solid fa-tags"></i>
                                        </span>
                                        <div>
                                            <label class="form-label fw-bold mb-0" style="color: var(--text-main); font-size: 0.95rem;">
                                                {{ $isAr ? 'تصنيفات الرحلة' : 'Trip Categories' }}
                                            </label>
                                            <div class="text-muted" style="font-size: 0.78rem;">
                                                {{ $isAr ? 'اختر تصنيفاً أو أكثر لتسهيل العثور على البرنامج السياحي' : 'Choose one or more categories to help customers find this package' }}
                                            </div>
                                        </div>
                                    </div>
                                    @php $selectedCategories = (array) old('category_ids', []); @endphp
                                    <div class="trip-categories-select-wrap">
                                        <select id="trip_category_ids" name="category_ids[]" class="form-select select2 @error('category_ids') is-invalid @enderror" multiple="multiple" data-placeholder="{{ $isAr ? 'اختر تصنيفاً أو أكثر...' : 'Select categories...' }}" style="width: 100%;">
                                            @foreach($categories ?? [] as $category)
                                                <option value="{{ $category->id }}" {{ in_array($category->id, $selectedCategories) ? 'selected' : '' }}>{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @error('category_ids') <div class="invalid-feedback d-block mt-2">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <!-- Visibility & Activation Toggle Cards -->
                            <div class="col-12">
                                <div class="mb-3">
                                    <h6 class="fw-bold mb-1" style="color: var(--text-main); font-size: 0.95rem;">
                                        <i class="fa-solid fa-sliders text-primary me-1"></i>
                                        {{ $isAr ? 'خيارات التفعيل والظهور' : 'Visibility & Activation Options' }}
                                    </h6>
                                    <p class="text-muted mb-0" style="font-size: 0.8rem;">
                                        {{ $isAr ? 'تحكم في حالة توفر البرنامج السياحي وأماكن ظهوره في المنصة' : 'Control booking availability and where this package appears on the platform' }}
                                    </p>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="trip-vis-card trip-vis-card--success w-100 mb-0" for="active">
                                            <div class="trip-vis-card__main">
                                                <span class="trip-vis-card__icon">
                                                    <i class="fa-solid fa-circle-check"></i>
                                                </span>
                                                <div class="trip-vis-card__text">
                                                    <span class="trip-vis-card__title">{{ $isAr ? 'نشطة ومتاحة للحجز' : 'Active for Booking' }}</span>
                                                    <span class="trip-vis-card__desc">{{ $isAr ? 'السماح للعملاء بحجز هذا البرنامج مباشرة' : 'Allow customers to book this package directly' }}</span>
                                                </div>
                                            </div>
                                            <div class="form-check form-switch m-0 p-0 trip-vis-switch">
                                                <input type="hidden" name="active" value="0">
                                                <input class="form-check-input m-0 float-none" type="checkbox" role="switch" id="active" name="active" value="1" {{ old('active', '1') == '1' ? 'checked' : '' }}>
                                            </div>
                                        </label>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label class="trip-vis-card trip-vis-card--primary w-100 mb-0" for="is_public">
                                            <div class="trip-vis-card__main">
                                                <span class="trip-vis-card__icon">
                                                    <i class="fa-solid fa-globe"></i>
                                                </span>
                                                <div class="trip-vis-card__text">
                                                    <span class="trip-vis-card__title">{{ $isAr ? 'ظاهرة للعامة' : 'Publicly Visible' }}</span>
                                                    <span class="trip-vis-card__desc">{{ $isAr ? 'عرض البرنامج في صفحات الموقع ونتائج البحث' : 'Display in website listings and search results' }}</span>
                                                </div>
                                            </div>
                                            <div class="form-check form-switch m-0 p-0 trip-vis-switch">
                                                <input type="hidden" name="is_public" value="0">
                                                <input class="form-check-input m-0 float-none" type="checkbox" role="switch" id="is_public" name="is_public" value="1" {{ old('is_public', '1') == '1' ? 'checked' : '' }}>
                                            </div>
                                        </label>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label class="trip-vis-card trip-vis-card--warning w-100 mb-0" for="is_featured">
                                            <div class="trip-vis-card__main">
                                                <span class="trip-vis-card__icon">
                                                    <i class="fa-solid fa-star"></i>
                                                </span>
                                                <div class="trip-vis-card__text">
                                                    <span class="trip-vis-card__title">{{ $isAr ? 'رحلة مميزة' : 'Featured Trip' }}</span>
                                                    <span class="trip-vis-card__desc">{{ $isAr ? 'إبراز البرنامج ضمن قسم الرحلات المميزة' : 'Highlight this package in the featured section' }}</span>
                                                </div>
                                            </div>
                                            <div class="form-check form-switch m-0 p-0 trip-vis-switch">
                                                <input type="hidden" name="is_featured" value="0">
                                                <input class="form-check-input m-0 float-none" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" {{ old('is_featured') == '1' ? 'checked' : '' }}>
                                            </div>
                                        </label>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label class="trip-vis-card trip-vis-card--purple w-100 mb-0" for="is_ad">
                                            <div class="trip-vis-card__main">
                                                <span class="trip-vis-card__icon">
                                                    <i class="fa-solid fa-bullhorn"></i>
                                                </span>
                                                <div class="trip-vis-card__text">
                                                    <span class="trip-vis-card__title">{{ $isAr ? 'عرض كإعلان ترويجي' : 'Show as Ad' }}</span>
                                                    <span class="trip-vis-card__desc">{{ $isAr ? 'إظهار شارة إعلان وترويج للبرنامج' : 'Show promotional ad placement for this trip' }}</span>
                                                </div>
                                            </div>
                                            <div class="form-check form-switch m-0 p-0 trip-vis-switch">
                                                <input type="hidden" name="is_ad" value="0">
                                                <input class="form-check-input m-0 float-none" type="checkbox" role="switch" id="is_ad" name="is_ad" value="1" {{ old('is_ad', '1') == '1' ? 'checked' : '' }}>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Action Bar -->
            <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: var(--bg-card); border-color: var(--border-light) !important;">
                <span class="text-muted text-xs font-semibold">{{ $isAr ? 'تأكد من ملء جميع الحقول المطلوبة (*) قبل الحفظ' : 'Make sure all required fields (*) are filled' }}</span>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary" style="background: var(--primary); border: none; font-weight: 700; padding: 0.55rem 1.5rem;">
                        <i class="fa-solid fa-save me-1"></i> {{ $isAr ? 'حفظ البرنامج السياحي' : 'Save Package' }}
                    </button>
                </div>
            </div>
        </div>
    </form>

</div>
@endsection

@push('scripts')
<style>
    .trip-vis-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1rem 1.15rem;
        border-radius: 14px;
        background: var(--bg-card);
        border: 1.5px solid var(--border-light);
        cursor: pointer;
        transition: all 0.22s ease;
        user-select: none;
    }
    .trip-vis-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    }
    .trip-vis-card__main {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        min-width: 0;
        flex: 1;
    }
    .trip-vis-card__icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
        background: var(--bg-body);
        color: var(--text-muted);
        transition: all 0.22s ease;
    }
    .trip-vis-card__text {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .trip-vis-card__title {
        font-size: 0.9rem;
        font-weight: 700;
        color: var(--text-main);
        line-height: 1.3;
    }
    .trip-vis-card__desc {
        font-size: 0.77rem;
        color: var(--text-muted);
        margin-top: 2px;
        line-height: 1.4;
    }
    .trip-vis-switch {
        display: flex;
        align-items: center;
        flex-shrink: 0;
    }
    .trip-vis-switch .form-check-input {
        width: 2.85rem !important;
        height: 1.5rem !important;
        cursor: pointer;
        margin: 0 !important;
    }
    .trip-vis-card--success:has(input:checked) {
        border-color: rgba(16, 185, 129, 0.45);
        background: rgba(16, 185, 129, 0.04);
    }
    .trip-vis-card--success .trip-vis-card__icon { background: rgba(16, 185, 129, 0.12); color: #059669; }
    .trip-vis-card--success input:checked { background-color: #10b981; border-color: #10b981; }

    .trip-vis-card--primary:has(input:checked) {
        border-color: rgba(37, 99, 235, 0.45);
        background: rgba(37, 99, 235, 0.04);
    }
    .trip-vis-card--primary .trip-vis-card__icon { background: rgba(37, 99, 235, 0.12); color: #2563eb; }
    .trip-vis-card--primary input:checked { background-color: #2563eb; border-color: #2563eb; }

    .trip-vis-card--warning:has(input:checked) {
        border-color: rgba(245, 158, 11, 0.5);
        background: rgba(245, 158, 11, 0.05);
    }
    .trip-vis-card--warning .trip-vis-card__icon { background: rgba(245, 158, 11, 0.14); color: #d97706; }
    .trip-vis-card--warning input:checked { background-color: #f59e0b; border-color: #f59e0b; }

    .trip-vis-card--purple:has(input:checked) {
        border-color: rgba(139, 92, 246, 0.45);
        background: rgba(139, 92, 246, 0.05);
    }
    .trip-vis-card--purple .trip-vis-card__icon { background: rgba(139, 92, 246, 0.14); color: #7c3aed; }
    .trip-vis-card--purple input:checked { background-color: #8b5cf6; border-color: #8b5cf6; }

    @media (max-width: 575.98px) {
        .trip-vis-card { padding: 0.85rem 0.9rem; gap: 0.75rem; }
        .trip-vis-card__icon { width: 36px; height: 36px; font-size: 0.95rem; }
    }

    /* Clean Select2 Multi-Select styling for Trip Categories */
    .trip-categories-select-wrap .select2-container {
        width: 100% !important;
    }
    .trip-categories-select-wrap .select2-container--default .select2-selection--multiple {
        min-height: 48px !important;
        padding: 6px 12px !important;
        border-radius: 12px !important;
        border: 1.5px solid var(--border-light) !important;
        background-color: var(--bg-card) !important;
        display: flex !important;
        align-items: center !important;
        flex-wrap: wrap !important;
        gap: 6px;
        transition: all 0.2s ease;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .trip-categories-select-wrap .select2-container--default.select2-container--focus .select2-selection--multiple,
    .trip-categories-select-wrap .select2-container--default.select2-container--open .select2-selection--multiple {
        border-color: var(--primary, #2563eb) !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12) !important;
    }
    .trip-categories-select-wrap .select2-container--default .select2-selection--multiple .select2-selection__rendered {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 6px;
        padding: 0 !important;
        margin: 0 !important;
        width: 100%;
    }
    .trip-categories-select-wrap .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background: rgba(37, 99, 235, 0.1) !important;
        border: 1px solid rgba(37, 99, 235, 0.22) !important;
        color: #1d4ed8 !important;
        border-radius: 999px !important;
        padding: 4px 12px !important;
        margin: 0 !important;
        font-size: 0.82rem !important;
        font-weight: 700 !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px;
    }
    .trip-categories-select-wrap .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #1d4ed8 !important;
        font-weight: 800 !important;
        border: none !important;
        background: transparent !important;
        padding: 0 !important;
        margin: 0 !important;
        position: static !important;
        line-height: 1;
        transition: color 0.15s ease;
    }
    .trip-categories-select-wrap .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
        color: #dc2626 !important;
    }
    .trip-categories-select-wrap .select2-container--default .select2-search--inline {
        flex: 1 1 140px;
        margin: 0 !important;
    }
    .trip-categories-select-wrap .select2-container--default .select2-search--inline .select2-search__field {
        margin: 0 !important;
        height: 30px !important;
        line-height: 30px !important;
        font-size: 0.88rem !important;
        color: var(--text-main) !important;
        width: 100% !important;
        font-family: inherit !important;
    }
    .trip-categories-select-wrap .select2-container--default .select2-selection__clear {
        margin-inline-end: 6px !important;
        margin-inline-start: auto !important;
        font-size: 1.1rem;
        color: var(--text-muted);
    }
    .trip-categories-select-wrap .select2-container--default .select2-selection__clear:hover {
        color: #dc2626;
    }
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const isAr = @json($isAr);
    const cityPlaceholder = isAr ? 'اختر المدينة...' : 'Select City...';
    const loadingCityText = isAr ? 'جاري تحميل المدن...' : 'Loading cities...';
    const citiesByCountryUrl = @json(route('admin.cities.by-country', ':id'));

    // Sync tab button active classes cleanly
    document.querySelectorAll('#tripTabs [data-bs-toggle="pill"]').forEach(function(tabBtn) {
        tabBtn.addEventListener('shown.bs.tab', function() {
            document.querySelectorAll('#tripTabs [data-bs-toggle="pill"]').forEach(function(btn) {
                btn.classList.remove('btn-primary', 'active');
                btn.classList.add('btn-outline-secondary');
            });
            this.classList.remove('btn-outline-secondary');
            this.classList.add('btn-primary', 'active');

            if (this.id === 'visibility-tab') {
                initTripCategoriesSelect2();
            }
        });
    });

    function initTripCategoriesSelect2() {
        if (typeof $ === 'undefined' || !$.fn.select2) return;
        const $cat = $('#trip_category_ids');
        if (!$cat.length) return;
        if ($cat.hasClass('select2-hidden-accessible')) {
            $cat.select2('destroy');
        }
        $cat.select2({
            width: '100%',
            dir: isAr ? 'rtl' : 'ltr',
            placeholder: isAr ? 'اختر تصنيفاً أو أكثر...' : 'Select categories...',
            allowClear: true,
            closeOnSelect: false,
            dropdownParent: $cat.closest('.trip-categories-select-wrap'),
            language: {
                noResults: function () { return isAr ? 'لا توجد تصنيفات مطابقة' : 'No matching categories'; },
                searching: function () { return isAr ? 'جاري البحث...' : 'Searching...'; }
            }
        });
    }

    initTripCategoriesSelect2();

    function showTabForElement(el) {
        const pane = el ? el.closest('.tab-pane') : null;
        if (!pane || !pane.id) return;
        const tabBtn = document.querySelector(`#tripTabs [data-bs-target="#${pane.id}"]`);
        if (tabBtn && window.bootstrap && bootstrap.Tab) {
            bootstrap.Tab.getOrCreateInstance(tabBtn).show();
        }
    }

    // Automatically jump to the first tab containing server-side validation errors
    const firstServerError = document.querySelector('#addTripsForm .is-invalid');
    if (firstServerError) {
        showTabForElement(firstServerError);
    }

    // Client-side validation across hidden tabs before submitting
    const tripForm = document.getElementById('addTripsForm');
    if (tripForm) {
        tripForm.addEventListener('submit', function(e) {
            const requiredFields = tripForm.querySelectorAll('[required]');
            for (const field of requiredFields) {
                const val = (field.value || '').trim();
                if (!val) {
                    e.preventDefault();
                    showTabForElement(field);
                    field.classList.add('is-invalid');
                    setTimeout(() => {
                        if (typeof field.focus === 'function') field.focus();
                    }, 150);
                    if (window.Notify) {
                        Notify.error(isAr ? 'يرجى تعبئة جميع الحقول المطلوبة (*)' : 'Please fill all required fields (*)');
                    }
                    return;
                }
                field.classList.remove('is-invalid');
            }
        });
    }

    // Live profit / savings preview
    function updateProfitPreview() {
        const price = parseFloat(document.getElementById('tripPrice')?.value || '0') || 0;
        const oldPrice = parseFloat(document.getElementById('tripPriceBefore')?.value || '0') || 0;
        const diff = (oldPrice > 0 && price > 0) ? Math.max(0, oldPrice - price) : 0;
        const el = document.getElementById('calculatedProfitPreview');
        if (el) el.textContent = diff.toFixed(2) + ' SAR';
    }
    document.getElementById('tripPrice')?.addEventListener('input', updateProfitPreview);
    document.getElementById('tripPriceBefore')?.addEventListener('input', updateProfitPreview);
    updateProfitPreview();

    function loadCities(countryId, targetSelectId, selectedCityId = null) {
        const citySelect = $('#' + targetSelectId);
        citySelect.empty().append($('<option>', { value: '', text: countryId ? loadingCityText : cityPlaceholder }));

        if (!countryId) {
            citySelect.trigger('change');
            return;
        }

        $.get(citiesByCountryUrl.replace(':id', countryId))
            .done(function(cities) {
                citySelect.empty().append($('<option>', { value: '', text: cityPlaceholder }));
                if (Array.isArray(cities)) {
                    cities.forEach(function(city) {
                        const isSelected = selectedCityId !== null && String(city.id) === String(selectedCityId);
                        citySelect.append($('<option>', {
                            value: city.id,
                            text: city.name || city.title_ar || city.title_en,
                            selected: isSelected
                        }));
                    });
                }
                citySelect.trigger('change');
            })
            .fail(function() {
                citySelect.empty().append($('<option>', { value: '', text: cityPlaceholder })).trigger('change');
                if (window.Notify) {
                    Notify.error(isAr ? 'تعذر تحميل قائمة المدن، يرجى المحاولة مرة أخرى.' : 'Failed to load cities list.');
                }
            });
    }

    $('#from_country_id').on('change', function() {
        loadCities($(this).val(), 'from_city_id');
    });

    $('#to_country_id').on('change', function() {
        loadCities($(this).val(), 'to_city_id');
    });

    const initialFromCountry = $('#from_country_id').val();
    if (initialFromCountry) {
        loadCities(initialFromCountry, 'from_city_id', @json(old('from_city_id')));
    }

    const initialToCountry = $('#to_country_id').val();
    if (initialToCountry) {
        loadCities(initialToCountry, 'to_city_id', @json(old('to_city_id')));
    }

    // Bilingual field translation handler
    const translateUrl = @json(route('admin.translate'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    document.querySelectorAll('.translate-field-btn').forEach(function(btn) {
        btn.addEventListener('click', async function() {
            const sourceName = this.dataset.source;
            const targetName = this.dataset.target;
            const targetLang = this.dataset.lang || 'en';
            const sourceEl = document.querySelector(`[name="${sourceName}"]`);
            const targetEl = document.querySelector(`[name="${targetName}"]`);

            if (!sourceEl || !targetEl) return;

            const text = (sourceEl.value || '').trim();
            if (!text) {
                if (window.Notify) {
                    Notify.warning(isAr ? 'يرجى كتابة النص في الحقل المقابل أولاً' : 'Please enter text in the source field first');
                }
                sourceEl.focus();
                return;
            }

            const origHtml = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>' + (isAr ? 'جاري الترجمة...' : 'Translating...');

            try {
                const res = await fetch(translateUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ text: text, target: targetLang })
                });
                const data = await res.json();
                if (res.ok && data && data.success) {
                    targetEl.value = data.translated || '';
                    targetEl.classList.remove('is-invalid');
                    targetEl.dispatchEvent(new Event('input', { bubbles: true }));
                    if (window.Notify) {
                        Notify.success(isAr ? 'تمت الترجمة بنجاح' : 'Translated successfully');
                    }
                } else {
                    throw new Error((data && data.message) || 'Translation failed');
                }
            } catch (err) {
                if (window.Notify) {
                    Notify.error(isAr ? 'تعذر إتمام الترجمة حالياً' : 'Translation failed');
                }
            } finally {
                this.disabled = false;
                this.innerHTML = origHtml;
            }
        });
    });
});
</script>
@endpush
