@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'إدارة المشتركين والعملاء' : 'Subscribers & Customers')

@section('content')
@php
    $totalSubscribers = \App\Models\User::where('user_type', \App\Models\User::TYPE_CUSTOMER)->count();
    $activeSubscribers = \App\Models\User::where('user_type', \App\Models\User::TYPE_CUSTOMER)->where('status', 'active')->count();
    $verifiedSubscribers = \App\Models\User::where('user_type', \App\Models\User::TYPE_CUSTOMER)->where(function($q) {
        $q->whereNotNull('email_verified_at')->orWhereNotNull('phone_verified_at');
    })->count();
    $newThisMonth = \App\Models\User::where('user_type', \App\Models\User::TYPE_CUSTOMER)->whereMonth('created_at', now()->month)->count();
    $countriesList = $countries ?? \App\Helpers\CountryHelper::getAllCountries();
@endphp

<div class="container-fluid p-0">
    <!-- Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">
                <i class="fa-solid fa-users text-primary me-2"></i> {{ app()->getLocale() == 'ar' ? 'المشتركون والعملاء' : 'Subscribers & Customers' }}
            </h1>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0;">
                {{ app()->getLocale() == 'ar' ? 'متابعة حسابات العملاء المسجلين، التحقق من الحسابات، وإدارة الملفات الشخصية.' : 'View member accounts, contact credentials, and verified statuses.' }}
            </p>
        </div>

        <div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSubscriberModal" style="background: var(--primary); border: none; font-weight: 700;">
                <i class="fa-solid fa-user-plus me-1"></i> {{ app()->getLocale() == 'ar' ? 'إضافة مشترك جديد' : 'Add New Subscriber' }}
            </button>
        </div>
    </div>

    <!-- KPI Stats -->
    <div class="stat-grid mb-4">
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ app()->getLocale() == 'ar' ? 'إجمالي العملاء' : 'Total Customers' }}</div>
                <div class="stat-value">{{ number_format($totalSubscribers) }}</div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-users"></i> {{ app()->getLocale() == 'ar' ? 'كل المشتركين' : 'All users' }}</div>
            </div>
            <div class="stat-icon icon-primary">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ app()->getLocale() == 'ar' ? 'حسابات نشطة' : 'Active Accounts' }}</div>
                <div class="stat-value text-success">{{ number_format($activeSubscribers) }}</div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-circle-check"></i> {{ app()->getLocale() == 'ar' ? 'نشط' : 'Active' }}</div>
            </div>
            <div class="stat-icon icon-success">
                <i class="fa-solid fa-user-check"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ app()->getLocale() == 'ar' ? 'تم توثيق الحساب' : 'Verified' }}</div>
                <div class="stat-value text-primary">{{ number_format($verifiedSubscribers) }}</div>
                <div class="stat-trend"><i class="fa-solid fa-shield-halved"></i> {{ app()->getLocale() == 'ar' ? 'موثق' : 'Verified' }}</div>
            </div>
            <div class="stat-icon icon-info">
                <i class="fa-solid fa-certificate"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ app()->getLocale() == 'ar' ? 'مشتركون هذا الشهر' : 'New This Month' }}</div>
                <div class="stat-value text-warning">{{ number_format($newThisMonth) }}</div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-user-plus"></i> {{ app()->getLocale() == 'ar' ? 'جديد' : 'New' }}</div>
            </div>
            <div class="stat-icon icon-warning">
                <i class="fa-solid fa-user-plus"></i>
            </div>
        </div>
    </div>

    <!-- Filter Card (Separated & Non-Overlapping) -->
    <div class="v2-filter-card mb-4">
        <div class="v2-filter-grid">
            <div>
                <label class="form-label">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> {{ app()->getLocale() == 'ar' ? 'بحث عن مشترك' : 'Search Subscriber' }}
                </label>
                <input type="text" id="custom-search" class="form-control" placeholder="{{ app()->getLocale() == 'ar' ? 'الاسم، البريد أو رقم الهاتف...' : 'Name, email or phone...' }}">
            </div>

            <div>
                <label class="form-label">
                    <i class="fa-solid fa-toggle-on me-1"></i> {{ app()->getLocale() == 'ar' ? 'حالة الحساب' : 'Account Status' }}
                </label>
                <select id="filter-status" class="select2 form-select" data-placeholder="{{ app()->getLocale() == 'ar' ? 'جميع الحالات' : 'All Statuses' }}">
                    <option value="">{{ app()->getLocale() == 'ar' ? 'جميع الحالات' : 'All Statuses' }}</option>
                    <option value="active">{{ app()->getLocale() == 'ar' ? 'نشط (Active)' : 'Active' }}</option>
                    <option value="inactive">{{ app()->getLocale() == 'ar' ? 'غير نشط (Inactive)' : 'Inactive' }}</option>
                </select>
            </div>

            <div>
                <label class="form-label">
                    <i class="fa-solid fa-shield-halved me-1"></i> {{ app()->getLocale() == 'ar' ? 'حالة التوثيق' : 'Verification' }}
                </label>
                <select id="filter-verification" class="select2 form-select" data-placeholder="{{ app()->getLocale() == 'ar' ? 'جميع الحالات' : 'All Verification' }}">
                    <option value="">{{ app()->getLocale() == 'ar' ? 'الكل' : 'All' }}</option>
                    <option value="verified">{{ app()->getLocale() == 'ar' ? 'موثق' : 'Verified' }}</option>
                    <option value="unverified">{{ app()->getLocale() == 'ar' ? 'غير موثق' : 'Unverified' }}</option>
                </select>
            </div>

            <div style="display: flex; gap: 0.5rem;">
                <button type="button" class="btn btn-primary w-100" id="applySubscriberFilter" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700; height: 38px;">
                    <i class="fa-solid fa-filter me-1"></i> {{ app()->getLocale() == 'ar' ? 'تطبيق' : 'Apply' }}
                </button>
                <button type="button" class="btn btn-icon" id="resetSubscriberFilter" title="{{ app()->getLocale() == 'ar' ? 'إعادة ضبط' : 'Reset' }}" style="height: 38px; width: 38px; flex-shrink: 0;">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Subscribers Table Card -->
    <div class="admin-card p-0 mb-4" style="overflow: hidden;">
        <div class="card-header-flex p-3 m-0" style="background: var(--bg-card); border-bottom: 1px solid var(--border-color);">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-list-check text-primary me-2"></i> {{ app()->getLocale() == 'ar' ? 'سجل المشتركين والعملاء المسجلين' : 'Registered Customers List' }}
                </div>
            </div>
            <div class="v2-header-tools">
                <button class="btn btn-sm btn-icon" id="refreshSubscribersBtn" title="{{ app()->getLocale() == 'ar' ? 'تحديث الجدول' : 'Refresh' }}" style="height: 34px; width: 34px;">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </button>
            </div>
        </div>

        <div class="v2-table-responsive">
            <table id="subscribers-table" class="v2-table w-full">
                <thead>
                    <tr>
                        <th class="w-14">{{ app()->getLocale() == 'ar' ? 'الصورة' : 'Photo' }}</th>
                        <th data-sort="info">{{ app()->getLocale() == 'ar' ? 'بيانات العميل' : 'User Info' }}</th>
                        <th data-sort="phone">{{ app()->getLocale() == 'ar' ? 'رقم الهاتف' : 'Phone' }}</th>
                        <th data-sort="status">{{ app()->getLocale() == 'ar' ? 'الحالة' : 'Status' }}</th>
                        <th data-sort="verified">{{ app()->getLocale() == 'ar' ? 'التوثيق' : 'Verification' }}</th>
                        <th style="text-align: center; width: 130px;">{{ app()->getLocale() == 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- ==================== MODALS ==================== -->

<!-- 1. Add Subscriber Modal -->
<div class="modal fade" id="addSubscriberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
            <div class="modal-header border-bottom p-4">
                <div>
                    <h5 class="modal-title font-bold mb-1" style="color: var(--text-main);">
                        <i class="fa-solid fa-user-plus text-primary me-2"></i>{{ app()->getLocale() == 'ar' ? 'إضافة مشترك جديد' : 'Add New Subscriber' }}
                    </h5>
                    <p class="text-muted text-xs mb-0">{{ app()->getLocale() == 'ar' ? 'إنشاء حساب عميل جديد بالبيانات الأساسية وتعيين كلمة المرور.' : 'Create a new customer profile with personalized information.' }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addSubscriberForm">
                @csrf
                <input type="hidden" name="user_type" value="customer">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'الاسم الأول' : 'First Name' }} <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" class="form-control" required placeholder="{{ app()->getLocale() == 'ar' ? 'أدخل الاسم الأول' : 'Enter first name' }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'الاسم الأخير' : 'Last Name' }} <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" class="form-control" required placeholder="{{ app()->getLocale() == 'ar' ? 'أدخل الاسم الأخير' : 'Enter last name' }}">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'البريد الإلكتروني' : 'Email Address' }} <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required placeholder="{{ app()->getLocale() == 'ar' ? 'name@example.com' : 'Enter email address' }}">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'مفتاح الدولة' : 'Dial Code' }} <span class="text-danger">*</span></label>
                            <select name="country_code" id="add_country_code" class="form-select select2-country" style="width: 100%;">
                                @foreach($countriesList as $c)
                                    <option value="{{ $c['dial_code'] }}" {{ $c['dial_code'] === '+966' ? 'selected' : '' }}>
                                        {{ $c['flag'] }} {{ $c['dial_code'] }} ({{ app()->getLocale() == 'ar' ? $c['name_ar'] : $c['name_en'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'رقم الهاتف' : 'Phone Number' }}</label>
                            <input type="text" name="phone" id="add_phone" class="form-control" placeholder="501234567" dir="ltr" style="text-align: left;">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'كلمة المرور' : 'Password' }} <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required minlength="8" placeholder="{{ app()->getLocale() == 'ar' ? '8 أحرف على الأقل' : 'Enter secure password' }}">
                        </div>
                        <div class="col-12 mt-3">
                            <div class="p-3 rounded-lg border d-flex align-items-center justify-content-between" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                <div>
                                    <h6 class="font-bold mb-0 text-sm" style="color: var(--text-main);">{{ app()->getLocale() == 'ar' ? 'حالة الحساب' : 'Account Status' }}</h6>
                                    <small class="text-muted text-xs">{{ app()->getLocale() == 'ar' ? 'تفعيل الحساب فور الإنشاء ليتمكن العميل من تسجيل الدخول.' : 'Activate this account immediately.' }}</small>
                                </div>
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="add_status" name="status" value="active" checked style="width: 44px; height: 22px; cursor: pointer;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top p-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ app()->getLocale() == 'ar' ? 'إلغاء' : 'Cancel' }}</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save me-1"></i> {{ app()->getLocale() == 'ar' ? 'حفظ المشترك' : 'Create Subscriber' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Edit Subscriber Modal -->
<div class="modal fade" id="editSubscriberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
            <div class="modal-header border-bottom p-4">
                <div>
                    <h5 class="modal-title font-bold mb-1" style="color: var(--text-main);">
                        <i class="fa-solid fa-user-pen text-primary me-2"></i>{{ app()->getLocale() == 'ar' ? 'تعديل بيانات المشترك' : 'Edit Subscriber' }}
                    </h5>
                    <p class="text-muted text-xs mb-0">{{ app()->getLocale() == 'ar' ? 'تحديث بيانات الحساب والبريد ورقم الهاتف وحالة التفعيل.' : 'Update subscriber credentials and account properties.' }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editSubscriberForm">
                @csrf
                @method('PUT')
                <input type="hidden" name="id" id="edit_subscriber_id">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'الاسم الأول' : 'First Name' }} <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'الاسم الأخير' : 'Last Name' }} <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'البريد الإلكتروني' : 'Email Address' }} <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'مفتاح الدولة' : 'Dial Code' }} <span class="text-danger">*</span></label>
                            <select name="country_code" id="edit_country_code" class="form-select select2-country" style="width: 100%;">
                                @foreach($countriesList as $c)
                                    <option value="{{ $c['dial_code'] }}">
                                        {{ $c['flag'] }} {{ $c['dial_code'] }} ({{ app()->getLocale() == 'ar' ? $c['name_ar'] : $c['name_en'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'رقم الهاتف' : 'Phone Number' }}</label>
                            <input type="text" name="phone" id="edit_phone" class="form-control" placeholder="501234567" dir="ltr" style="text-align: left;">
                        </div>
                        <div class="col-12 mt-3">
                            <div class="p-3 rounded-lg border d-flex align-items-center justify-content-between" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                <div>
                                    <h6 class="font-bold mb-0 text-sm" style="color: var(--text-main);">{{ app()->getLocale() == 'ar' ? 'حالة الحساب' : 'Account Status' }}</h6>
                                    <small class="text-muted text-xs">{{ app()->getLocale() == 'ar' ? 'تعطيل الحساب يمنع العميل من الدخول للنظام فوراً.' : 'Deactivating this account will revoke login access.' }}</small>
                                </div>
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="edit_status" name="status" value="active" style="width: 44px; height: 22px; cursor: pointer;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top p-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ app()->getLocale() == 'ar' ? 'إلغاء' : 'Cancel' }}</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save me-1"></i> {{ app()->getLocale() == 'ar' ? 'تحديث البيانات' : 'Update Changes' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
            <div class="modal-header border-bottom p-4">
                <div>
                    <h5 class="modal-title font-bold mb-1" style="color: var(--text-main);">
                        <i class="fa-solid fa-key text-warning me-2"></i>{{ app()->getLocale() == 'ar' ? 'إعادة تعيين كلمة المرور' : 'Reset Password' }}
                    </h5>
                    <p class="text-muted text-xs mb-0">{{ app()->getLocale() == 'ar' ? 'تعيين كلمة مرور جديدة وقوية للمشترك (8 أحرف على الأقل).' : 'Set a strong new password for this subscriber.' }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="resetPasswordForm">
                @csrf
                <input type="hidden" id="reset_user_id">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'كلمة المرور الجديدة' : 'New Password' }} <span class="text-danger">*</span></label>
                            <div class="position-relative">
                                <input type="password" name="password" id="reset_password" class="form-control" required minlength="8" placeholder="{{ app()->getLocale() == 'ar' ? 'أدخل كلمة المرور الجديدة' : 'Enter new password' }}">
                                <button type="button" class="btn btn-sm text-muted position-absolute top-50 end-0 translate-middle-y me-2 border-0 bg-transparent" onclick="togglePasswordVisibility('reset_password', this)">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'تأكيد كلمة المرور' : 'Confirm New Password' }} <span class="text-danger">*</span></label>
                            <div class="position-relative">
                                <input type="password" name="password_confirmation" id="reset_password_confirmation" class="form-control" required minlength="8" placeholder="{{ app()->getLocale() == 'ar' ? 'أعد إدخال كلمة المرور' : 'Confirm password' }}">
                                <button type="button" class="btn btn-sm text-muted position-absolute top-50 end-0 translate-middle-y me-2 border-0 bg-transparent" onclick="togglePasswordVisibility('reset_password_confirmation', this)">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top p-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ app()->getLocale() == 'ar' ? 'إلغاء' : 'Cancel' }}</button>
                    <button type="submit" class="btn btn-warning font-bold"><i class="fa-solid fa-lock me-1"></i> {{ app()->getLocale() == 'ar' ? 'تعيين كلمة المرور' : 'Reset Password' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 4. View Subscriber Modal -->
<div class="modal fade" id="viewSubscriberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
            <div class="modal-header border-bottom p-4">
                <div>
                    <h5 class="modal-title font-bold mb-1" style="color: var(--text-main);">
                        <i class="fa-solid fa-id-card text-primary me-2"></i>{{ app()->getLocale() == 'ar' ? 'بيانات المشترك' : 'Subscriber Details' }}
                    </h5>
                    <p class="text-muted text-xs mb-0">{{ app()->getLocale() == 'ar' ? 'عرض تفصيلي لملف العميل وسجل الحساب.' : 'Detailed profile view and account properties.' }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="viewSubscriberBody">
                <div class="text-center py-5">
                    <i class="fa-solid fa-circle-notch fa-spin fa-2x text-primary"></i>
                </div>
            </div>
            <div class="modal-footer border-top p-3 d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ app()->getLocale() == 'ar' ? 'إغلاق' : 'Close' }}</button>
                <a href="#" id="viewSubscriberActivityBtn" class="btn btn-primary" style="font-weight: 700; border-radius: var(--radius-md);">
                    <i class="fa-solid fa-receipt me-1"></i> {{ app()->getLocale() == 'ar' ? 'عرض سجل النشاط والحجوزات بالكامل' : 'Full Bookings & Activity' }}
                </a>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    let subscribersTable;

    document.addEventListener('DOMContentLoaded', function() {
        subscribersTable = new V2Table('#subscribers-table', {
            ajax: {
                url: "{{ route('admin.subscribers.data') }}",
                data: function() {
                    return {
                        status: $('#filter-status').val(),
                        verification: $('#filter-verification').val()
                    };
                }
            },
            searchInput: '#custom-search',
            perPage: 15,
            perPageOptions: [10, 25, 50, 100],
            defaultSort: { key: 'info', order: 'asc' },
            columns: [
                { data: 'photo', orderable: false, searchable: false },
                { data: 'info' },
                { data: 'phone' },
                { data: 'status' },
                { data: 'verified' },
                { 
                    data: 'actions', 
                    orderable: false, 
                    searchable: false, 
                    className: 'text-center',
                    render: function(data, row) {
                        if (!row || !row.id) return data || '';
                        const id = row.id;
                        const isAr = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';
                        const activityUrl = "{{ route('admin.users.activity', ':id') }}".replace(':id', id);
                        return `
                            <div class="v2-actions-inline" data-v2-compact="1" style="display: inline-flex; align-items: center; gap: 5px;">
                                <button type="button" class="v2-action-btn v2-action-btn-view" title="${isAr ? 'عرض التفاصيل' : 'View Details'}" onclick="viewSubscriber(${id})">
                                    <i class="fa-solid fa-eye text-info"></i>
                                </button>
                                <button type="button" class="v2-action-btn v2-action-btn-edit" title="${isAr ? 'تعديل البيانات' : 'Edit'}" onclick="editSubscriber(${id})">
                                    <i class="fa-solid fa-pen-to-square text-primary"></i>
                                </button>
                                <button type="button" class="v2-action-btn v2-action-btn-key" title="${isAr ? 'إعادة تعيين كلمة المرور' : 'Reset Password'}" onclick="resetSubscriberPassword(${id})">
                                    <i class="fa-solid fa-key text-warning"></i>
                                </button>
                                <a href="${activityUrl}" class="v2-action-btn v2-action-btn-activity" title="${isAr ? 'سجل النشاط والحجوزات' : 'Activity & Bookings'}" style="text-decoration: none;">
                                    <i class="fa-solid fa-chart-line text-secondary"></i>
                                </a>
                                <button type="button" class="v2-action-btn v2-action-btn-delete" title="${isAr ? 'حذف الحساب' : 'Delete'}" onclick="deleteSubscriber(${id})">
                                    <i class="fa-solid fa-trash text-danger"></i>
                                </button>
                            </div>
                        `;
                    }
                }
            ]
        });

        $('#applySubscriberFilter').on('click', function() {
            subscribersTable.reload(true);
            Notify.info('{{ app()->getLocale() == "ar" ? "تم تطبيق الفلترة" : "Filters applied" }}');
        });

        $('#resetSubscriberFilter').on('click', function() {
            $('#filter-status').val('').trigger('change');
            $('#filter-verification').val('').trigger('change');
            $('#custom-search').val('');
            subscribersTable.search('');
            subscribersTable.reload(true);
            Notify.success('{{ app()->getLocale() == "ar" ? "تمت إعادة ضبط الفلاتر" : "Filters reset" }}');
        });

        $('#refreshSubscribersBtn').on('click', function() {
            subscribersTable.reload();
            Notify.info('{{ app()->getLocale() == "ar" ? "تم تحديث البيانات" : "Data refreshed" }}');
        });

        // Initialize Select2 on country code dropdowns inside modals
        $('#add_country_code').select2({
            dropdownParent: $('#addSubscriberModal'),
            width: '100%'
        });

        $('#edit_country_code').select2({
            dropdownParent: $('#editSubscriberModal'),
            width: '100%'
        });

        $('#addSubscriberModal').on('shown.bs.modal', function () {
            $('#add_country_code').select2({
                dropdownParent: $('#addSubscriberModal'),
                width: '100%'
            });
        });

        $('#editSubscriberModal').on('shown.bs.modal', function () {
            $('#edit_country_code').select2({
                dropdownParent: $('#editSubscriberModal'),
                width: '100%'
            });
        });

        // 1. Add Subscriber Form
        $('#addSubscriberForm').on('submit', function(e) {
            e.preventDefault();
            let formData = $(this).serializeArray();
            let statusVal = $('#add_status').is(':checked') ? 'active' : 'inactive';
            formData = formData.filter(item => item.name !== 'status');
            formData.push({name: 'status', value: statusVal});

            $.ajax({
                url: "{{ route('admin.users.store') }}",
                type: "POST",
                data: $.param(formData),
                success: function(response) {
                    if (response.success) {
                        $('#addSubscriberModal').modal('hide');
                        $('#addSubscriberForm')[0].reset();
                        $('#add_country_code').val('+966').trigger('change');
                        $('#add_status').prop('checked', true);
                        subscribersTable.reload();
                        Notify.success(response.message || '{{ app()->getLocale() == "ar" ? "تم إضافة المشترك بنجاح" : "Subscriber added successfully" }}');
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        Object.values(xhr.responseJSON.errors).forEach(err => Notify.error(err[0]));
                    } else {
                        Notify.error('{{ __("Something went wrong") }}');
                    }
                }
            });
        });

        // 2. Edit Subscriber Form
        $('#editSubscriberForm').on('submit', function(e) {
            e.preventDefault();
            let formData = $(this).serializeArray();
            let statusVal = $('#edit_status').is(':checked') ? 'active' : 'inactive';
            formData = formData.filter(item => item.name !== 'status');
            formData.push({name: 'status', value: statusVal});

            const id = $('#edit_subscriber_id').val();
            const url = "{{ route('admin.users.update', ':id') }}".replace(':id', id);

            $.ajax({
                url: url,
                type: "POST",
                data: $.param(formData),
                success: function(response) {
                    if (response.success) {
                        $('#editSubscriberModal').modal('hide');
                        subscribersTable.reload();
                        Notify.success(response.message || '{{ app()->getLocale() == "ar" ? "تم تحديث بيانات المشترك" : "Subscriber updated successfully" }}');
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        Object.values(xhr.responseJSON.errors).forEach(err => Notify.error(err[0]));
                    } else {
                        Notify.error('{{ __("Something went wrong") }}');
                    }
                }
            });
        });

        // 3. Reset Password Form
        $('#resetPasswordForm').on('submit', function(e) {
            e.preventDefault();
            const id = $('#reset_user_id').val();
            const url = "{{ route('admin.users.reset-password', ':id') }}".replace(':id', id);

            $.ajax({
                url: url,
                type: "POST",
                data: $(this).serialize(),
                success: function(response) {
                    if (response.success) {
                        $('#resetPasswordModal').modal('hide');
                        $('#resetPasswordForm')[0].reset();
                        Notify.success(response.message || '{{ app()->getLocale() == "ar" ? "تم إعادة تعيين كلمة المرور بنجاح" : "Password reset successfully" }}');
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        Object.values(xhr.responseJSON.errors).forEach(err => Notify.error(err[0]));
                    } else {
                        Notify.error('{{ __("Something went wrong") }}');
                    }
                }
            });
        });
    });

    // Toggle Password Visibility
    function togglePasswordVisibility(fieldId, button) {
        const input = document.getElementById(fieldId);
        if (!input) return;
        const icon = button.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            if (icon) icon.className = 'fa-regular fa-eye-slash';
        } else {
            input.type = 'password';
            if (icon) icon.className = 'fa-regular fa-eye';
        }
    }

    // View Subscriber Details AJAX
    function viewSubscriber(id) {
        const url = "{{ route('admin.users.show', ':id') }}".replace(':id', id);
        $('#viewSubscriberBody').html('<div class="text-center py-5"><i class="fa-solid fa-circle-notch fa-spin fa-2x text-primary"></i></div>');
        $('#viewSubscriberModal').modal('show');

        $.get(url, function(response) {
            if (response.success) {
                const user = response.user;
                const stats = response.stats || {};
                const flights = stats.flights || { total: 0, completed: 0, failed: 0, pending: 0 };
                const hotels  = stats.hotels  || { total: 0, completed: 0, failed: 0, pending: 0 };
                const trips   = stats.trips   || { total: 0, completed: 0, failed: 0, pending: 0 };

                // Status and verification badges
                const statusBadge = user.status === 'active'
                    ? `<span class="badge-v2 badge-success"><i class="fa-solid fa-circle-check me-1"></i>{{ __("Active") }}</span>`
                    : `<span class="badge-v2 badge-danger"><i class="fa-solid fa-circle-xmark me-1"></i>{{ __("Inactive") }}</span>`;

                const verifyBadge = response.is_verified
                    ? `<span class="badge-v2 badge-success"><i class="fa-solid fa-shield-halved me-1"></i>{{ app()->getLocale() == "ar" ? "موثق" : "Verified" }}</span>`
                    : `<span class="badge-v2 badge-warning"><i class="fa-solid fa-shield-halved me-1"></i>{{ app()->getLocale() == "ar" ? "غير موثق" : "Unverified" }}</span>`;

                const phoneVal = `${user.country_code ? user.country_code + ' ' : ''}${user.phone || '---'}`;
                const locationVal = (user.city || user.country)
                    ? `${user.city || ''}${user.city && user.country ? ', ' : ''}${user.country || ''}`
                    : '---';

                if (response.activity_url) {
                    $('#viewSubscriberActivityBtn').attr('href', response.activity_url).show();
                } else {
                    $('#viewSubscriberActivityBtn').hide();
                }

                const totalSpentFormatted = Number(stats.total_spent || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                const html = `
                    <!-- Subscriber Header Info -->
                    <div class="text-center pb-3 mb-3 border-bottom" style="border-color: var(--border-light) !important;">
                        <div class="position-relative d-inline-block mb-2">
                            <img src="${response.photo_url || '/images/default-avatar.png'}" 
                                 class="rounded-circle border border-3 border-white shadow-sm" 
                                 style="width: 80px; height: 80px; object-fit: cover;" alt="">
                        </div>
                        <h4 class="fw-bold mb-1" style="color: var(--text-main); font-size: 1.25rem;">${user.first_name || ''} ${user.last_name || ''}</h4>
                        <p class="text-muted mb-2 small"><i class="fa-regular fa-envelope me-1"></i> ${user.email}</p>
                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                            ${statusBadge}
                            ${verifyBadge}
                            <span class="badge-v2 badge-primary">#${user.id}</span>
                        </div>
                    </div>

                    <!-- Summary Info Cards (Phone, Location, Joined, Spent) -->
                    <div class="row g-2 mb-4">
                        <div class="col-sm-6 col-md-3">
                            <div class="p-2 px-3 rounded-lg border h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                <small class="text-muted d-block fw-bold mb-1 text-xs">
                                    <i class="fa-solid fa-phone me-1 text-primary"></i> {{ __('Phone') }}
                                </small>
                                <span class="fw-bold text-sm" style="color: var(--text-main); font-family: monospace; direction: ltr; display: inline-block;">${phoneVal}</span>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="p-2 px-3 rounded-lg border h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                <small class="text-muted d-block fw-bold mb-1 text-xs">
                                    <i class="fa-solid fa-location-dot me-1 text-danger"></i> {{ __('Location') }}
                                </small>
                                <span class="fw-bold text-sm" style="color: var(--text-main);">${locationVal}</span>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="p-2 px-3 rounded-lg border h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                <small class="text-muted d-block fw-bold mb-1 text-xs">
                                    <i class="fa-solid fa-calendar me-1 text-info"></i> {{ __('Joined') }}
                                </small>
                                <span class="fw-bold text-sm" style="color: var(--text-main);">${response.created_at || '---'}</span>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="p-2 px-3 rounded-lg border h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                <small class="text-muted d-block fw-bold mb-1 text-xs">
                                    <i class="fa-solid fa-sack-dollar me-1 text-success"></i> {{ app()->getLocale() == 'ar' ? 'إجمالي الإنفاق' : 'Total Spent' }}
                                </small>
                                <span class="fw-bold text-sm text-success">${totalSpentFormatted} <small style="font-size: 0.7rem;">SAR</small></span>
                            </div>
                        </div>
                    </div>

                    <!-- Booking Stats Title -->
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h6 class="font-bold mb-0 text-sm" style="color: var(--text-main);">
                            <i class="fa-solid fa-chart-pie me-1 text-primary"></i> {{ app()->getLocale() == 'ar' ? 'إحصائيات حجوزات المشترك' : 'Bookings Overview' }}
                        </h6>
                        <span class="text-muted text-xs">
                            {{ app()->getLocale() == 'ar' ? 'إجمالي الحجوزات:' : 'Total bookings:' }} <strong>${stats.total_bookings || 0}</strong>
                        </span>
                    </div>

                    <!-- 3 Simple Service Stat Cards (Flights, Hotels, Tours) -->
                    <div class="row g-3">
                        <!-- Flight Bookings Card -->
                        <div class="col-md-4">
                            <div class="p-3 rounded-lg border h-100 position-relative overflow-hidden" style="background: var(--bg-card); border-color: rgba(var(--primary-rgb), 0.25) !important;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(var(--primary-rgb), 0.1); color: var(--primary);">
                                            <i class="fa-solid fa-plane" style="font-size: 0.85rem;"></i>
                                        </div>
                                        <span class="font-bold text-sm" style="color: var(--text-main);">
                                            {{ app()->getLocale() == 'ar' ? 'طيران' : 'Flights' }}
                                        </span>
                                    </div>
                                    <span class="badge bg-primary rounded-pill px-2" style="font-size: 0.75rem;">
                                        ${flights.total}
                                    </span>
                                </div>

                                <div class="pt-2 border-top" style="border-color: var(--border-light) !important;">
                                    <div class="d-flex justify-content-between align-items-center py-1 text-xs">
                                        <span class="text-success fw-bold">
                                            <i class="fa-solid fa-circle-check me-1"></i> {{ app()->getLocale() == 'ar' ? 'مؤكدة' : 'Confirmed' }}
                                        </span>
                                        <strong class="text-success">${flights.completed}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center py-1 text-xs">
                                        <span class="text-danger fw-bold">
                                            <i class="fa-solid fa-circle-xmark me-1"></i> {{ app()->getLocale() == 'ar' ? 'ملغية' : 'Cancelled' }}
                                        </span>
                                        <strong class="text-danger">${flights.failed}</strong>
                                    </div>
                                    ${flights.pending > 0 ? `
                                    <div class="d-flex justify-content-between align-items-center py-1 text-xs">
                                        <span class="text-warning fw-bold">
                                            <i class="fa-solid fa-clock me-1"></i> {{ app()->getLocale() == 'ar' ? 'معلقة' : 'Pending' }}
                                        </span>
                                        <strong class="text-warning">${flights.pending}</strong>
                                    </div>` : ''}
                                </div>
                            </div>
                        </div>

                        <!-- Hotel Bookings Card -->
                        <div class="col-md-4">
                            <div class="p-3 rounded-lg border h-100 position-relative overflow-hidden" style="background: var(--bg-card); border-color: rgba(16, 185, 129, 0.25) !important;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(16, 185, 129, 0.1); color: #10b981;">
                                            <i class="fa-solid fa-hotel" style="font-size: 0.85rem;"></i>
                                        </div>
                                        <span class="font-bold text-sm" style="color: var(--text-main);">
                                            {{ app()->getLocale() == 'ar' ? 'فنادق' : 'Hotels' }}
                                        </span>
                                    </div>
                                    <span class="badge bg-success rounded-pill px-2" style="font-size: 0.75rem;">
                                        ${hotels.total}
                                    </span>
                                </div>

                                <div class="pt-2 border-top" style="border-color: var(--border-light) !important;">
                                    <div class="d-flex justify-content-between align-items-center py-1 text-xs">
                                        <span class="text-success fw-bold">
                                            <i class="fa-solid fa-circle-check me-1"></i> {{ app()->getLocale() == 'ar' ? 'مؤكدة' : 'Confirmed' }}
                                        </span>
                                        <strong class="text-success">${hotels.completed}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center py-1 text-xs">
                                        <span class="text-danger fw-bold">
                                            <i class="fa-solid fa-circle-xmark me-1"></i> {{ app()->getLocale() == 'ar' ? 'ملغية' : 'Cancelled' }}
                                        </span>
                                        <strong class="text-danger">${hotels.failed}</strong>
                                    </div>
                                    ${hotels.pending > 0 ? `
                                    <div class="d-flex justify-content-between align-items-center py-1 text-xs">
                                        <span class="text-warning fw-bold">
                                            <i class="fa-solid fa-clock me-1"></i> {{ app()->getLocale() == 'ar' ? 'معلقة' : 'Pending' }}
                                        </span>
                                        <strong class="text-warning">${hotels.pending}</strong>
                                    </div>` : ''}
                                </div>
                            </div>
                        </div>

                        <!-- Tour Packages Card -->
                        <div class="col-md-4">
                            <div class="p-3 rounded-lg border h-100 position-relative overflow-hidden" style="background: var(--bg-card); border-color: rgba(245, 158, 11, 0.25) !important;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                                            <i class="fa-solid fa-suitcase" style="font-size: 0.85rem;"></i>
                                        </div>
                                        <span class="font-bold text-sm" style="color: var(--text-main);">
                                            {{ app()->getLocale() == 'ar' ? 'باقات ورحلات' : 'Tour Packages' }}
                                        </span>
                                    </div>
                                    <span class="badge bg-warning text-dark rounded-pill px-2" style="font-size: 0.75rem;">
                                        ${trips.total}
                                    </span>
                                </div>

                                <div class="pt-2 border-top" style="border-color: var(--border-light) !important;">
                                    <div class="d-flex justify-content-between align-items-center py-1 text-xs">
                                        <span class="text-success fw-bold">
                                            <i class="fa-solid fa-circle-check me-1"></i> {{ app()->getLocale() == 'ar' ? 'مؤكدة' : 'Confirmed' }}
                                        </span>
                                        <strong class="text-success">${trips.completed}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center py-1 text-xs">
                                        <span class="text-danger fw-bold">
                                            <i class="fa-solid fa-circle-xmark me-1"></i> {{ app()->getLocale() == 'ar' ? 'ملغية' : 'Cancelled' }}
                                        </span>
                                        <strong class="text-danger">${trips.failed}</strong>
                                    </div>
                                    ${trips.pending > 0 ? `
                                    <div class="d-flex justify-content-between align-items-center py-1 text-xs">
                                        <span class="text-warning fw-bold">
                                            <i class="fa-solid fa-clock me-1"></i> {{ app()->getLocale() == 'ar' ? 'معلقة' : 'Pending' }}
                                        </span>
                                        <strong class="text-warning">${trips.pending}</strong>
                                    </div>` : ''}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                $('#viewSubscriberBody').html(html);
            }
        }).fail(function() {
            $('#viewSubscriberBody').html('<div class="alert alert-danger">{{ __("Something went wrong") }}</div>');
        });
    }

    // Edit Subscriber Details AJAX
    function editSubscriber(id) {
        const url = "{{ route('admin.users.show', ':id') }}".replace(':id', id);
        $.get(url, function(response) {
            if (response.success) {
                const user = response.user;
                $('#edit_subscriber_id').val(user.id);
                $('#edit_first_name').val(user.first_name);
                $('#edit_last_name').val(user.last_name);
                $('#edit_email').val(user.email);

                // Set country code in Select2 (standardized e.g. +966)
                let cCode = response.clean_country_code || user.country_code || '+966';
                if (!cCode.startsWith('+')) cCode = '+' + cCode;
                $('#edit_country_code').val(cCode).trigger('change');

                // Set clean phone (without merged country code)
                let cleanPhone = response.clean_phone || user.phone || '';
                let dialDigits = cCode.replace(/\D/g, '');
                let phoneDigits = cleanPhone.replace(/\D/g, '');
                if (dialDigits && phoneDigits.startsWith(dialDigits)) {
                    phoneDigits = phoneDigits.substring(dialDigits.length);
                }
                phoneDigits = phoneDigits.replace(/^0+/, ''); // strip leading zero
                $('#edit_phone').val(phoneDigits || cleanPhone);

                $('#edit_status').prop('checked', user.status === 'active');
                $('#editSubscriberModal').modal('show');
            }
        }).fail(function() {
            Notify.error('{{ __("Something went wrong") }}');
        });
    }

    // Toggle Subscriber Status
    function toggleSubscriberStatus(id) {
        Swal.fire({
            title: '{{ __("Are you sure?") }}',
            text: '{{ __("Do you want to toggle this subscriber status?") }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4f46e5',
            cancelButtonColor: '#64748b',
            confirmButtonText: '{{ __("Yes, Change it!") }}',
            cancelButtonText: '{{ __("Cancel") }}'
        }).then((result) => {
            if (result.isConfirmed) {
                const url = "{{ route('admin.users.toggle-status', ':id') }}".replace(':id', id);
                $.post(url, { _token: "{{ csrf_token() }}" }, function(response) {
                    if (response.success) {
                        subscribersTable.reload();
                        Notify.success(response.message || '{{ app()->getLocale() == "ar" ? "تم تغيير الحالة بنجاح" : "Status changed successfully" }}');
                    }
                }).fail(function() {
                    Notify.error('{{ __("Something went wrong") }}');
                });
            }
        });
    }

    // Reset Password Trigger
    function resetSubscriberPassword(id) {
        $('#reset_user_id').val(id);
        $('#resetPasswordForm')[0].reset();
        $('#resetPasswordModal').modal('show');
    }

    // Toggle Subscriber Verification
    function verifySubscriber(id) {
        const url = "{{ route('admin.users.verify', ':id') }}".replace(':id', id);
        $.post(url, { _token: "{{ csrf_token() }}" }, function(response) {
            if (response.success) {
                subscribersTable.reload();
                Notify.success(response.message || '{{ app()->getLocale() == "ar" ? "تم تحديث حالة التوثيق بنجاح" : "Verification updated successfully" }}');
            }
        }).fail(function() {
            Notify.error('{{ __("Something went wrong") }}');
        });
    }

    // Delete Subscriber
    function deleteSubscriber(id) {
        Swal.fire({
            title: '{{ __("Delete Subscriber?") }}',
            text: '{{ __("This action cannot be undone!") }}',
            icon: 'warning',
            input: false,
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: '{{ __("Yes, delete it!") }}',
            cancelButtonText: '{{ __("Cancel") }}'
        }).then((result) => {
            if (result.isConfirmed) {
                const url = "{{ route('admin.users.destroy', ':id') }}".replace(':id', id);
                $.ajax({
                    url: url,
                    type: "DELETE",
                    data: { _token: "{{ csrf_token() }}" },
                    success: function(response) {
                        if (response.success) {
                            subscribersTable.reload();
                            Notify.success(response.message || '{{ app()->getLocale() == "ar" ? "تم حذف المشترك بنجاح" : "Subscriber deleted successfully" }}');
                        }
                    },
                    error: function() {
                        Notify.error('{{ __("Something went wrong") }}');
                    }
                });
            }
        });
    }

    // Global function aliases for seamless compatibility
    window.viewSubscriber = viewSubscriber;
    window.editSubscriber = editSubscriber;
    window.resetSubscriberPassword = resetSubscriberPassword;
    window.verifySubscriber = verifySubscriber;
    window.deleteSubscriber = deleteSubscriber;
    window.toggleSubscriberStatus = toggleSubscriberStatus;

    window.viewUser = viewSubscriber;
    window.editUser = editSubscriber;
    window.resetUserPassword = resetSubscriberPassword;
    window.verifyUser = verifySubscriber;
    window.deleteUser = deleteSubscriber;
    window.toggleUserStatus = toggleSubscriberStatus;
</script>
@endpush
