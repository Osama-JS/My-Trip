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
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'التذاكر المتاحة / تفاصيل التذاكر' : 'Tickets Info' }}</label>
                                <input type="text" name="tickets" class="form-control @error('tickets') is-invalid @enderror" placeholder="{{ $isAr ? 'مثال: شامل تذاكر الطيران الداخلي' : 'e.g. Includes domestic flights' }}" value="{{ old('tickets') }}">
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
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label font-bold text-sm">{{ $isAr ? 'تصنيفات الرحلة' : 'Categories' }}</label>
                                @php $selectedCategories = (array) old('category_ids', []); @endphp
                                <select name="category_ids[]" class="select2 form-select @error('category_ids') is-invalid @enderror" multiple data-placeholder="{{ $isAr ? 'اختر تصنيفاً أو أكثر...' : 'Select categories...' }}">
                                    @foreach($categories ?? [] as $category)
                                        <option value="{{ $category->id }}" {{ in_array($category->id, $selectedCategories) ? 'selected' : '' }}>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                @error('category_ids') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label font-bold text-sm d-block mb-2">{{ $isAr ? 'خيارات التفعيل والظهور' : 'Visibility & Activation Options' }}</label>
                                <div class="row g-3 p-3 rounded-3" style="background: var(--bg-body); border: 1px solid var(--border-light);">
                                    <div class="col-sm-6">
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="active" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="active" name="active" value="1" {{ old('active', '1') == '1' ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold small" for="active">{{ $isAr ? 'نشطة ومتاحة للحجز' : 'Active for Booking' }}</label>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="is_public" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="is_public" name="is_public" value="1" {{ old('is_public', '1') == '1' ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold small" for="is_public">{{ $isAr ? 'ظاهرة للعامة (Public)' : 'Publicly Visible' }}</label>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="is_featured" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" {{ old('is_featured') == '1' ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold small" for="is_featured">{{ $isAr ? 'رحلة مميزة (Featured)' : 'Featured Trip' }}</label>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="is_ad" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="is_ad" name="is_ad" value="1" {{ old('is_ad', '1') == '1' ? 'checked' : '' }}>
                                            <label class="form-check-label fw-bold small" for="is_ad">{{ $isAr ? 'عرض كإعلان (Ad)' : 'Show as Ad' }}</label>
                                        </div>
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
        });
    });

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
