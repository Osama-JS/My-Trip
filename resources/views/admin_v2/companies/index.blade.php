@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'إدارة الشركات الشريكة' : 'Companies Management')

@section('content')
<div class="container-fluid p-0">
    <!-- Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">
                <i class="fa-solid fa-building text-primary me-2"></i> {{ app()->getLocale() == 'ar' ? 'الشركات والوكالات السياحية' : 'Partner Companies' }}
            </h1>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0;">
                {{ app()->getLocale() == 'ar' ? 'إدارة الشركات السياحية الشريكة، متابعة الأرصدة، والحسابات التشغيلية.' : 'Manage corporate agencies, balances, and operational statuses.' }}
            </p>
        </div>
        <div>
            @can('manage companies')
            <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addCompanyModal" onclick="resetForm()" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-plus me-1"></i> {{ app()->getLocale() == 'ar' ? 'إضافة شركة جديدة' : 'Add Company' }}
            </button>
            @endcan
        </div>
    </div>

    <!-- KPI Stats -->
    <div class="stat-grid mb-4">
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ app()->getLocale() == 'ar' ? 'إجمالي الشركات' : 'Total Companies' }}</div>
                <div class="stat-value">{{ number_format($stats['total'] ?? 0) }}</div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-building"></i> {{ app()->getLocale() == 'ar' ? 'كل الشركاء' : 'All partners' }}</div>
            </div>
            <div class="stat-icon icon-primary">
                <i class="fa-solid fa-building"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ app()->getLocale() == 'ar' ? 'شركات نشطة' : 'Active Companies' }}</div>
                <div class="stat-value text-success">{{ number_format($stats['active'] ?? 0) }}</div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-circle-check"></i> {{ app()->getLocale() == 'ar' ? 'نشطة' : 'Active' }}</div>
            </div>
            <div class="stat-icon icon-success">
                <i class="fa-solid fa-check-circle"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ app()->getLocale() == 'ar' ? 'شركات متوقفة' : 'Inactive Companies' }}</div>
                <div class="stat-value text-danger">{{ number_format($stats['inactive'] ?? 0) }}</div>
                <div class="stat-trend trend-down"><i class="fa-solid fa-circle-xmark"></i> {{ app()->getLocale() == 'ar' ? 'متوقفة' : 'Inactive' }}</div>
            </div>
            <div class="stat-icon icon-danger">
                <i class="fa-solid fa-times-circle"></i>
            </div>
        </div>
    </div>

    <!-- Filter Card (Separated & Non-Overlapping) -->
    <div class="v2-filter-card mb-4">
        <div class="v2-filter-grid">
            <div>
                <label class="form-label">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> {{ app()->getLocale() == 'ar' ? 'بحث عن شركة' : 'Search Company' }}
                </label>
                <input type="text" id="custom-search" class="form-control" placeholder="{{ app()->getLocale() == 'ar' ? 'اسم الشركة، البريد أو الهاتف...' : 'Company name, contact...' }}">
            </div>

            <div>
                <label class="form-label">
                    <i class="fa-solid fa-toggle-on me-1"></i> {{ app()->getLocale() == 'ar' ? 'حالة الشركة' : 'Status' }}
                </label>
                <select id="filter-status" class="select2 form-select" data-placeholder="{{ app()->getLocale() == 'ar' ? 'جميع الحالات' : 'All Status' }}">
                    <option value="">{{ app()->getLocale() == 'ar' ? 'جميع الحالات' : 'All Status' }}</option>
                    <option value="active">{{ app()->getLocale() == 'ar' ? 'نشطة (Active)' : 'Active' }}</option>
                    <option value="inactive">{{ app()->getLocale() == 'ar' ? 'متوقفة (Inactive)' : 'Inactive' }}</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Companies Table Card -->
    <div class="admin-card p-0 mb-4" style="overflow: hidden;">
        <div class="card-header-flex p-3 m-0" style="background: var(--bg-card); border-bottom: 1px solid var(--border-color);">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-list-check text-primary me-2"></i> {{ app()->getLocale() == 'ar' ? 'سجل الشركات والوكالات الشريكة' : 'Partner Companies List' }}
                </div>
            </div>
            <div class="v2-header-tools">
                <button class="btn btn-sm btn-icon" id="refreshCompaniesBtn" title="{{ app()->getLocale() == 'ar' ? 'تحديث الجدول' : 'Refresh' }}" style="height: 34px; width: 34px;">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </button>
            </div>
        </div>

        <div class="v2-table-responsive">
            <table id="companies-table" class="v2-table w-full">
                <thead>
                    <tr>
                        <th data-sort="id" class="w-16">#</th>
                        <th>{{ app()->getLocale() == 'ar' ? 'الشعار' : 'Logo' }}</th>
                        <th data-sort="info">{{ app()->getLocale() == 'ar' ? 'اسم الشركة' : 'Company Name' }}</th>
                        <th>{{ app()->getLocale() == 'ar' ? 'البريد / الهاتف' : 'Email / Phone' }}</th>
                        <th>{{ app()->getLocale() == 'ar' ? 'ملاحظات' : 'Notes' }}</th>
                        <th data-sort="status">{{ app()->getLocale() == 'ar' ? 'الحالة' : 'Status' }}</th>
                        <th style="text-align: center;">{{ app()->getLocale() == 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- View Company Modal -->
<div class="modal fade" id="viewCompanyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 px-4 py-3">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-id-card me-2 text-primary"></i>{{ __('Company Profile') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="viewCompanyBody"></div>
            <div class="modal-footer border-0 px-4 py-3">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Company Modal -->
<div class="modal fade" id="addCompanyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 px-4 py-3">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-building me-2 text-primary"></i>{{ __('Add New Company') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addCompanyForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-4 text-center">
                        <div class="position-relative d-inline-block">
                            <img id="logoPreviewAdd" src="{{ asset('images/demo/company-placeholder.jpg') }}" class="rounded-circle border border-3 border-white shadow-sm" width="96" height="96" style="object-fit: cover;">
                            <label for="logo-upload-add" class="btn btn-primary btn-sm rounded-circle position-absolute bottom-0 end-0 p-0 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; border: 2px solid #fff; cursor: pointer;">
                                <i class="fa-solid fa-camera"></i>
                            </label>
                            <input id="logo-upload-add" type="file" name="logo" class="d-none" accept="image/*" onchange="previewImage(this, 'logoPreviewAdd')">
                        </div>
                        <small class="text-muted d-block mt-2">{{ __('Select Company Logo') }}</small>
                    </div>

                    <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-circle-info me-1"></i> {{ __('General Information') }}</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small d-flex justify-content-between align-items-center flex-wrap gap-1">
                                <span>{{ __('Name (AR)') }} <span class="text-danger">*</span></span>
                                <button type="button" class="company-v2-translate-btn" data-source="#addCompanyForm input[name='name']" data-target="#addCompanyForm input[name='en_name']" data-dir="en" title="ترجمة تلقائية للإنجليزية">
                                    <i class="fa-solid fa-language"></i>
                                    <span>ترجمة EN</span>
                                    <span>🇬🇧</span>
                                </button>
                            </label>
                            <input type="text" name="name" class="form-control" placeholder="{{ __('Arabic Name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small d-flex justify-content-between align-items-center flex-wrap gap-1">
                                <span>{{ __('Name (EN)') }} <span class="text-danger">*</span></span>
                                <button type="button" class="company-v2-translate-btn" data-source="#addCompanyForm input[name='en_name']" data-target="#addCompanyForm input[name='name']" data-dir="ar" title="ترجمة تلقائية للعربية">
                                    <i class="fa-solid fa-language"></i>
                                    <span>ترجمة AR</span>
                                    <span>🇸🇦</span>
                                </button>
                            </label>
                            <input type="text" name="en_name" class="form-control" placeholder="{{ __('English Name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('Email Address') }} <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="{{ __('company@example.com') }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small">{{ __('Country Code') }}</label>
                            <select name="phone_code" id="add_phone_code" class="form-select" style="width: 100%;">
                                <option value="">{{ __('Select Code') }}</option>
                                @if(isset($countries))
                                    @foreach($countries as $country)
                                        <option value="{{ $country->phonecode }}" {{ $country->phonecode == '966' ? 'selected' : '' }}>
                                            +{{ $country->phonecode }} ({{ $country->name }})
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small">{{ __('Phone Number') }}</label>
                            <input type="text" name="phone" class="form-control" placeholder="5xxxxxxxx">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold small">{{ __('Notes') }}</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="{{ __('Additional Notes...') }}"></textarea>
                        </div>
                    </div>

                    <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-building-columns me-1"></i> {{ __('Bank Information') }}</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('Bank Name') }}</label>
                            <input type="text" name="bank_name" class="form-control" placeholder="{{ __('Bank Name') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('Beneficiary Name') }}</label>
                            <input type="text" name="beneficiary_name" class="form-control" placeholder="{{ __('Beneficiary Name') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('Account Number') }}</label>
                            <input type="text" name="account_number" class="form-control" placeholder="{{ __('Account Number') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('IBAN') }}</label>
                            <input type="text" name="iban_number" class="form-control" placeholder="{{ __('IBAN') }}">
                        </div>
                    </div>

                    <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-percent me-1"></i> {{ __('Commission Information') }}</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('Commission Type') }} <span class="text-danger">*</span></label>
                            <select name="commission_type" id="add_commission_type" class="form-select">
                                <option value="percentage">{{ __('Percentage') }} (%)</option>
                                <option value="fixed">{{ __('Fixed Amount') }} (SAR)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('Commission Value') }} <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" name="commission_value" id="add_commission_value" class="form-control" placeholder="0.00" value="0.00" required>
                                <span class="input-group-text fw-bold text-primary" id="add_commission_unit">%</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 border rounded-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 fw-bold">{{ __('Status') }}</h6>
                            <small class="text-muted">{{ __('Enable or disable this company profile') }}</small>
                        </div>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="active" role="switch" checked>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-save me-1"></i> {{ __('Create Company') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Company Modal -->
<div class="modal fade" id="editCompanyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 px-4 py-3">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2 text-primary"></i>{{ __('Edit Company') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editCompanyForm" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_Company_id">
                <div class="modal-body p-4">
                    <div class="mb-4 text-center">
                        <div class="position-relative d-inline-block">
                            <img id="logoPreviewEdit" src="{{ asset('images/demo/company-placeholder.jpg') }}" class="rounded-circle border border-3 border-white shadow-sm" width="96" height="96" style="object-fit: cover;">
                            <label for="logo-upload-edit" class="btn btn-primary btn-sm rounded-circle position-absolute bottom-0 end-0 p-0 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; border: 2px solid #fff; cursor: pointer;">
                                <i class="fa-solid fa-camera"></i>
                            </label>
                            <input id="logo-upload-edit" type="file" name="logo" class="d-none" accept="image/*" onchange="previewImage(this, 'logoPreviewEdit')">
                        </div>
                        <small class="text-muted d-block mt-2">{{ __('Change Company Logo') }}</small>
                    </div>

                    <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-circle-info me-1"></i> {{ __('General Information') }}</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small d-flex justify-content-between align-items-center flex-wrap gap-1">
                                <span>{{ __('Name (AR)') }} <span class="text-danger">*</span></span>
                                <button type="button" class="company-v2-translate-btn" data-source="#edit_name" data-target="#edit_en_name" data-dir="en" title="ترجمة تلقائية للإنجليزية">
                                    <i class="fa-solid fa-language"></i>
                                    <span>ترجمة EN</span>
                                    <span>🇬🇧</span>
                                </button>
                            </label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small d-flex justify-content-between align-items-center flex-wrap gap-1">
                                <span>{{ __('Name (EN)') }} <span class="text-danger">*</span></span>
                                <button type="button" class="company-v2-translate-btn" data-source="#edit_en_name" data-target="#edit_name" data-dir="ar" title="ترجمة تلقائية للعربية">
                                    <i class="fa-solid fa-language"></i>
                                    <span>ترجمة AR</span>
                                    <span>🇸🇦</span>
                                </button>
                            </label>
                            <input type="text" name="en_name" id="edit_en_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('Email Address') }} <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small">{{ __('Country Code') }}</label>
                            <select name="phone_code" id="edit_phone_code" class="form-select" style="width: 100%;">
                                <option value="">{{ __('Select Code') }}</option>
                                @if(isset($countries))
                                    @foreach($countries as $country)
                                        <option value="{{ $country->phonecode }}">
                                            +{{ $country->phonecode }} ({{ $country->name }})
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small">{{ __('Phone Number') }}</label>
                            <input type="text" name="phone" id="edit_phone" class="form-control">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold small">{{ __('Notes') }}</label>
                            <textarea name="notes" id="edit_notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>

                    <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-building-columns me-1"></i> {{ __('Bank Information') }}</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('Bank Name') }}</label>
                            <input type="text" name="bank_name" id="edit_bank_name" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('Beneficiary Name') }}</label>
                            <input type="text" name="beneficiary_name" id="edit_beneficiary_name" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('Account Number') }}</label>
                            <input type="text" name="account_number" id="edit_account_number" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('IBAN') }}</label>
                            <input type="text" name="iban_number" id="edit_iban_number" class="form-control">
                        </div>
                    </div>

                    <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-percent me-1"></i> {{ __('Commission Information') }}</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('Commission Type') }} <span class="text-danger">*</span></label>
                            <select name="commission_type" id="edit_commission_type" class="form-select">
                                <option value="percentage">{{ __('Percentage') }} (%)</option>
                                <option value="fixed">{{ __('Fixed Amount') }} (SAR)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">{{ __('Commission Value') }} <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" name="commission_value" id="edit_commission_value" class="form-control" placeholder="0.00" required>
                                <span class="input-group-text fw-bold text-primary" id="edit_commission_unit">%</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 border rounded-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 fw-bold">{{ __('Status') }}</h6>
                            <small class="text-muted">{{ __('Enable or disable this company profile') }}</small>
                        </div>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="edit_active" name="active">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-save me-1"></i> {{ __('Update Changes') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let companiesTable;

    document.addEventListener('DOMContentLoaded', function() {
        companiesTable = new V2Table('#companies-table', {
            ajax: {
                url: "{{ route('admin.companies.data') }}",
                data: function() {
                    return {
                        status: $('#filter-status').val()
                    };
                }
            },
            searchInput: '#custom-search',
            perPage: 15,
            perPageOptions: [10, 25, 50, 100],
            defaultSort: { key: 'id', order: 'desc' },
            columns: [
                { data: 'id', className: 'font-mono' },
                { data: 'logo', orderable: false, searchable: false },
                { data: 'info', className: 'font-bold' },
                { data: 'contact' },
                { data: 'notes' },
                { data: 'status' },
                { 
                    data: 'actions', 
                    orderable: false, 
                    searchable: false, 
                    className: 'text-center',
                    render: function(data, row) {
                        if (!row || !row.id) return data || '';
                        const id = row.id;
                        const isAr = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';
                        const agentsUrl = "{{ route('admin.companies.agents', ':id') }}".replace(':id', id);
                        return `
                            <div class="v2-actions-inline">
                                <button type="button" class="v2-action-btn v2-action-btn-view" title="${isAr ? 'عرض التفاصيل' : 'View'}" onclick="viewCompany(${id})">
                                    <i class="fa-solid fa-eye text-info"></i>
                                </button>
                                <a href="${agentsUrl}" class="v2-action-btn v2-action-btn-edit" title="${isAr ? 'إدارة الوكلاء' : 'Agents'}">
                                    <i class="fa-solid fa-users text-primary"></i>
                                </a>
                                <div class="v2-actions-more-wrap">
                                    <button type="button" class="v2-actions-more" title="${isAr ? 'المزيد من الإجراءات' : 'More'}">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <div class="v2-actions-menu">
                                        <button type="button" class="v2-menu-item" onclick="editCompany(${id})">
                                            <i class="fa-solid fa-pen-to-square text-primary"></i>
                                            <span class="v2-act-label">${isAr ? 'تعديل الشركة' : 'Edit'}</span>
                                        </button>
                                        <button type="button" class="v2-menu-item" onclick="togglecompanytatus(${id})">
                                            <i class="fa-solid fa-ban text-warning"></i>
                                            <span class="v2-act-label">${isAr ? 'تغيير الحالة' : 'Toggle Status'}</span>
                                        </button>
                                        <button type="button" class="v2-menu-item btn-action-danger" onclick="deletecompanie(${id})">
                                            <i class="fa-solid fa-trash text-danger"></i>
                                            <span class="v2-act-label">${isAr ? 'حذف الشركة' : 'Delete'}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        `;
                    }
                }
            ]
        });

        $('#filter-status').on('change', function() {
            companiesTable.reload(true);
        });

        $('#refreshCompaniesBtn').on('click', function() {
            companiesTable.reload();
            Notify.info('{{ app()->getLocale() == "ar" ? "تم تحديث البيانات" : "Data refreshed" }}');
        });

        $('#add_commission_type').on('change', function() {
            updateCommissionBadge('add');
        });

        $('#edit_commission_type').on('change', function() {
            updateCommissionBadge('edit');
        });

        if ($.fn.select2) {
            $('#add_phone_code').select2({ dropdownParent: $('#addCompanyModal'), width: '100%' });
            $('#edit_phone_code').select2({ dropdownParent: $('#editCompanyModal'), width: '100%' });
        }

        function submitCompanyForm(formEl, url, modalId, successMsg) {
            const $form = $(formEl);
            const $submitBtn = $form.find('button[type="submit"]');
            const originalHtml = $submitBtn.html();
            const formData = new FormData(formEl);

            $submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>');

            $.ajax({
                url: url,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(res) {
                    const modalEl = document.getElementById(modalId);
                    const bsModal = bootstrap.Modal.getInstance(modalEl);
                    if (bsModal) bsModal.hide();
                    companiesTable.reload();
                    Notify.success(res.message || successMsg);
                },
                error: function(xhr) {
                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        const firstErr = Object.values(xhr.responseJSON.errors)[0]?.[0];
                        Notify.error(firstErr || '{{ __("Validation failed.") }}');
                    } else {
                        Notify.error(xhr.responseJSON?.message || '{{ __("An error occurred") }}');
                    }
                },
                complete: function() {
                    $submitBtn.prop('disabled', false).html(originalHtml);
                }
            });
        }

        $('#addCompanyForm').on('submit', function(e) {
            e.preventDefault();
            submitCompanyForm(this, "{{ route('admin.companies.store') }}", 'addCompanyModal', "{{ __('Company added successfully') }}");
        });

        $('#editCompanyForm').on('submit', function(e) {
            e.preventDefault();
            const id = $('#edit_Company_id').val();
            const url = "{{ route('admin.companies.update', ':id') }}".replace(':id', id);
            submitCompanyForm(this, url, 'editCompanyModal', "{{ __('Company updated successfully') }}");
        });
    });

    window.previewImage = function(input, previewId) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#' + previewId).attr('src', e.target.result);
            };
            reader.readAsDataURL(input.files[0]);
        }
    };

    window.updateCommissionBadge = function(prefix) {
        const type = $('#' + prefix + '_commission_type').val();
        $('#' + prefix + '_commission_unit').text(type === 'fixed' ? 'SAR' : '%');
    };

    window.resetForm = function() {
        const form = document.getElementById('addCompanyForm');
        if (form) form.reset();
        $('#logoPreviewAdd').attr('src', "{{ asset('images/demo/company-placeholder.jpg') }}");
        $('#add_phone_code').val('966').trigger('change');
        $('#add_commission_type').val('percentage').trigger('change');
        $('#add_commission_value').val('0.00');
        updateCommissionBadge('add');
    };

    window.viewCompany = function(id) {
        const url = "{{ route('admin.companies.show', ':id') }}".replace(':id', id);
        $.get(url, function(response) {
            if (response.success) {
                const company = response.Company;
                const html = `
                    <div class="row align-items-center">
                        <div class="col-md-4 text-center mb-3 mb-md-0 border-end">
                            <img src="${response.logo_url}" class="img-fluid rounded-circle border border-4 border-white shadow-sm mb-3" style="width: 120px; height: 120px; object-fit: cover;">
                            <h5 class="mb-1 fw-bold">${company.name}</h5>
                            <p class="text-muted mb-0 small">${company.en_name || '---'}</p>
                        </div>
                        <div class="col-md-8">
                            <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-circle-info me-1"></i> {{ __('Contact & Info') }}</h6>
                            <table class="table table-borderless table-sm mb-3">
                                <tr><th class="text-muted" style="width: 35%;">{{ __('Email') }}</th><td class="fw-bold">${company.email}</td></tr>
                                <tr><th class="text-muted">{{ __('Phone') }}</th><td class="fw-bold">${company.phone_code ? '+' + company.phone_code + ' ' : ''}${company.phone || '---'}</td></tr>
                                <tr><th class="text-muted">{{ __('Notes') }}</th><td><span class="text-muted small">${company.notes || '---'}</span></td></tr>
                                <tr><th class="text-muted">{{ __('Status') }}</th><td>${company.active ? '<span class="badge-v2 badge-success">{{ __("Active") }}</span>' : '<span class="badge-v2 badge-danger">{{ __("Inactive") }}</span>'}</td></tr>
                            </table>

                            <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-building-columns me-1"></i> {{ __('Bank Details') }}</h6>
                            <table class="table table-borderless table-sm mb-3">
                                <tr><th class="text-muted" style="width: 35%;">{{ __('Bank Name') }}</th><td class="fw-bold">${company.bank_name || '---'}</td></tr>
                                <tr><th class="text-muted">{{ __('Beneficiary Name') }}</th><td class="fw-bold">${company.beneficiary_name || '---'}</td></tr>
                                <tr><th class="text-muted">{{ __('Account Number') }}</th><td class="fw-bold">${company.account_number || '---'}</td></tr>
                                <tr><th class="text-muted">{{ __('IBAN') }}</th><td class="fw-bold">${company.iban_number || '---'}</td></tr>
                            </table>

                            <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-percent me-1"></i> {{ __('Commission Information') }}</h6>
                            <table class="table table-borderless table-sm mb-0">
                                <tr>
                                    <th class="text-muted" style="width: 35%;">{{ __('Commission Type') }}</th>
                                    <td class="fw-bold">${company.commission_type === 'fixed' ? '{{ __("Fixed Amount") }}' : '{{ __("Percentage") }}'}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted">{{ __('Commission Value') }}</th>
                                    <td class="fw-bold text-success">${company.commission_type === 'fixed' ? parseFloat(company.commission_value || 0).toFixed(2) + ' SAR' : parseFloat(company.commission_value || company.commission_rate || 0).toFixed(2) + ' %'}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                `;
                $('#viewCompanyBody').html(html);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('viewCompanyModal')).show();
            }
        }).fail(function() {
            Notify.error('{{ __("Failed to load company details") }}');
        });
    };

    window.editCompany = function(id) {
        const url = "{{ route('admin.companies.show', ':id') }}".replace(':id', id);
        $.get(url, function(response) {
            if (response.success) {
                const company = response.Company;
                $('#edit_Company_id').val(company.id);
                $('#edit_name').val(company.name);
                $('#edit_en_name').val(company.en_name);
                $('#edit_email').val(company.email);
                $('#edit_phone_code').val(company.phone_code || '').trigger('change');
                $('#edit_phone').val(company.phone);
                $('#edit_notes').val(company.notes);
                $('#edit_bank_name').val(company.bank_name);
                $('#edit_beneficiary_name').val(company.beneficiary_name);
                $('#edit_account_number').val(company.account_number);
                $('#edit_iban_number').val(company.iban_number);
                $('#edit_commission_type').val(company.commission_type || 'percentage').trigger('change');
                $('#edit_commission_value').val(company.commission_value !== null ? parseFloat(company.commission_value) : (company.commission_rate ? parseFloat(company.commission_rate) : 0));
                updateCommissionBadge('edit');
                $('#edit_active').prop('checked', !!company.active);
                $('#logoPreviewEdit').attr('src', response.logo_url || "{{ asset('images/demo/company-placeholder.jpg') }}");
                bootstrap.Modal.getOrCreateInstance(document.getElementById('editCompanyModal')).show();
            }
        }).fail(function() {
            Notify.error('{{ __("Failed to load company details") }}');
        });
    };

    window.togglecompanytatus = function(id) {
        const url = "{{ route('admin.companies.toggle-status', ':id') }}".replace(':id', id);
        Notify.confirm({
            title: '{{ __("Are you sure?") }}',
            text: '{{ __("Do you want to toggle this Company status?") }}',
            confirmButtonText: '{{ __("Yes, Change it!") }}'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(url, { _token: '{{ csrf_token() }}' }, function(response) {
                    if (response.success) {
                        companiesTable.reload();
                        Notify.success(response.message || '{{ __("Status updated successfully") }}');
                    }
                }).fail(function() {
                    Notify.error('{{ __("Failed to update status") }}');
                });
            }
        });
    };

    window.deletecompanie = function(id) {
        const url = "{{ route('admin.companies.destroy', ':id') }}".replace(':id', id);
        Notify.confirm({
            title: '{{ __("Delete Account?") }}',
            text: '{{ __("This action cannot be undone!") }}',
            confirmButtonText: '{{ __("Yes, delete it!") }}'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    method: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(response) {
                        if (response.success) {
                            companiesTable.reload();
                            Notify.success(response.message || '{{ __("Company deleted successfully") }}');
                        }
                    },
                    error: function(xhr) {
                        Notify.error(xhr.responseJSON?.message || '{{ __("Failed to delete company") }}');
                    }
                });
            }
        });
    };

    $(document).on('click', '.company-v2-translate-btn', function () {
        const $btn = $(this);
        const $source = $($btn.data('source'));
        const $target = $($btn.data('target'));
        const targetLang = $btn.data('dir');
        const text = ($source.val() || '').trim();

        if (!text) {
            if (typeof Notify !== 'undefined' && Notify.warning) {
                Notify.warning(targetLang === 'en' ? 'يرجى كتابة نص للترجمة أولاً' : 'Please type text to translate first');
            }
            return;
        }

        const originalHtml = $btn.html();
        $btn.prop('disabled', true)
            .html('<i class="fa-solid fa-spinner fa-spin"></i><span>{{ __("جاري الترجمة") }}</span>');

        $.ajax({
            url: '{{ route("admin.translate") }}',
            type: 'POST',
            data: {
                text: text,
                target: targetLang,
                _token: '{{ csrf_token() }}'
            },
            success: function (response) {
                if (response.success) {
                    $target.val(response.translated).trigger('change');
                    $btn.addClass('is-success')
                        .html('<i class="fa-solid fa-check"></i><span>{{ __("تمت الترجمة") }}</span>');
                    setTimeout(function () {
                        $btn.removeClass('is-success').html(originalHtml);
                    }, 2000);
                    if (typeof Notify !== 'undefined' && Notify.success) {
                        Notify.success(targetLang === 'en' ? 'تمت الترجمة بنجاح' : 'Translated successfully');
                    }
                } else if (typeof Notify !== 'undefined' && Notify.error) {
                    Notify.error(response.message || 'Translation failed');
                }
            },
            error: function () {
                if (typeof Notify !== 'undefined' && Notify.error) {
                    Notify.error('Translation service error');
                }
            },
            complete: function () {
                $btn.prop('disabled', false);
                if (!$btn.hasClass('is-success')) {
                    $btn.html(originalHtml);
                }
            }
        });
    });
</script>
<style>
    .company-v2-translate-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border: none;
        border-radius: 20px;
        background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        color: #fff;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.2s ease;
        box-shadow: 0 1px 4px rgba(99, 102, 241, 0.25);
    }
    .company-v2-translate-btn:hover {
        background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
        transform: translateY(-1px);
    }
    .company-v2-translate-btn.is-success {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    }
    .company-v2-translate-btn:disabled {
        opacity: 0.75;
        cursor: wait;
    }
</style>
@endpush
