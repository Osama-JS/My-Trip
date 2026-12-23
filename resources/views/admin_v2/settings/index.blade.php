@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'إعدادات المنصة العامة' : 'Platform Settings')

@section('content')
<div class="container-fluid p-0">
    <!-- Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">
                <i class="fa-solid fa-sliders text-primary me-2"></i> {{ app()->getLocale() == 'ar' ? 'إعدادات المنصة والنظام' : 'Platform & System Settings' }}
            </h1>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0;">
                {{ app()->getLocale() == 'ar' ? 'إدارة الهوية البصرية، بيانات الاتصال، بوابات الدفع، وهوامش الأرباح.' : 'Configure general identity, gateways, markups, and system preferences.' }}
            </p>
        </div>
        <div>
            <button type="submit" form="settings-form" class="btn btn-primary" style="background: var(--primary); border: none; font-weight: 700;">
                <i class="fa-solid fa-save me-1"></i>
                <span>{{ app()->getLocale() == 'ar' ? 'حفظ كافة التغييرات' : 'Save All Changes' }}</span>
            </button>
        </div>
    </div>

    <!-- Main Settings Form & Card -->
    @if ($errors->any())
        <div class="alert alert-danger mb-4" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="settings-form" action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        
        <div class="admin-card p-0 mb-4" style="overflow: hidden;">
            <!-- Nav Tabs Header -->
            <div class="border-bottom p-2 px-3 overflow-x-auto" style="background: var(--bg-card); border-color: var(--border-light) !important;">
                <ul class="nav nav-pills border-0 flex-nowrap gap-2" id="settingsTab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active px-3 py-2 font-bold text-sm" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">
                            <i class="fa-solid fa-gear me-1"></i> {{ app()->getLocale() == 'ar' ? 'الإعدادات العامة' : 'General' }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link px-3 py-2 font-bold text-sm" data-bs-toggle="tab" data-bs-target="#media" type="button" role="tab">
                            <i class="fa-solid fa-image me-1"></i> {{ app()->getLocale() == 'ar' ? 'الشعار والهوية' : 'Logo & Assets' }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link px-3 py-2 font-bold text-sm" data-bs-toggle="tab" data-bs-target="#contact" type="button" role="tab">
                            <i class="fa-solid fa-address-book me-1"></i> {{ app()->getLocale() == 'ar' ? 'الاتصال والتواصل' : 'Contact & Social' }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link px-3 py-2 font-bold text-sm" data-bs-toggle="tab" data-bs-target="#app-settings" type="button" role="tab">
                            <i class="fa-solid fa-mobile-screen-button me-1"></i> {{ app()->getLocale() == 'ar' ? 'تطبيقات الجوال' : 'Mobile Apps' }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link px-3 py-2 font-bold text-sm" data-bs-toggle="tab" data-bs-target="#pricing" type="button" role="tab">
                            <i class="fa-solid fa-percent me-1"></i> {{ app()->getLocale() == 'ar' ? 'هوامش الربح والأسعار' : 'Markups & Pricing' }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link px-3 py-2 font-bold text-sm" data-bs-toggle="tab" data-bs-target="#ai-settings" type="button" role="tab">
                            <i class="fa-solid fa-brain me-1"></i> {{ app()->getLocale() == 'ar' ? 'الذكاء الاصطناعي وOCR' : 'AI & OCR' }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link px-3 py-2 font-bold text-sm" data-bs-toggle="tab" data-bs-target="#payments" type="button" role="tab">
                            <i class="fa-solid fa-credit-card me-1"></i> {{ app()->getLocale() == 'ar' ? 'بوابات الدفع' : 'Payment Gateways' }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link px-3 py-2 font-bold text-sm" data-bs-toggle="tab" data-bs-target="#travelopro" type="button" role="tab">
                            <i class="fa-solid fa-plane-departure me-1"></i> {{ app()->getLocale() == 'ar' ? 'الربط مع Travelopro' : 'Travelopro API' }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link px-3 py-2 font-bold text-sm" data-bs-toggle="tab" data-bs-target="#email-whitelist" type="button" role="tab">
                            <i class="fa-solid fa-shield-halved me-1"></i> {{ __('Email Whitelist') }}
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link px-3 py-2 font-bold text-sm" data-bs-toggle="tab" data-bs-target="#about-us" type="button" role="tab">
                            <i class="fa-solid fa-circle-info me-1"></i> {{ app()->getLocale() == 'ar' ? 'محتوى من نحن' : 'About Us' }}
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Tab Contents -->
            <div class="p-4">
                <div class="tab-content" id="settingsTabContent">
                    <!-- 1. General Settings -->
                    <div class="tab-pane fade show active" id="general" role="tabpanel">
                        <div class="mb-4">
                            <h6 class="font-bold text-xs text-uppercase text-primary mb-3">
                                <i class="fa-solid fa-building me-1"></i> {{ app()->getLocale() == 'ar' ? 'اسم الموقع والوصف العام' : 'Platform Brand & Names' }}
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'اسم الموقع (بالإنكليزية)' : 'Site Name (English)' }}</label>
                                    <input type="text" class="form-control" name="site_name_en" value="{{ \App\Models\Setting::get('site_name_en') }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'اسم الموقع (بالعربية)' : 'Site Name (Arabic)' }}</label>
                                    <input type="text" class="form-control" name="site_name_ar" value="{{ \App\Models\Setting::get('site_name_ar') }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'وصف الموقع (بالإنكليزية)' : 'Site Description (English)' }}</label>
                                    <textarea class="form-control" name="site_description_en" rows="3">{{ \App\Models\Setting::get('site_description_en') }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'وصف الموقع (بالعربية)' : 'Site Description (Arabic)' }}</label>
                                    <textarea class="form-control" name="site_description_ar" rows="3">{{ \App\Models\Setting::get('site_description_ar') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <hr style="border-color: var(--border-light) !important;">

                        <div class="mt-4">
                            <h6 class="font-bold text-xs text-uppercase text-primary mb-3">
                                <i class="fa-solid fa-server me-1"></i> {{ app()->getLocale() == 'ar' ? 'حالة النظام وخيارات التوثيق' : 'System Status & Auth' }}
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'وسيلة إرسال رمز التحقق OTP' : 'OTP Delivery Method' }}</label>
                                    <select name="otp_method" class="form-select select2-init">
                                        <option value="whatsapp" {{ \App\Models\Setting::get('otp_method', 'whatsapp') == 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                                        <option value="email" {{ \App\Models\Setting::get('otp_method') == 'email' ? 'selected' : '' }}>Email</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'طريقة عرض خريطة المقاعد' : 'Seat Map Experience' }}</label>
                                    <select name="visual_seat_map" class="form-select select2-init">
                                        <option value="1" {{ \App\Models\Setting::get('visual_seat_map', '1') == '1' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'خريطة تفاعلية مرئية (Visual)' : 'Visual Seat Map' }}</option>
                                        <option value="0" {{ \App\Models\Setting::get('visual_seat_map', '1') == '0' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'قائمة قياسية (Standard List)' : 'Standard List' }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'وضع الصيانة' : 'Maintenance Mode' }}</label>
                                    <select name="maintenance_mode" class="form-select select2-init">
                                        <option value="0" {{ \App\Models\Setting::get('maintenance_mode') == '0' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'متاح للجميع (Operational)' : 'Live (Operational)' }}</option>
                                        <option value="1" {{ \App\Models\Setting::get('maintenance_mode') == '1' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'تحت الصيانة (Maintenance)' : 'Under Maintenance' }}</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Booking Operations Security Lock -->
                            @php
                                $opsLocked = \App\Models\Setting::get('booking_operations_lock', '0') === '1';
                            @endphp
                            <div class="mt-4 p-4 rounded-xl border" style="background: {{ $opsLocked ? 'rgba(239, 68, 68, 0.06)' : 'var(--bg-input)' }}; border-color: {{ $opsLocked ? 'rgba(239, 68, 68, 0.35)' : 'var(--border-light)' }} !important;">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                    <div>
                                        <h6 class="font-bold mb-1" style="color: var(--text-main);">
                                            <i class="fa-solid fa-shield-halved {{ $opsLocked ? 'text-danger' : 'text-primary' }} me-1"></i>
                                            {{ app()->getLocale() == 'ar' ? 'قفل أمان العمليات (البحث والحجز والدفع)' : 'Operations Security Lock (Search, Booking & Payment)' }}
                                        </h6>
                                        <small class="text-muted text-xs d-block">
                                            {{ app()->getLocale() == 'ar'
                                                ? 'يُطبّق على الجميع فوراً: يوقف البحث والحجز والدفع للطيران والفنادق والبكجات، بينما تظل لوحات التحكم وصفحات الزوار والإلغاءات واستكمال المدفوعات الجارية متاحة.'
                                                : 'Applies to everyone immediately: pauses search, booking, and new payments for flights, hotels, and packages while keeping dashboards, visitor pages, cancellations, and in-flight payment verifications open.' }}
                                        </small>
                                    </div>
                                    <span class="badge-v2 {{ $opsLocked ? 'badge-danger' : 'badge-success' }}">
                                        <i class="fa-solid {{ $opsLocked ? 'fa-lock' : 'fa-lock-open' }}"></i>
                                        {{ $opsLocked
                                            ? (app()->getLocale() == 'ar' ? 'القفل مفعّل' : 'Lock Active')
                                            : (app()->getLocale() == 'ar' ? 'العمليات مفتوحة' : 'Operations Open') }}
                                    </span>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'حالة قفل الأمان' : 'Security Lock Status' }}</label>
                                        <select name="booking_operations_lock" class="form-select select2-init">
                                            <option value="0" {{ !$opsLocked ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'مفتوح (تشغيل البحث والحجز والدفع)' : 'Unlocked (Allow Operations)' }}</option>
                                            <option value="1" {{ $opsLocked ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'مقفل (إيقاف فوري للبحث والحجز والدفع)' : 'Locked (Pause Operations Immediately)' }}</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'رسالة الصيانة (بالعربية)' : 'Maintenance Message (Arabic)' }}</label>
                                        <textarea name="booking_operations_lock_message_ar" class="form-control text-xs" rows="2" placeholder="{{ \App\Http\Middleware\CheckBookingOperationsLock::DEFAULT_MESSAGE_AR }}">{{ \App\Models\Setting::get('booking_operations_lock_message_ar', \App\Http\Middleware\CheckBookingOperationsLock::DEFAULT_MESSAGE_AR) }}</textarea>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'رسالة الصيانة (بالإنجليزية)' : 'Maintenance Message (English)' }}</label>
                                        <textarea name="booking_operations_lock_message_en" class="form-control text-xs" rows="2" placeholder="{{ \App\Http\Middleware\CheckBookingOperationsLock::DEFAULT_MESSAGE_EN }}">{{ \App\Models\Setting::get('booking_operations_lock_message_en', \App\Http\Middleware\CheckBookingOperationsLock::DEFAULT_MESSAGE_EN) }}</textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Dev Mode Banner, Auth Coming Soon & Brand Color -->
                            <div class="mt-4 p-4 rounded-xl border" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                <h6 class="font-bold text-xs text-uppercase text-primary mb-3">
                                    <i class="fa-solid fa-bullhorn me-1"></i> {{ app()->getLocale() == 'ar' ? 'شريط وضع التطوير' : 'Development Banner' }}
                                </h6>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'حالة الشريط' : 'Banner Status' }}</label>
                                        <select name="dev_mode_banner_status" class="form-select select2-init">
                                            <option value="0" {{ \App\Models\Setting::get('dev_mode_banner_status', '0') == '0' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'معطل' : 'Disabled' }}</option>
                                            <option value="1" {{ \App\Models\Setting::get('dev_mode_banner_status', '0') == '1' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'مفعل' : 'Enabled' }}</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'نص الشريط (عربي)' : 'Banner Text (Arabic)' }}</label>
                                        <input type="text" class="form-control" name="dev_mode_banner_text_ar" value="{{ \App\Models\Setting::get('dev_mode_banner_text_ar', 'الموقع قيد التطوير والتجربة') }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'نص الشريط (إنجليزي)' : 'Banner Text (English)' }}</label>
                                        <input type="text" class="form-control" name="dev_mode_banner_text_en" value="{{ \App\Models\Setting::get('dev_mode_banner_text_en', 'Website is under development') }}">
                                    </div>
                                </div>

                                <hr class="my-4" style="border-color: var(--border-light);">
                                <h6 class="font-bold text-xs text-uppercase text-primary mb-3">
                                    <i class="fa-solid fa-door-closed me-1"></i> {{ app()->getLocale() == 'ar' ? 'حالة صفحات تسجيل الدخول والتسجيل (قريباً)' : 'Login & Register Pages Status (Coming Soon)' }}
                                </h6>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'حالة صفحات الدخول' : 'Auth Pages Status' }}</label>
                                        <select name="auth_maintenance_mode" class="form-select select2-init">
                                            <option value="0" {{ \App\Models\Setting::get('auth_maintenance_mode', '0') == '0' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'متاحة للجميع' : 'Available' }}</option>
                                            <option value="1" {{ \App\Models\Setting::get('auth_maintenance_mode', '0') == '1' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'قريباً (Coming Soon)' : 'Coming Soon' }}</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'رمز تجاوز الأدمن (?secret=...)' : 'Admin Bypass Secret' }}</label>
                                        <input type="text" class="form-control font-mono" dir="ltr" name="auth_maintenance_secret" value="{{ \App\Models\Setting::get('auth_maintenance_secret') }}" placeholder="e.g. admin123">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'اللون الأساسي للمنصة' : 'Primary Brand Color' }}</label>
                                        <div class="input-group">
                                            <input type="color" class="form-control form-control-color" name="primary_color" value="{{ \App\Models\Setting::get('primary_color', '#2563eb') }}" style="max-width: 56px;">
                                            <input type="text" class="form-control font-mono" value="{{ \App\Models\Setting::get('primary_color', '#2563eb') }}" readonly dir="ltr">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Logo & Media -->
                    <div class="tab-pane fade" id="media" role="tabpanel">
                        @php
                            $defaultLogo = \App\Models\Setting::get('site_logo');
                            $lightLogo = \App\Models\Setting::get('site_logo_light') ?: $defaultLogo;
                            $darkLogo = \App\Models\Setting::get('site_logo_dark') ?: $defaultLogo;
                        @endphp
                        <div class="row g-4">
                            <!-- Light Mode Logo -->
                            <div class="col-md-4">
                                <div class="p-4 rounded-xl border text-center h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                    <label class="form-label font-bold mb-3 d-block text-sm" style="color: var(--text-main);">
                                        <i class="fa-solid fa-sun me-1 text-warning"></i> {{ app()->getLocale() == 'ar' ? 'شعار الوضع النهاري (Light)' : 'Light Mode Logo' }}
                                    </label>
                                    <div class="d-flex align-items-center justify-content-center p-3 mb-3 rounded-lg border mx-auto" style="width: 220px; height: 90px; background: #ffffff; border-color: #e2e8f0 !important;">
                                        <img id="logo-light-preview" src="{{ $lightLogo ? asset($lightLogo) : asset('images/logo.png') }}" class="img-fluid" style="max-height: 100%; max-width: 100%; object-fit: contain;" alt="Light Mode Logo">
                                    </div>
                                    <input type="file" name="site_logo_light" class="form-control text-xs" accept="image/*" onchange="previewImage(this, '#logo-light-preview')">
                                    <small class="text-muted text-xs mt-2 d-block">{{ app()->getLocale() == 'ar' ? 'يظهر على الخلفية الفاتحة (PNG/SVG/WebP بخلفية شفافة)' : 'Shown on light backgrounds (PNG/SVG/WebP)' }}</small>
                                </div>
                            </div>

                            <!-- Dark Mode Logo -->
                            <div class="col-md-4">
                                <div class="p-4 rounded-xl border text-center h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                    <label class="form-label font-bold mb-3 d-block text-sm" style="color: var(--text-main);">
                                        <i class="fa-solid fa-moon me-1 text-primary"></i> {{ app()->getLocale() == 'ar' ? 'شعار الوضع الليلي (Dark)' : 'Dark Mode Logo' }}
                                    </label>
                                    <div class="d-flex align-items-center justify-content-center p-3 mb-3 rounded-lg border mx-auto" style="width: 220px; height: 90px; background: #0f172a; border-color: #334155 !important;">
                                        <img id="logo-dark-preview" src="{{ $darkLogo ? asset($darkLogo) : asset('images/logo.png') }}" class="img-fluid" style="max-height: 100%; max-width: 100%; object-fit: contain;" alt="Dark Mode Logo">
                                    </div>
                                    <input type="file" name="site_logo_dark" class="form-control text-xs" accept="image/*" onchange="previewImage(this, '#logo-dark-preview')">
                                    <small class="text-muted text-xs mt-2 d-block">{{ app()->getLocale() == 'ar' ? 'يظهر على الخلفية الداكنة والوضع الليلي' : 'Shown on dark backgrounds and dark mode' }}</small>
                                </div>
                            </div>

                            <!-- Default Fallback Logo -->
                            <div class="col-md-4">
                                <div class="p-4 rounded-xl border text-center h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                    <label class="form-label font-bold mb-3 d-block text-sm" style="color: var(--text-main);">
                                        <i class="fa-solid fa-image me-1 text-info"></i> {{ app()->getLocale() == 'ar' ? 'الشعار الافتراضي (الاحتياطي)' : 'Default Fallback Logo' }}
                                    </label>
                                    <div class="d-flex align-items-center justify-content-center p-3 mb-3 rounded-lg border mx-auto" style="width: 220px; height: 90px; background: var(--bg-card); border-color: var(--border-light) !important;">
                                        <img id="logo-preview" src="{{ $defaultLogo ? asset($defaultLogo) : asset('images/logo.png') }}" class="img-fluid" style="max-height: 100%; max-width: 100%; object-fit: contain;" alt="Logo">
                                    </div>
                                    <input type="file" name="site_logo" class="form-control text-xs" accept="image/*" onchange="previewImage(this, '#logo-preview')">
                                    <small class="text-muted text-xs mt-2 d-block">{{ app()->getLocale() == 'ar' ? 'يُستخدم كخيار احتياطي إذا لم يُرفع شعار خاص بالوضع' : 'Used as fallback if mode-specific logo is empty' }}</small>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="p-4 rounded-xl border text-center h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                    <label class="form-label font-bold mb-3 d-block text-sm" style="color: var(--text-main);">
                                        <i class="fa-solid fa-star me-1 text-warning"></i> {{ app()->getLocale() == 'ar' ? 'أيقونة التبويب (Favicon)' : 'Favicon' }}
                                    </label>
                                    <div class="d-flex align-items-center justify-content-center p-3 mb-3 rounded-lg border mx-auto" style="width: 80px; height: 80px; background: var(--bg-card); border-color: var(--border-light) !important;">
                                        <img id="favicon-preview" src="{{ \App\Models\Setting::get('site_favicon') ? asset(\App\Models\Setting::get('site_favicon')) : asset('images/favicon.png') }}" class="img-fluid" style="max-height: 100%; max-width: 100%; object-fit: contain;" alt="Favicon">
                                    </div>
                                    <input type="file" name="site_favicon" class="form-control text-xs" accept="image/*" onchange="previewImage(this, '#favicon-preview')">
                                    <small class="text-muted text-xs mt-2 d-block">{{ app()->getLocale() == 'ar' ? 'يفضل مقاس 64x64 بصيغة PNG أو ICO' : 'Recommended 64x64 PNG or ICO' }}</small>
                                </div>
                            </div>

                            <!-- Navbar Brand Display Mode -->
                            <div class="col-md-6">
                                <div class="p-4 rounded-xl border h-100 d-flex flex-column justify-content-center" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                    <label class="form-label font-bold mb-2 text-sm" style="color: var(--text-main);">
                                        <i class="fa-solid fa-eye me-1 text-primary"></i> {{ app()->getLocale() == 'ar' ? 'طريقة عرض العلامة التجارية في صفحات الزوار (Navbar)' : 'Navbar Brand Display Mode' }}
                                    </label>
                                    <p class="text-muted text-xs mb-3">
                                        {{ app()->getLocale() == 'ar'
                                            ? 'اختر ما يظهر في الشريط العلوي (والقائمة والفوتر) في صفحات الزوار.'
                                            : 'Choose what appears in the visitor navigation bar (and mobile drawer/footer).' }}
                                    </p>
                                    @php $navbarDisplay = \App\Models\Setting::get('navbar_brand_display', 'both'); @endphp
                                    <select name="navbar_brand_display" class="form-select select2-init">
                                        <option value="both" {{ $navbarDisplay === 'both' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'الشعار والاسم معاً' : 'Logo & Name Together' }}</option>
                                        <option value="logo_only" {{ $navbarDisplay === 'logo_only' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'الشعار فقط' : 'Logo Only' }}</option>
                                        <option value="name_only" {{ $navbarDisplay === 'name_only' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'الاسم فقط' : 'Name Only' }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Contact & Social -->
                    <div class="tab-pane fade" id="contact" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs"><i class="fa-solid fa-envelope me-1 text-primary"></i> {{ app()->getLocale() == 'ar' ? 'البريد الإلكتروني للدعم' : 'Support Email' }}</label>
                                <input type="email" class="form-control" name="contact_email" value="{{ \App\Models\Setting::get('contact_email') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs"><i class="fa-solid fa-phone me-1 text-success"></i> {{ app()->getLocale() == 'ar' ? 'رقم هاتف الاتصال / الواتساب' : 'Contact Phone' }}</label>
                                <input type="text" class="form-control" name="contact_phone" value="{{ \App\Models\Setting::get('contact_phone') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs"><i class="fa-brands fa-facebook me-1 text-primary"></i> Facebook URL</label>
                                <input type="url" class="form-control" name="facebook_url" value="{{ \App\Models\Setting::get('facebook_url') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs"><i class="fa-brands fa-instagram me-1 text-danger"></i> Instagram URL</label>
                                <input type="url" class="form-control" name="instagram_url" value="{{ \App\Models\Setting::get('instagram_url') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs"><i class="fa-brands fa-x-twitter me-1"></i> Twitter / X URL</label>
                                <input type="url" class="form-control" name="twitter_url" value="{{ \App\Models\Setting::get('twitter_url') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs"><i class="fa-brands fa-linkedin me-1 text-info"></i> LinkedIn URL</label>
                                <input type="url" class="form-control" name="linkedin_url" value="{{ \App\Models\Setting::get('linkedin_url') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs"><i class="fa-brands fa-snapchat me-1 text-warning"></i> Snapchat URL</label>
                                <input type="url" class="form-control" name="snapchat_url" value="{{ \App\Models\Setting::get('snapchat_url') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs"><i class="fa-brands fa-tiktok me-1"></i> TikTok URL</label>
                                <input type="url" class="form-control" name="tiktok_url" value="{{ \App\Models\Setting::get('tiktok_url') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs"><i class="fa-solid fa-location-dot me-1 text-danger"></i> {{ app()->getLocale() == 'ar' ? 'العنوان (بالعربية)' : 'Address (Arabic)' }}</label>
                                <input type="text" class="form-control" name="contact_address_ar" value="{{ \App\Models\Setting::get('contact_address_ar') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs"><i class="fa-solid fa-location-dot me-1 text-danger"></i> {{ app()->getLocale() == 'ar' ? 'العنوان (بالإنجليزية)' : 'Address (English)' }}</label>
                                <input type="text" class="form-control" name="contact_address_en" value="{{ \App\Models\Setting::get('contact_address_en') }}">
                            </div>
                        </div>
                    </div>

                    <!-- 4. Mobile Apps -->
                    <div class="tab-pane fade" id="app-settings" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label font-bold text-xs"><i class="fa-solid fa-code-branch me-1"></i> {{ app()->getLocale() == 'ar' ? 'الحد الأدنى لإصدار التطبيق' : 'Minimum App Version' }}</label>
                                <input type="text" class="form-control" name="app_min_version" value="{{ \App\Models\Setting::get('app_min_version', '1.0.0') }}">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label font-bold text-xs"><i class="fa-brands fa-google-play me-1 text-success"></i> Google Play URL</label>
                                <input type="url" class="form-control" name="android_url" value="{{ \App\Models\Setting::get('android_url') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label font-bold text-xs"><i class="fa-brands fa-apple me-1"></i> Apple App Store URL</label>
                                <input type="url" class="form-control" name="ios_url" value="{{ \App\Models\Setting::get('ios_url') }}">
                            </div>
                        </div>
                    </div>

                    <!-- 5. Markups & Pricing -->
                    <div class="tab-pane fade" id="pricing" role="tabpanel">
                        <h6 class="font-bold text-xs text-uppercase text-primary mb-3">
                            <i class="fa-solid fa-coins me-1"></i> {{ app()->getLocale() == 'ar' ? 'هوامش الربح الفعلية (الطيران والفنادق والباقات)' : 'Profit Margins & Markups' }}
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="p-3 rounded-lg border h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                    <label class="form-label font-bold text-xs"><i class="fa-solid fa-plane text-primary me-1"></i> {{ app()->getLocale() == 'ar' ? 'هامش ربح تذاكر الطيران' : 'Flight Profit Margin' }}</label>
                                    <div class="input-group mb-2">
                                        <input type="number" step="0.01" min="0" class="form-control" name="flight_margin" value="{{ \App\Models\Setting::get('flight_margin', 0) }}">
                                        <select name="flight_margin_type" class="form-select" style="max-width: 115px;">
                                            <option value="percentage" {{ \App\Models\Setting::get('flight_margin_type', 'percentage') === 'percentage' ? 'selected' : '' }}>%</option>
                                            <option value="fixed" {{ \App\Models\Setting::get('flight_margin_type') === 'fixed' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'ثابت (SAR)' : 'Fixed' }}</option>
                                        </select>
                                    </div>
                                    <small class="text-muted text-xs">{{ app()->getLocale() == 'ar' ? 'يُطبق على جميع حجوزات الطيران.' : 'Applied to all flight bookings.' }}</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 rounded-lg border h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                    <label class="form-label font-bold text-xs"><i class="fa-solid fa-hotel text-success me-1"></i> {{ app()->getLocale() == 'ar' ? 'هامش ربح الفنادق' : 'Hotel Profit Margin' }}</label>
                                    <div class="input-group mb-2">
                                        <input type="number" step="0.01" min="0" class="form-control" name="hotel_margin" value="{{ \App\Models\Setting::get('hotel_margin', 0) }}">
                                        <select name="hotel_margin_type" class="form-select" style="max-width: 115px;">
                                            <option value="percentage" {{ \App\Models\Setting::get('hotel_margin_type', 'percentage') === 'percentage' ? 'selected' : '' }}>%</option>
                                            <option value="fixed" {{ \App\Models\Setting::get('hotel_margin_type') === 'fixed' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'ثابت (SAR)' : 'Fixed' }}</option>
                                        </select>
                                    </div>
                                    <small class="text-muted text-xs">{{ app()->getLocale() == 'ar' ? 'يُطبق على جميع حجوزات الفنادق.' : 'Applied to all hotel bookings.' }}</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 rounded-lg border h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                    <label class="form-label font-bold text-xs"><i class="fa-solid fa-suitcase-rolling text-warning me-1"></i> {{ app()->getLocale() == 'ar' ? 'هامش ربح الباقات السياحية (%)' : 'Trip Markup (%)' }}</label>
                                    <div class="input-group mb-2">
                                        <input type="number" step="0.01" min="0" class="form-control" name="trip_markup_percentage" value="{{ \App\Models\Setting::get('trip_markup_percentage', 0) }}">
                                        <span class="input-group-text">%</span>
                                    </div>
                                    <small class="text-muted text-xs">{{ app()->getLocale() == 'ar' ? 'نسبة مئوية للباقات السياحية.' : 'Percentage markup for tour packages.' }}</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 6. AI & OCR -->
                    <div class="tab-pane fade" id="ai-settings" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'السماح بتعديل بيانات الجواز يدوياً بعد القراءة' : 'Allow Manual Passport Edit' }}</label>
                                <select name="allow_manual_passport_edit" class="form-select select2-init">
                                    <option value="1" {{ \App\Models\Setting::get('allow_manual_passport_edit', '1') == '1' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'مسموح (يمكن للمستخدم التعديل يدوياً)' : 'Allowed (Users can type manually)' }}</option>
                                    <option value="0" {{ \App\Models\Setting::get('allow_manual_passport_edit', '1') == '0' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'معطل (اعتماد مسح OCR الذكي حصراً)' : 'Disabled (Strict OCR Only)' }}</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'تعليمات نموذج الذكاء الاصطناعي (AI Prompt للجوازات)' : 'Passport AI Prompt' }}</label>
                                <textarea class="form-control font-mono text-xs" name="ai_passport_prompt" rows="5">{{ \App\Models\Setting::get('ai_passport_prompt') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <!-- 7. Payment Gateways -->
                    @php
                        $hpActiveMode = \App\Services\HyperPayConfig::activeMode();
                        $hpTestCfg = \App\Services\HyperPayConfig::forMode('test');
                        $hpLiveCfg = \App\Services\HyperPayConfig::forMode('live');
                        $hpHasTestToken = \App\Services\HyperPayConfig::hasStoredToken('test');
                        $hpHasLiveToken = \App\Services\HyperPayConfig::hasStoredToken('live');
                    @endphp
                    <div class="tab-pane fade" id="payments" role="tabpanel">
                        <div class="p-4 rounded-xl border mb-4" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <h6 class="font-bold text-sm mb-1" style="color: var(--text-main);">
                                        <i class="fa-solid fa-credit-card text-primary me-2"></i> {{ app()->getLocale() == 'ar' ? 'إدارة بوابات الدفع الإلكتروني' : 'Payment Gateways Management' }}
                                    </h6>
                                    <p class="text-xs text-muted mb-0">{{ app()->getLocale() == 'ar' ? 'تحكم في بيئة HyperPay (Test / Live) مع تخزين مستقل ومشفّر لكل بيئة.' : 'Switch HyperPay between Test and Live with separate encrypted credentials.' }}</p>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <a href="{{ route('admin.payments.index') }}" class="btn btn-secondary btn-sm">
                                        <i class="fa-solid fa-list-check me-1"></i> {{ app()->getLocale() == 'ar' ? 'سجل العمليات' : 'Payment Logs' }}
                                    </a>
                                    <a href="{{ route('admin.bank-accounts.index') }}" class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-building-columns me-1"></i> {{ app()->getLocale() == 'ar' ? 'الحسابات البنكية' : 'Bank Accounts' }}
                                    </a>
                                </div>
                            </div>

                            <!-- Active Payment Methods Toggles -->
                            <hr class="my-3" style="border-color: var(--border-light);">
                            <div class="row g-2">
                                @php
                                    $paymentMethodsList = [
                                        'mada' => [app()->getLocale() == 'ar' ? 'مدى (MADA)' : 'MADA', 'fa-credit-card text-success'],
                                        'visa_master' => [app()->getLocale() == 'ar' ? 'فيزا / ماستركارد' : 'Visa / MasterCard', 'fa-cc-visa text-primary'],
                                        'apple_pay' => ['Apple Pay', 'fa-brands fa-apple'],
                                        'tabby' => [app()->getLocale() == 'ar' ? 'تابي (Tabby)' : 'Tabby', 'fa-bag-shopping text-info'],
                                        'tamara' => [app()->getLocale() == 'ar' ? 'تمارا (Tamara)' : 'Tamara', 'fa-wallet text-primary'],
                                        'tap' => [app()->getLocale() == 'ar' ? 'تاب (Tap)' : 'Tap', 'fa-bolt text-warning'],
                                        'bank_transfer' => [app()->getLocale() == 'ar' ? 'التحويل البنكي' : 'Bank Transfer', 'fa-building-columns text-secondary'],
                                    ];
                                @endphp
                                @foreach($paymentMethodsList as $pmKey => [$pmLabel, $pmIcon])
                                    @php $pmEnabled = \App\Models\Setting::get("payment_{$pmKey}_enabled", '1') == '1'; @endphp
                                    <div class="col-md-4 col-lg-3">
                                        <div class="p-2 px-3 rounded-lg border d-flex align-items-center justify-content-between gap-2" style="background: var(--bg-card); border-color: var(--border-light) !important;">
                                            <span class="text-xs font-bold text-nowrap"><i class="fa-solid {{ $pmIcon }} me-1"></i> {{ $pmLabel }}</span>
                                            <select name="payment_{{ $pmKey }}_enabled" class="form-select form-select-sm text-xs" style="width: auto; min-width: 78px;">
                                                <option value="1" {{ $pmEnabled ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'مفعل' : 'On' }}</option>
                                                <option value="0" {{ !$pmEnabled ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'معطل' : 'Off' }}</option>
                                            </select>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Active Mode Switcher -->
                        <div class="p-4 rounded-xl border mb-4" style="background: {{ $hpActiveMode === 'live' ? 'rgba(16, 185, 129, 0.06)' : 'rgba(245, 158, 11, 0.06)' }}; border-color: {{ $hpActiveMode === 'live' ? 'rgba(16, 185, 129, 0.35)' : 'rgba(245, 158, 11, 0.35)' }} !important;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <h6 class="font-bold mb-1" style="color: var(--text-main);">
                                        <i class="fa-solid fa-bolt {{ $hpActiveMode === 'live' ? 'text-success' : 'text-warning' }} me-1"></i>
                                        {{ app()->getLocale() == 'ar' ? 'بيئة تشغيل HyperPay النشطة حالياً' : 'Active HyperPay Environment' }}
                                    </h6>
                                    <small class="text-xs text-muted">
                                        {{ app()->getLocale() == 'ar'
                                            ? 'تُحفظ مفاتيح الوضعين بشكل مستقل ومشفّر في قاعدة البيانات، ويمكنك التبديل بينهما فوراً دون إعادة إدخال المفاتيح.'
                                            : 'Both Test and Live credentials are stored separately and encrypted. Switch anytime without re-entering keys.' }}
                                    </small>
                                </div>
                                <span class="badge-v2 {{ $hpActiveMode === 'live' ? 'badge-success' : 'badge-warning' }}">
                                    <i class="fa-solid {{ $hpActiveMode === 'live' ? 'fa-circle-check' : 'fa-flask' }}"></i>
                                    {{ $hpActiveMode === 'live'
                                        ? (app()->getLocale() == 'ar' ? 'وضع الإنتاج (LIVE)' : 'LIVE Mode Active')
                                        : (app()->getLocale() == 'ar' ? 'وضع التجربة (TEST)' : 'TEST Mode Active') }}
                                </span>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'الوضع النشط (Active Mode)' : 'Active Mode' }}</label>
                                    <select name="hyperpay_active_mode" class="form-select select2-init">
                                        <option value="test" {{ $hpActiveMode === 'test' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'تجريبي (TEST - eu-test.oppwa.com)' : 'TEST (eu-test.oppwa.com)' }}</option>
                                        <option value="live" {{ $hpActiveMode === 'live' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'إنتاج حقيقي (LIVE - eu-prod.oppwa.com)' : 'LIVE (eu-prod.oppwa.com)' }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'رابط المتجر (Merchant URL)' : 'Merchant URL' }}</label>
                                    <input type="url" class="form-control text-xs" dir="ltr" name="hyperpay_merchant_url" value="{{ $hpLiveCfg['merchant_url'] }}" placeholder="https://flyvio.net">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'هاتف المتجر (Merchant Phone)' : 'Merchant Phone' }}</label>
                                    <input type="text" class="form-control text-xs" dir="ltr" name="hyperpay_merchant_phone" value="{{ $hpLiveCfg['merchant_phone'] }}" placeholder="05XXXXXXXX">
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            <!-- LIVE Credentials Card -->
                            <div class="col-lg-6">
                                <div class="p-4 rounded-xl border h-100" style="background: var(--bg-card); border-color: rgba(16, 185, 129, 0.35) !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: var(--border-light) !important;">
                                        <h6 class="font-bold text-sm mb-0 text-success">
                                            <i class="fa-solid fa-shield-halved me-1"></i> {{ app()->getLocale() == 'ar' ? 'بيانات الإنتاج (LIVE)' : 'LIVE Credentials' }}
                                        </h6>
                                        <span class="badge-v2 {{ $hpHasLiveToken ? 'badge-success' : 'badge-warning' }} text-xs">
                                            {{ $hpHasLiveToken
                                                ? (app()->getLocale() == 'ar' ? 'التوكن محفوظ ومشفّر' : 'Token Encrypted')
                                                : (app()->getLocale() == 'ar' ? 'لم يُحفظ توكن في القاعدة' : 'No DB Token') }}
                                        </span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-7">
                                            <label class="form-label font-bold text-xs">Base URL</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="hyperpay_live_base_url" value="{{ $hpLiveCfg['base_url'] }}" placeholder="https://eu-prod.oppwa.com/v1/">
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label font-bold text-xs">Widget Host</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="hyperpay_live_widget_url" value="{{ $hpLiveCfg['widget_url'] }}" placeholder="eu-prod.oppwa.com">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Access Token (Authorization) <small class="text-muted">— {{ app()->getLocale() == 'ar' ? 'اتركه فارغاً للاحتفاظ بالمفتاح المحفوظ' : 'Leave blank to keep stored token' }}</small></label>
                                            <input type="password" class="form-control text-xs font-mono" dir="ltr" name="hyperpay_live_access_token" value="" autocomplete="new-password" placeholder="{{ $hpHasLiveToken ? '••••••••••••••••••••••••••••' : 'OGE4Mjk0MTg...' }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label font-bold text-xs">Entity ID (Visa / Master)</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="hyperpay_live_entity_id_visa_master" value="{{ $hpLiveCfg['entity_ids']['visa_master'] }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label font-bold text-xs">Entity ID (MADA)</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="hyperpay_live_entity_id_mada" value="{{ $hpLiveCfg['entity_ids']['mada'] }}">
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label font-bold text-xs">Entity ID (Apple Pay) <small class="text-muted">({{ app()->getLocale() == 'ar' ? 'اختياري' : 'Optional' }})</small></label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="hyperpay_live_entity_id_apple" value="{{ $hpLiveCfg['entity_ids']['apple_pay'] }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'العملة' : 'Currency' }}</label>
                                            <input type="text" class="form-control text-xs font-mono text-uppercase" dir="ltr" name="hyperpay_live_currency" value="{{ $hpLiveCfg['currency'] }}" maxlength="3" placeholder="SAR">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TEST Credentials Card -->
                            <div class="col-lg-6">
                                <div class="p-4 rounded-xl border h-100" style="background: var(--bg-card); border-color: rgba(245, 158, 11, 0.35) !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: var(--border-light) !important;">
                                        <h6 class="font-bold text-sm mb-0 text-warning">
                                            <i class="fa-solid fa-flask me-1"></i> {{ app()->getLocale() == 'ar' ? 'بيانات التجربة (TEST)' : 'TEST Credentials' }}
                                        </h6>
                                        <span class="badge-v2 {{ $hpHasTestToken ? 'badge-success' : 'badge-warning' }} text-xs">
                                            {{ $hpHasTestToken
                                                ? (app()->getLocale() == 'ar' ? 'التوكن محفوظ ومشفّر' : 'Token Encrypted')
                                                : (app()->getLocale() == 'ar' ? 'لم يُحفظ توكن في القاعدة' : 'No DB Token') }}
                                        </span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-7">
                                            <label class="form-label font-bold text-xs">Base URL</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="hyperpay_test_base_url" value="{{ $hpTestCfg['base_url'] }}" placeholder="https://eu-test.oppwa.com/v1/">
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label font-bold text-xs">Widget Host</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="hyperpay_test_widget_url" value="{{ $hpTestCfg['widget_url'] }}" placeholder="eu-test.oppwa.com">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Access Token (Authorization) <small class="text-muted">— {{ app()->getLocale() == 'ar' ? 'اتركه فارغاً للاحتفاظ بالمفتاح المحفوظ' : 'Leave blank to keep stored token' }}</small></label>
                                            <input type="password" class="form-control text-xs font-mono" dir="ltr" name="hyperpay_test_access_token" value="" autocomplete="new-password" placeholder="{{ $hpHasTestToken ? '••••••••••••••••••••••••••••' : 'OGE4Mjk0MTg...' }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label font-bold text-xs">Entity ID (Visa / Master)</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="hyperpay_test_entity_id_visa_master" value="{{ $hpTestCfg['entity_ids']['visa_master'] }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label font-bold text-xs">Entity ID (MADA)</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="hyperpay_test_entity_id_mada" value="{{ $hpTestCfg['entity_ids']['mada'] }}">
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label font-bold text-xs">Entity ID (Apple Pay)</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="hyperpay_test_entity_id_apple" value="{{ $hpTestCfg['entity_ids']['apple_pay'] }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label font-bold text-xs">Test Mode Type</label>
                                            <select name="hyperpay_test_mode_type" class="form-select text-xs">
                                                <option value="EXTERNAL" {{ $hpTestCfg['test_mode_type'] === 'EXTERNAL' ? 'selected' : '' }}>EXTERNAL (3DS2)</option>
                                                <option value="INTERNAL" {{ $hpTestCfg['test_mode_type'] === 'INTERNAL' ? 'selected' : '' }}>INTERNAL</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'العملة' : 'Currency' }}</label>
                                            <input type="text" class="form-control text-xs font-mono text-uppercase" dir="ltr" name="hyperpay_test_currency" value="{{ $hpTestCfg['currency'] }}" maxlength="3" placeholder="SAR">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ═══ TABBY (Test / Live) ═══ -->
                        @php
                            $tabbyActiveMode = \App\Services\PaymentGatewayConfig::activeMode('tabby');
                            $tabbyLive = \App\Services\PaymentGatewayConfig::tabby('live');
                            $tabbyTest = \App\Services\PaymentGatewayConfig::tabby('test');
                            $tabbyHasLiveSecret = \App\Services\PaymentGatewayConfig::hasStoredSecret('tabby_live_secret_key');
                            $tabbyHasTestSecret = \App\Services\PaymentGatewayConfig::hasStoredSecret('tabby_test_secret_key');
                        @endphp
                        <hr class="my-4" style="border-color: var(--border-light);">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h6 class="font-bold mb-1" style="color: var(--text-main);">
                                    <i class="fa-solid fa-bag-shopping text-info me-1"></i>
                                    {{ app()->getLocale() == 'ar' ? 'إعدادات بوابة تابي (Tabby — Test / Live)' : 'Tabby Gateway (Test / Live)' }}
                                </h6>
                                <small class="text-xs text-muted">{{ app()->getLocale() == 'ar' ? 'مفاتيح Secret Key مشفّرة بالكامل داخل قاعدة البيانات.' : 'Secret keys are stored encrypted in the database.' }}</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge-v2 {{ $tabbyActiveMode === 'live' ? 'badge-success' : 'badge-warning' }}">
                                    {{ $tabbyActiveMode === 'live' ? 'LIVE' : 'TEST' }}
                                </span>
                                <select name="tabby_active_mode" class="form-select form-select-sm" style="width: auto; min-width: 145px;">
                                    <option value="test" {{ $tabbyActiveMode === 'test' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'تجريبي (TEST)' : 'TEST Mode' }}</option>
                                    <option value="live" {{ $tabbyActiveMode === 'live' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'إنتاج (LIVE)' : 'LIVE Mode' }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-4 mb-2">
                            <div class="col-lg-6">
                                <div class="p-4 rounded-xl border h-100" style="background: var(--bg-card); border-color: rgba(16, 185, 129, 0.35) !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: var(--border-light) !important;">
                                        <h6 class="font-bold text-sm mb-0 text-success"><i class="fa-solid fa-circle-check me-1"></i> Tabby LIVE</h6>
                                        <span class="badge-v2 {{ $tabbyHasLiveSecret ? 'badge-success' : 'badge-warning' }} text-xs">{{ $tabbyHasLiveSecret ? (app()->getLocale() == 'ar' ? 'مشفّر ومحفوظ' : 'Encrypted') : (app()->getLocale() == 'ar' ? 'غير محفوظ' : 'Not Saved') }}</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-7">
                                            <label class="form-label font-bold text-xs">Base URL</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="tabby_live_base_url" value="{{ $tabbyLive['base_url'] }}" placeholder="https://api.tabby.ai/api/v2">
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label font-bold text-xs">Merchant Code</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="tabby_live_merchant_code" value="{{ $tabbyLive['merchant_code'] }}">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Public Key</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="tabby_live_public_key" value="{{ $tabbyLive['public_key'] }}" placeholder="pk_...">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Secret Key <small class="text-muted">— {{ app()->getLocale() == 'ar' ? 'اتركه فارغاً للاحتفاظ به' : 'Leave blank to keep' }}</small></label>
                                            <input type="password" class="form-control text-xs font-mono" dir="ltr" name="tabby_live_secret_key" value="" autocomplete="new-password" placeholder="{{ $tabbyHasLiveSecret ? '••••••••••••••••••••' : 'sk_...' }}">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="p-4 rounded-xl border h-100" style="background: var(--bg-card); border-color: rgba(245, 158, 11, 0.35) !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: var(--border-light) !important;">
                                        <h6 class="font-bold text-sm mb-0 text-warning"><i class="fa-solid fa-flask me-1"></i> Tabby TEST</h6>
                                        <span class="badge-v2 {{ $tabbyHasTestSecret ? 'badge-success' : 'badge-warning' }} text-xs">{{ $tabbyHasTestSecret ? (app()->getLocale() == 'ar' ? 'مشفّر ومحفوظ' : 'Encrypted') : (app()->getLocale() == 'ar' ? 'غير محفوظ' : 'Not Saved') }}</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-7">
                                            <label class="form-label font-bold text-xs">Base URL</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="tabby_test_base_url" value="{{ $tabbyTest['base_url'] }}" placeholder="https://api.tabby.ai/api/v2">
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label font-bold text-xs">Merchant Code</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="tabby_test_merchant_code" value="{{ $tabbyTest['merchant_code'] }}">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Public Key</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="tabby_test_public_key" value="{{ $tabbyTest['public_key'] }}" placeholder="pk_test_...">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Secret Key <small class="text-muted">— {{ app()->getLocale() == 'ar' ? 'اتركه فارغاً للاحتفاظ به' : 'Leave blank to keep' }}</small></label>
                                            <input type="password" class="form-control text-xs font-mono" dir="ltr" name="tabby_test_secret_key" value="" autocomplete="new-password" placeholder="{{ $tabbyHasTestSecret ? '••••••••••••••••••••' : 'sk_test_...' }}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ═══ TAMARA (Test / Live) ═══ -->
                        @php
                            $tamaraActiveMode = \App\Services\PaymentGatewayConfig::activeMode('tamara');
                            $tamaraLive = \App\Services\PaymentGatewayConfig::tamara('live');
                            $tamaraTest = \App\Services\PaymentGatewayConfig::tamara('test');
                            $tamaraHasLiveToken = \App\Services\PaymentGatewayConfig::hasStoredSecret('tamara_live_api_token');
                            $tamaraHasTestToken = \App\Services\PaymentGatewayConfig::hasStoredSecret('tamara_test_api_token');
                            $tamaraHasLiveNotif = \App\Services\PaymentGatewayConfig::hasStoredSecret('tamara_live_notification_key');
                            $tamaraHasTestNotif = \App\Services\PaymentGatewayConfig::hasStoredSecret('tamara_test_notification_key');
                        @endphp
                        <hr class="my-4" style="border-color: var(--border-light);">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h6 class="font-bold mb-1" style="color: var(--text-main);">
                                    <i class="fa-solid fa-wallet text-primary me-1"></i>
                                    {{ app()->getLocale() == 'ar' ? 'إعدادات بوابة تمارا (Tamara — Test / Live)' : 'Tamara Gateway (Test / Live)' }}
                                </h6>
                                <small class="text-xs text-muted">{{ app()->getLocale() == 'ar' ? 'يتم تشفير API Token و Notification Key داخل قاعدة البيانات.' : 'API Token and Notification Key are stored encrypted in the database.' }}</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge-v2 {{ $tamaraActiveMode === 'live' ? 'badge-success' : 'badge-warning' }}">
                                    {{ $tamaraActiveMode === 'live' ? 'LIVE' : 'TEST' }}
                                </span>
                                <select name="tamara_active_mode" class="form-select form-select-sm" style="width: auto; min-width: 145px;">
                                    <option value="test" {{ $tamaraActiveMode === 'test' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'تجريبي (TEST)' : 'TEST Mode' }}</option>
                                    <option value="live" {{ $tamaraActiveMode === 'live' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'إنتاج (LIVE)' : 'LIVE Mode' }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-4">
                            <div class="col-lg-6">
                                <div class="p-4 rounded-xl border h-100" style="background: var(--bg-card); border-color: rgba(16, 185, 129, 0.35) !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: var(--border-light) !important;">
                                        <h6 class="font-bold text-sm mb-0 text-success"><i class="fa-solid fa-circle-check me-1"></i> Tamara LIVE</h6>
                                        <span class="badge-v2 {{ $tamaraHasLiveToken ? 'badge-success' : 'badge-warning' }} text-xs">{{ $tamaraHasLiveToken ? (app()->getLocale() == 'ar' ? 'مشفّر ومحفوظ' : 'Encrypted') : (app()->getLocale() == 'ar' ? 'غير محفوظ' : 'Not Saved') }}</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Base URL</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="tamara_live_base_url" value="{{ $tamaraLive['base_url'] }}" placeholder="https://api.tamara.co">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">API Token <small class="text-muted">— {{ app()->getLocale() == 'ar' ? 'اتركه فارغاً للاحتفاظ به' : 'Leave blank to keep' }}</small></label>
                                            <input type="password" class="form-control text-xs font-mono" dir="ltr" name="tamara_live_api_token" value="" autocomplete="new-password" placeholder="{{ $tamaraHasLiveToken ? '••••••••••••••••••••' : 'Bearer token...' }}">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Notification Key <small class="text-muted">{{ $tamaraHasLiveNotif ? '✓' : '' }}</small></label>
                                            <input type="password" class="form-control text-xs font-mono" dir="ltr" name="tamara_live_notification_key" value="" autocomplete="new-password" placeholder="{{ $tamaraHasLiveNotif ? '••••••••••••••••••••' : 'Notification key...' }}">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="p-4 rounded-xl border h-100" style="background: var(--bg-card); border-color: rgba(245, 158, 11, 0.35) !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: var(--border-light) !important;">
                                        <h6 class="font-bold text-sm mb-0 text-warning"><i class="fa-solid fa-flask me-1"></i> Tamara TEST (Sandbox)</h6>
                                        <span class="badge-v2 {{ $tamaraHasTestToken ? 'badge-success' : 'badge-warning' }} text-xs">{{ $tamaraHasTestToken ? (app()->getLocale() == 'ar' ? 'مشفّر ومحفوظ' : 'Encrypted') : (app()->getLocale() == 'ar' ? 'غير محفوظ' : 'Not Saved') }}</span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Base URL</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="tamara_test_base_url" value="{{ $tamaraTest['base_url'] }}" placeholder="https://api-sandbox.tamara.co">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">API Token <small class="text-muted">— {{ app()->getLocale() == 'ar' ? 'اتركه فارغاً للاحتفاظ به' : 'Leave blank to keep' }}</small></label>
                                            <input type="password" class="form-control text-xs font-mono" dir="ltr" name="tamara_test_api_token" value="" autocomplete="new-password" placeholder="{{ $tamaraHasTestToken ? '••••••••••••••••••••' : 'Sandbox token...' }}">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Notification Key <small class="text-muted">{{ $tamaraHasTestNotif ? '✓' : '' }}</small></label>
                                            <input type="password" class="form-control text-xs font-mono" dir="ltr" name="tamara_test_notification_key" value="" autocomplete="new-password" placeholder="{{ $tamaraHasTestNotif ? '••••••••••••••••••••' : 'Notification key...' }}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 8. Email Whitelist -->
                    @php
                        $tpActiveMode = \App\Services\TraveloproConfig::activeMode();
                        $tpLive = \App\Services\TraveloproConfig::forMode('live');
                        $tpTest = \App\Services\TraveloproConfig::forMode('test');
                        $tpHasLivePass = \App\Services\TraveloproConfig::hasStoredPassword('live');
                        $tpHasTestPass = \App\Services\TraveloproConfig::hasStoredPassword('test');
                    @endphp
                    <div class="tab-pane fade" id="travelopro" role="tabpanel">
                        <!-- Active Mode Switcher -->
                        <div class="p-4 rounded-xl border mb-4" style="background: {{ $tpActiveMode === 'live' ? 'rgba(16, 185, 129, 0.06)' : 'rgba(245, 158, 11, 0.06)' }}; border-color: {{ $tpActiveMode === 'live' ? 'rgba(16, 185, 129, 0.35)' : 'rgba(245, 158, 11, 0.35)' }} !important;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <h6 class="font-bold mb-1" style="color: var(--text-main);">
                                        <i class="fa-solid fa-plane-departure {{ $tpActiveMode === 'live' ? 'text-success' : 'text-warning' }} me-1"></i>
                                        {{ app()->getLocale() == 'ar' ? 'بيئة تشغيل Travelopro النشطة (طيران وفنادق)' : 'Active Travelopro Environment (Flights & Hotels)' }}
                                    </h6>
                                    <small class="text-xs text-muted">
                                        {{ app()->getLocale() == 'ar'
                                            ? 'تُحفظ بيانات Test و Live بشكل مستقل ومشفّر في قاعدة البيانات، والتبديل بينهما فوري لكل من الطيران والفنادق.'
                                            : 'Test and Live credentials are stored separately and encrypted. Switching applies immediately to both flights and hotels.' }}
                                    </small>
                                </div>
                                <span class="badge-v2 {{ $tpActiveMode === 'live' ? 'badge-success' : 'badge-warning' }}">
                                    <i class="fa-solid {{ $tpActiveMode === 'live' ? 'fa-circle-check' : 'fa-flask' }}"></i>
                                    {{ $tpActiveMode === 'live'
                                        ? (app()->getLocale() == 'ar' ? 'وضع الإنتاج (LIVE)' : 'LIVE Mode Active')
                                        : (app()->getLocale() == 'ar' ? 'وضع التجربة (TEST)' : 'TEST Mode Active') }}
                                </span>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'البيئة الفعالة (Active Mode)' : 'Active Mode' }}</label>
                                    <select name="travelopro_active_mode" class="form-select select2-init">
                                        <option value="test" {{ $tpActiveMode === 'test' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'تجريبي (TEST)' : 'TEST Mode' }}</option>
                                        <option value="live" {{ $tpActiveMode === 'live' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'إنتاج حقيقي (LIVE)' : 'LIVE Mode' }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'عنوان IP السيرفر المعتمد (Whitelisted Server IP)' : 'Whitelisted Server IP' }}</label>
                                    <input type="text" class="form-control text-xs font-mono" dir="ltr" name="travelopro_server_ip" value="{{ \App\Models\Setting::get('travelopro_server_ip', '') }}" placeholder="e.g. 123.45.67.89">
                                    <div class="form-text" style="font-size: 0.7rem;">{{ app()->getLocale() == 'ar' ? 'يُرسل تلقائياً في كل طلبات الطيران والفنادق بدلاً من IP الزائر.' : 'Sent in all Flight/Hotel API payloads instead of visitor IP.' }}</div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'مهلة الاتصال بالثواني (Timeout)' : 'Request Timeout (seconds)' }}</label>
                                    <input type="number" min="15" max="300" class="form-control text-xs font-mono" dir="ltr" name="travelopro_timeout" value="{{ $tpLive['timeout'] }}">
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            <!-- Travelopro LIVE Card -->
                            <div class="col-lg-6">
                                <div class="p-4 rounded-xl border h-100" style="background: var(--bg-card); border-color: rgba(16, 185, 129, 0.35) !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: var(--border-light) !important;">
                                        <h6 class="font-bold text-sm mb-0 text-success">
                                            <i class="fa-solid fa-shield-halved me-1"></i> {{ app()->getLocale() == 'ar' ? 'بيانات الإنتاج (LIVE)' : 'LIVE Credentials' }}
                                        </h6>
                                        <span class="badge-v2 {{ $tpHasLivePass ? 'badge-success' : 'badge-warning' }} text-xs">
                                            {{ $tpHasLivePass
                                                ? (app()->getLocale() == 'ar' ? 'كلمة المرور مشفّرة ومحفوظة' : 'Password Encrypted')
                                                : (app()->getLocale() == 'ar' ? 'غير محفوظة في القاعدة' : 'No DB Password') }}
                                        </span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-7">
                                            <label class="form-label font-bold text-xs">User ID</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="travelopro_live_user_id" value="{{ $tpLive['user_id'] }}">
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label font-bold text-xs">Access</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="travelopro_live_access" value="{{ $tpLive['access'] }}" placeholder="Production">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Password <small class="text-muted">— {{ app()->getLocale() == 'ar' ? 'اتركه فارغاً للاحتفاظ بكلمة المرور المحفوظة' : 'Leave blank to keep stored password' }}</small></label>
                                            <input type="password" class="form-control text-xs font-mono" dir="ltr" name="travelopro_live_password" value="" autocomplete="new-password" placeholder="{{ $tpHasLivePass ? '••••••••••••••••••••' : 'Enter live password...' }}">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Flight API Base URL</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="travelopro_live_flight_url" value="{{ $tpLive['flight_url'] }}" placeholder="https://travelnext.works/api/aeroVE5-prod">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Hotel API Base URL</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="travelopro_live_hotel_url" value="{{ $tpLive['hotel_url'] }}" placeholder="https://travelnext.works/api/hotel-api-v6-prod">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Travelopro TEST Card -->
                            <div class="col-lg-6">
                                <div class="p-4 rounded-xl border h-100" style="background: var(--bg-card); border-color: rgba(245, 158, 11, 0.35) !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: var(--border-light) !important;">
                                        <h6 class="font-bold text-sm mb-0 text-warning">
                                            <i class="fa-solid fa-flask me-1"></i> {{ app()->getLocale() == 'ar' ? 'بيانات التجربة (TEST)' : 'TEST Credentials' }}
                                        </h6>
                                        <span class="badge-v2 {{ $tpHasTestPass ? 'badge-success' : 'badge-warning' }} text-xs">
                                            {{ $tpHasTestPass
                                                ? (app()->getLocale() == 'ar' ? 'كلمة المرور مشفّرة ومحفوظة' : 'Password Encrypted')
                                                : (app()->getLocale() == 'ar' ? 'غير محفوظة في القاعدة' : 'No DB Password') }}
                                        </span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-7">
                                            <label class="form-label font-bold text-xs">User ID</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="travelopro_test_user_id" value="{{ $tpTest['user_id'] }}">
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label font-bold text-xs">Access</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="travelopro_test_access" value="{{ $tpTest['access'] }}" placeholder="Test">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Password <small class="text-muted">— {{ app()->getLocale() == 'ar' ? 'اتركه فارغاً للاحتفاظ بكلمة المرور المحفوظة' : 'Leave blank to keep stored password' }}</small></label>
                                            <input type="password" class="form-control text-xs font-mono" dir="ltr" name="travelopro_test_password" value="" autocomplete="new-password" placeholder="{{ $tpHasTestPass ? '••••••••••••••••••••' : 'Enter test password...' }}">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Flight API Base URL</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="travelopro_test_flight_url" value="{{ $tpTest['flight_url'] }}" placeholder="https://travelnext.works/api/aeroVE5">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label font-bold text-xs">Hotel API Base URL</label>
                                            <input type="text" class="form-control text-xs font-mono" dir="ltr" name="travelopro_test_hotel_url" value="{{ $tpTest['hotel_url'] }}" placeholder="https://travelnext.works/api/hotel-api-v6">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 8. Email Whitelist -->
                    @php
                        $whitelistEnabledVal = old('email_whitelist_enabled', \App\Models\Setting::get('email_whitelist_enabled', '0'));
                        $whitelistLoginVal = old('email_whitelist_enforce_on_login', \App\Models\Setting::get('email_whitelist_enforce_on_login', '0'));
                        $whitelistDomainsVal = old('email_whitelist_domains', \App\Models\Setting::get('email_whitelist_domains', '[]'));
                    @endphp
                    <div class="tab-pane fade" id="email-whitelist" role="tabpanel">
                        <h6 class="font-bold text-xs text-uppercase text-primary mb-3">
                            <i class="fa-solid fa-shield-halved me-1"></i> {{ __('Email Domain Whitelist') }}
                        </h6>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div class="p-3 rounded-lg border d-flex align-items-center justify-content-between gap-3 h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                    <div>
                                        <div class="font-bold text-sm" style="color: var(--text-main);">{{ __('Enable Email Domain Whitelist') }}</div>
                                        <small class="text-muted">{{ __('Only allow registration with email domains listed below.') }}</small>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input type="hidden" name="email_whitelist_enabled" value="0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="email_whitelist_enabled" name="email_whitelist_enabled" value="1" {{ $whitelistEnabledVal == '1' ? 'checked' : '' }} style="width: 3em; height: 1.5em; cursor: pointer;">
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="p-3 rounded-lg border d-flex align-items-center justify-content-between gap-3 h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                    <div>
                                        <div class="font-bold text-sm" style="color: var(--text-main);">{{ __('Also Enforce on Customer Login') }}</div>
                                        <small class="text-muted">{{ __('Admins and agents are always exempt from this restriction to prevent accidental lockout.') }}</small>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input type="hidden" name="email_whitelist_enforce_on_login" value="0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="email_whitelist_enforce_on_login" name="email_whitelist_enforce_on_login" value="1" {{ $whitelistLoginVal == '1' ? 'checked' : '' }} style="width: 3em; height: 1.5em; cursor: pointer;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                            <label class="form-label font-bold text-xs mb-2" for="email_whitelist_domain_entry">
                                {{ __('Allowed Email Domains') }}
                            </label>

                            <div class="input-group mb-2" dir="ltr">
                                <span class="input-group-text">@</span>
                                <input type="text" id="email_whitelist_domain_entry" class="form-control" placeholder="gmail.com" autocomplete="off">
                                <button type="button" id="btn_add_whitelist_domain" class="btn btn-primary">
                                    <i class="fa-solid fa-plus me-1"></i> {{ __('Add Domain') }}
                                </button>
                            </div>
                            <small class="text-muted d-block mb-3">{{ __('Type a domain like gmail.com or @gmail.com and press Add or Enter.') }}</small>

                            <div id="email_whitelist_client_error" class="text-danger text-xs font-bold mb-2" style="display: none;"></div>

                            <div class="mb-3">
                                <small class="text-muted font-bold d-block mb-2">{{ __('Quick Add Common Domains') }}</small>
                                <div class="d-flex flex-wrap gap-2" dir="ltr">
                                    @foreach(['gmail.com', 'outlook.com', 'hotmail.com', 'yahoo.com', 'icloud.com', 'live.com'] as $presetDomain)
                                        <button type="button" class="btn btn-sm btn-outline-secondary js-whitelist-preset" data-domain="{{ $presetDomain }}">
                                            + &#64;{{ $presetDomain }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <input type="hidden" name="email_whitelist_domains" id="email_whitelist_domains_input" value="{{ $whitelistDomainsVal }}">

                            <div class="p-3 rounded-lg border" style="background: var(--bg-card); border-color: var(--border-light) !important; min-height: 60px;">
                                <span id="email_whitelist_empty_hint" class="text-muted text-xs" style="display: none;">{{ __('No domains added yet.') }}</span>
                                <div id="email_whitelist_chips" class="d-flex flex-wrap gap-2"></div>
                            </div>
                        </div>
                    </div>
                    <!-- 9. About Us Content -->
                    <div class="tab-pane fade" id="about-us" role="tabpanel">
                        <h6 class="font-bold text-xs text-uppercase text-primary mb-3">
                            <i class="fa-solid fa-book-open me-1"></i> {{ app()->getLocale() == 'ar' ? 'قصة المنصة' : 'Our Story' }}
                        </h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'العنوان (عربي)' : 'Story Title (Arabic)' }}</label>
                                <input type="text" class="form-control" name="about_story_title_ar" value="{{ \App\Models\Setting::get('about_story_title_ar') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'العنوان (إنجليزي)' : 'Story Title (English)' }}</label>
                                <input type="text" class="form-control" name="about_story_title_en" value="{{ \App\Models\Setting::get('about_story_title_en') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'الفقرة الأولى (عربي)' : 'Paragraph 1 (Arabic)' }}</label>
                                <textarea class="form-control" name="about_story_desc_1_ar" rows="3">{{ \App\Models\Setting::get('about_story_desc_1_ar') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'الفقرة الأولى (إنجليزي)' : 'Paragraph 1 (English)' }}</label>
                                <textarea class="form-control" name="about_story_desc_1_en" rows="3">{{ \App\Models\Setting::get('about_story_desc_1_en') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'الفقرة الثانية (عربي)' : 'Paragraph 2 (Arabic)' }}</label>
                                <textarea class="form-control" name="about_story_desc_2_ar" rows="3">{{ \App\Models\Setting::get('about_story_desc_2_ar') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'الفقرة الثانية (إنجليزي)' : 'Paragraph 2 (English)' }}</label>
                                <textarea class="form-control" name="about_story_desc_2_en" rows="3">{{ \App\Models\Setting::get('about_story_desc_2_en') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'صورة القصة' : 'Story Image' }}</label>
                                <div class="d-flex align-items-center gap-3">
                                    <img id="about-story-preview" src="{{ \App\Models\Setting::get('about_story_image') ? asset(\App\Models\Setting::get('about_story_image')) : asset('images/logo.png') }}" style="height: 64px; width: 96px; object-fit: cover; border-radius: 10px; border: 1px solid var(--border-light);" alt="Story Image">
                                    <input type="file" name="about_story_image" class="form-control text-xs" accept="image/*" onchange="previewImage(this, '#about-story-preview')">
                                </div>
                            </div>
                        </div>

                        <hr class="my-4" style="border-color: var(--border-light);">
                        <h6 class="font-bold text-xs text-uppercase text-primary mb-3">
                            <i class="fa-solid fa-bullseye me-1"></i> {{ app()->getLocale() == 'ar' ? 'الرسالة (Mission)' : 'Our Mission' }}
                        </h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'عنوان الرسالة (عربي)' : 'Mission Title (Arabic)' }}</label>
                                <input type="text" class="form-control" name="mission_title_ar" value="{{ \App\Models\Setting::get('mission_title_ar') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'عنوان الرسالة (إنجليزي)' : 'Mission Title (English)' }}</label>
                                <input type="text" class="form-control" name="mission_title_en" value="{{ \App\Models\Setting::get('mission_title_en') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'وصف الرسالة (عربي)' : 'Mission Description (Arabic)' }}</label>
                                <textarea class="form-control" name="mission_desc_ar" rows="3">{{ \App\Models\Setting::get('mission_desc_ar') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'وصف الرسالة (إنجليزي)' : 'Mission Description (English)' }}</label>
                                <textarea class="form-control" name="mission_desc_en" rows="3">{{ \App\Models\Setting::get('mission_desc_en') }}</textarea>
                            </div>
                        </div>

                        <hr class="my-4" style="border-color: var(--border-light);">
                        <h6 class="font-bold text-xs text-uppercase text-primary mb-3">
                            <i class="fa-solid fa-gem me-1"></i> {{ app()->getLocale() == 'ar' ? 'قيمنا الأساسية (1 - 4)' : 'Core Values (1 - 4)' }}
                        </h6>
                        <div class="row g-3">
                            @for($i = 1; $i <= 4; $i++)
                                <div class="col-lg-6">
                                    <div class="p-3 rounded-xl border h-100" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                                        <div class="font-bold text-xs text-primary mb-2">{{ app()->getLocale() == 'ar' ? "القيمة #{$i}" : "Value #{$i}" }}</div>
                                        <div class="row g-2">
                                            <div class="col-12">
                                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'الأيقونة (Font Awesome class)' : 'Icon Class' }}</label>
                                                <input type="text" class="form-control text-xs font-mono" dir="ltr" name="value_{{ $i }}_icon" value="{{ \App\Models\Setting::get("value_{$i}_icon") }}" placeholder="fas fa-star">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'العنوان (عربي)' : 'Title (AR)' }}</label>
                                                <input type="text" class="form-control text-xs" name="value_{{ $i }}_title_ar" value="{{ \App\Models\Setting::get("value_{$i}_title_ar") }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'العنوان (إنجليزي)' : 'Title (EN)' }}</label>
                                                <input type="text" class="form-control text-xs" name="value_{{ $i }}_title_en" value="{{ \App\Models\Setting::get("value_{$i}_title_en") }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'الوصف (عربي)' : 'Desc (AR)' }}</label>
                                                <textarea class="form-control text-xs" name="value_{{ $i }}_desc_ar" rows="2">{{ \App\Models\Setting::get("value_{$i}_desc_ar") }}</textarea>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label font-bold text-xs">{{ app()->getLocale() == 'ar' ? 'الوصف (إنجليزي)' : 'Desc (EN)' }}</label>
                                                <textarea class="form-control text-xs" name="value_{{ $i }}_desc_en" rows="2">{{ \App\Models\Setting::get("value_{$i}_desc_en") }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Save Bar -->
            <input type="hidden" name="admin_confirm_password" id="adminConfirmPasswordInput" value="">
            <div class="p-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: var(--bg-input); border-color: var(--border-light) !important;">
                <small class="text-muted text-xs">
                    <i class="fa-solid fa-lock text-primary me-1"></i>
                    {{ app()->getLocale() == 'ar' ? 'سيُطلب منك إدخال كلمة مرور حسابك لتأكيد أي تعديل في الإعدادات.' : 'You will be asked for your admin password to confirm any settings changes.' }}
                </small>
                <button type="submit" class="btn btn-primary" id="saveSettingsBtn">
                    <i class="fa-solid fa-save me-1"></i> {{ app()->getLocale() == 'ar' ? 'حفظ كافة التغييرات' : 'Save All Changes' }}
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function previewImage(input, selector) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $(selector).attr('src', e.target.result);
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('settings-form');
        const passInput = document.getElementById('adminConfirmPasswordInput');
        if (!form || !passInput) return;

        let confirmed = false;

        form.addEventListener('submit', function (e) {
            if (confirmed) {
                confirmed = false;
                return;
            }
            e.preventDefault();

            const isAr = {{ app()->getLocale() == 'ar' ? 'true' : 'false' }};

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: isAr ? 'تأكيد الهوية لحفظ الإعدادات' : 'Confirm Admin Password',
                    text: isAr
                        ? 'أدخل كلمة مرور حسابك لتأكيد تطبيق التغييرات على إعدادات المنصة:'
                        : 'Please enter your admin password to confirm saving settings changes:',
                    input: 'password',
                    inputPlaceholder: isAr ? 'كلمة مرور المشرف' : 'Admin password',
                    inputAttributes: {
                        autocapitalize: 'off',
                        autocorrect: 'off',
                        autocomplete: 'current-password'
                    },
                    showCancelButton: true,
                    confirmButtonText: isAr ? 'تأكيد وحفظ' : 'Confirm & Save',
                    cancelButtonText: isAr ? 'إلغاء' : 'Cancel',
                    confirmButtonColor: '#2563eb',
                    preConfirm: (password) => {
                        if (!password || !password.trim()) {
                            Swal.showValidationMessage(isAr ? 'يرجى إدخال كلمة المرور.' : 'Password is required.');
                            return false;
                        }
                        return password;
                    }
                }).then((result) => {
                    if (result.isConfirmed && result.value) {
                        passInput.value = result.value;
                        confirmed = true;
                        form.submit();
                    }
                });
            } else {
                const pwd = window.prompt(isAr ? 'أدخل كلمة مرور المشرف لتأكيد الحفظ:' : 'Enter admin password to confirm:');
                if (pwd && pwd.trim()) {
                    passInput.value = pwd;
                    confirmed = true;
                    form.submit();
                }
            }
        });

        @if($errors->has('admin_confirm_password'))
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: {{ app()->getLocale() == 'ar' ? "'فشل التحقق'" : "'Verification Failed'" }},
                    text: @json($errors->first('admin_confirm_password')),
                    confirmButtonColor: '#dc2626'
                });
            }
        @endif

        function attachSettingsTranslateBtn($source, $target, targetLang) {
            if ($source.data('has-settings-translate')) return;
            const $label = $source.closest('[class*="col-"]').find('label.form-label').first();
            if (!$label.length) return;

            $source.data('has-settings-translate', true);
            $label.addClass('d-flex justify-content-between align-items-center flex-wrap gap-1');

            const isToEn = targetLang === 'en';
            const $btn = $('<button>', {
                type: 'button',
                class: 'settings-v2-translate-btn',
                title: isToEn ? 'ترجمة تلقائية للإنجليزية' : 'ترجمة تلقائية للعربية'
            }).html(
                '<i class="fa-solid fa-language"></i>' +
                '<span>' + (isToEn ? 'ترجمة EN' : 'ترجمة AR') + '</span>' +
                '<span>' + (isToEn ? '🇬🇧' : '🇸🇦') + '</span>'
            );

            $btn.on('click', function () {
                const text = ($source.val() || '').trim();
                if (!text) {
                    if (window.Notify && Notify.warning) {
                        Notify.warning(isToEn ? 'يرجى كتابة نص للترجمة أولاً' : 'Please type text to translate first');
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
                            if (window.Notify && Notify.success) {
                                Notify.success(isToEn ? 'تمت الترجمة بنجاح' : 'Translated successfully');
                            }
                        } else if (window.Notify && Notify.error) {
                            Notify.error(response.message || 'Translation failed');
                        }
                    },
                    error: function () {
                        if (window.Notify && Notify.error) {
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

            $label.append($btn);
        }

        $('input[name$="_ar"], textarea[name$="_ar"]').each(function () {
            const $ar = $(this);
            const nameAr = $ar.attr('name');
            const nameEn = nameAr.replace(/_ar$/, '_en');
            const $en = $('[name="' + nameEn + '"]').first();
            if ($en.length) {
                attachSettingsTranslateBtn($ar, $en, 'en');
                attachSettingsTranslateBtn($en, $ar, 'ar');
            }
        });
    });
</script>
<style>
    .settings-v2-translate-btn {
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
    .settings-v2-translate-btn:hover {
        background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
        transform: translateY(-1px);
    }
    .settings-v2-translate-btn.is-success {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    }
    .settings-v2-translate-btn:disabled {
        opacity: 0.75;
        cursor: wait;
    }
</style>
@include('admin.settings.partials.email_whitelist_scripts')
@endpush
