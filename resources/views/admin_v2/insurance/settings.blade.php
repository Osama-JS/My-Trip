@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'إعدادات ربط التأمين Sitata' : 'Sitata Travel Insurance Settings')

@section('content')
@php $isAr = app()->getLocale() === 'ar'; @endphp
<div class="container-fluid p-0">

    <!-- Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.4rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.15rem;">
                {{ $isAr ? 'إعدادات ربط التأمين الدولي (Sitata API v2)' : 'Sitata Travel Insurance Settings (API v2)' }}
            </h1>
            <span style="color: var(--text-muted); font-size: 0.8rem;">
                {{ $isAr ? 'إدارة بيئتي الاختبار (Staging) والإنتاج (Live) بمفاتيح مشفّرة بالكامل وتسعير مباشر من Sitata.' : 'Manage encrypted Staging & Production Sitata API v2 credentials with live pricing & policy issuance.' }}
            </span>
        </div>

        <div style="display: flex; gap: 0.6rem;">
            <a href="{{ route('admin.insurance.profits') }}" class="btn btn-secondary" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-chart-line me-1"></i> {{ $isAr ? 'تقرير العمولات' : 'Profits' }}
            </a>
            <a href="{{ route('admin.insurance.index') }}" class="btn btn-primary" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-shield-halved me-1"></i> {{ $isAr ? 'وثائق التأمين' : 'Policies' }}
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success d-flex align-items-center gap-2 mb-4" style="border-radius: var(--radius-md);">
            <i class="fa-solid fa-circle-check fa-lg"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" style="border-radius: var(--radius-md);">
            <i class="fa-solid fa-circle-xmark fa-lg"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger mb-4" style="border-radius: var(--radius-md);">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.insurance.settings.update') }}" method="POST" id="insuranceSettingsForm">
        @csrf
        <div class="row g-4">
            <!-- Left: Environment & Encrypted Credentials -->
            <div class="col-lg-7">
                <div class="admin-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                        <h6 style="margin: 0; font-weight: 800; color: var(--text-main);">
                            <i class="fa-solid fa-sliders text-primary me-2"></i>
                            {{ $isAr ? 'الحالة والبيئة الفعّالة' : 'Status & Active Environment' }}
                        </h6>
                        <span class="badge {{ ($settings['sitata_active_mode'] ?? 'staging') === 'live' ? 'bg-success' : 'bg-warning text-dark' }}" style="font-size: 0.8rem; padding: 6px 12px;">
                            {{ ($settings['sitata_active_mode'] ?? 'staging') === 'live' ? ($isAr ? 'الإنتاج (LIVE)' : 'PRODUCTION (LIVE)') : ($isAr ? 'الاختبار (STAGING)' : 'STAGING') }}
                        </span>
                    </div>

                    <!-- Global Toggle (Auto-saves immediately via AJAX & also submitted with form) -->
                    <div class="p-3 rounded mb-3 d-flex justify-content-between align-items-center" style="background: var(--bg-body); border: 1px solid var(--border-light);">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <strong style="color: var(--text-main); font-size: 0.9rem;">
                                    {{ $isAr ? 'تفعيل عرض وبيع التأمين في المنصة' : 'Enable Travel Insurance Across Platform' }}
                                </strong>
                                <span id="insuranceStatusBadge" class="badge {{ ($settings['insurance_enabled'] ?? '1') == '1' ? 'bg-success' : 'bg-secondary' }}" style="font-size: 0.72rem;">
                                    {{ ($settings['insurance_enabled'] ?? '1') == '1' ? ($isAr ? 'مفعّل' : 'Enabled') : ($isAr ? 'معطّل' : 'Disabled') }}
                                </span>
                            </div>
                            <small class="text-muted">
                                {{ $isAr ? 'يظهر خيار التأمين الحي من Sitata في حجوزات الطيران والفنادق والباقات السياحية (الموقع + التطبيق) — يُحفظ التبديل فوراً.' : 'Shows live Sitata travel protection across flights, hotels, and tour packages (Web + App) — saves immediately on toggle.' }}
                            </small>
                        </div>
                        <div class="form-check form-switch m-0">
                            <input type="hidden" name="insurance_enabled" value="0">
                            <input class="form-check-input" type="checkbox" name="insurance_enabled" value="1" id="insurance_enabled" {{ ($settings['insurance_enabled'] ?? '1') == '1' ? 'checked' : '' }} style="width: 2.5em; height: 1.35em; cursor: pointer;">
                        </div>
                    </div>

                    <!-- Active Mode Selector -->
                    <div class="mb-4">
                        <label class="form-label font-bold text-sm">{{ $isAr ? 'البيئة الفعّالة حالياً' : 'Active Environment' }}</label>
                        <select name="sitata_active_mode" class="form-select">
                            <option value="staging" {{ ($settings['sitata_active_mode'] ?? 'staging') === 'staging' ? 'selected' : '' }}>
                                {{ $isAr ? 'بيئة الاختبار (Staging — staging.sitata.com)' : 'Staging Environment (staging.sitata.com)' }}
                            </option>
                            <option value="live" {{ ($settings['sitata_active_mode'] ?? 'staging') === 'live' ? 'selected' : '' }}>
                                {{ $isAr ? 'بيئة الإنتاج الحية (Production — www.sitata.com)' : 'Production Live Environment (www.sitata.com)' }}
                            </option>
                        </select>
                    </div>

                    <!-- Connection Result Box -->
                    <div id="testResultBox" style="display: none; margin-bottom: 1.25rem;"></div>

                    <!-- Staging Credentials -->
                    <div class="p-3 rounded mb-4" style="background: var(--bg-body); border: 1px solid var(--border-light);">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <strong style="color: #b45309;">
                                <i class="fa-solid fa-flask me-1"></i>
                                {{ $isAr ? 'بيانات بيئة الاختبار (Staging)' : 'Staging Credentials' }}
                            </strong>
                            <button type="button" class="btn btn-sm btn-outline-warning btn-test-sitata" data-mode="staging" style="font-weight: 700;">
                                <i class="fa-solid fa-satellite-dish me-1"></i> {{ $isAr ? 'فحص Staging' : 'Test Staging' }}
                            </button>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-sm fw-bold">{{ $isAr ? 'معرّف المنظمة (Organization ID)' : 'Organization ID' }}</label>
                            <input type="text" name="sitata_staging_organization_id" id="stagingOrgId" class="form-control" value="{{ old('sitata_staging_organization_id', $settings['sitata_staging_organization_id'] ?? '') }}" dir="ltr">
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-sm fw-bold">
                                {{ $isAr ? 'المفتاح السري (Private API Token)' : 'Private API Token' }}
                                @if(!empty($settings['sitata_staging_has_key']))
                                    <span class="badge bg-success ms-1">{{ $isAr ? 'محفوظ ومشفّر' : 'Saved & Encrypted' }}</span>
                                @endif
                            </label>
                            <input type="password" name="sitata_staging_api_key" id="stagingApiKey" class="form-control" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="{{ !empty($settings['sitata_staging_has_key']) ? ($isAr ? 'اتركه فارغاً للإبقاء على المفتاح المشفّر الحالي' : 'Leave blank to keep existing encrypted key') : '' }}" dir="ltr">
                        </div>

                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label text-sm fw-bold">{{ $isAr ? 'المفتاح العام (Public Token)' : 'Public Token' }}</label>
                                <input type="text" name="sitata_staging_public_token" class="form-control" value="{{ old('sitata_staging_public_token', $settings['sitata_staging_public_token'] ?? '') }}" dir="ltr">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-sm fw-bold">{{ $isAr ? 'رابط API' : 'API Base URL' }}</label>
                                <input type="text" name="sitata_staging_api_url" id="stagingApiUrl" class="form-control" value="{{ old('sitata_staging_api_url', $settings['sitata_staging_api_url'] ?? 'https://staging.sitata.com/api/v2') }}" dir="ltr">
                            </div>
                        </div>
                    </div>

                    <!-- Production (Live) Credentials -->
                    <div class="p-3 rounded" style="background: var(--bg-body); border: 1px solid rgba(16,185,129,0.35);">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <strong style="color: #047857;">
                                <i class="fa-solid fa-shield-check me-1"></i>
                                {{ $isAr ? 'بيانات بيئة الإنتاج الحية (Production / Live)' : 'Production (Live) Credentials' }}
                            </strong>
                            <button type="button" class="btn btn-sm btn-outline-success btn-test-sitata" data-mode="live" style="font-weight: 700;">
                                <i class="fa-solid fa-satellite-dish me-1"></i> {{ $isAr ? 'فحص Production' : 'Test Live' }}
                            </button>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-sm fw-bold">{{ $isAr ? 'معرّف المنظمة (Organization ID)' : 'Organization ID' }}</label>
                            <input type="text" name="sitata_live_organization_id" id="liveOrgId" class="form-control" value="{{ old('sitata_live_organization_id', $settings['sitata_live_organization_id'] ?? '') }}" dir="ltr">
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-sm fw-bold">
                                {{ $isAr ? 'المفتاح السري (Private API Token)' : 'Private API Token' }}
                                @if(!empty($settings['sitata_live_has_key']))
                                    <span class="badge bg-success ms-1">{{ $isAr ? 'محفوظ ومشفّر' : 'Saved & Encrypted' }}</span>
                                @endif
                            </label>
                            <input type="password" name="sitata_live_api_key" id="liveApiKey" class="form-control" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="{{ !empty($settings['sitata_live_has_key']) ? ($isAr ? 'اتركه فارغاً للإبقاء على المفتاح المشفّر الحالي' : 'Leave blank to keep existing encrypted key') : '' }}" dir="ltr">
                        </div>

                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label text-sm fw-bold">{{ $isAr ? 'المفتاح العام (Public Token)' : 'Public Token' }}</label>
                                <input type="text" name="sitata_live_public_token" class="form-control" value="{{ old('sitata_live_public_token', $settings['sitata_live_public_token'] ?? '') }}" dir="ltr">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-sm fw-bold">{{ $isAr ? 'رابط API' : 'API Base URL' }}</label>
                                <input type="text" name="sitata_live_api_url" id="liveApiUrl" class="form-control" value="{{ old('sitata_live_api_url', $settings['sitata_live_api_url'] ?? 'https://www.sitata.com/api/v2') }}" dir="ltr">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Compliance Info, Emergency Contacts & Admin Password Confirmation -->
            <div class="col-lg-5">
                <div class="admin-card p-4 mb-4">
                    <h6 style="margin: 0; font-weight: 800; color: var(--text-main); border-bottom: 1px solid var(--border-light); padding-bottom: 0.75rem; margin-bottom: 1rem;">
                        <i class="fa-solid fa-scale-balanced text-info me-2"></i>
                        {{ $isAr ? 'سياسة التسعير والعمولة الرسمية' : 'Official Pricing & Commission Policy' }}
                    </h6>

                    <div class="alert alert-info mb-3" style="font-size: 0.84rem; border-radius: 10px;">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        {{ $isAr
                            ? 'وفقاً لمتطلبات اعتماد Sitata، يتم عرض وتحصيل السعر الإجمالي الرسمي (total) شاملاً الضرائب كما يعود من Sitata مباشرة دون إضافة هوامش إضافية؛ بينما تُسجّل عمولة FlyVio تلقائياً من حقل splits العائد مع كل تسعيرة.'
                            : 'Per Sitata regulatory certification rules, the exact Sitata total (including all taxes) is displayed and charged to travelers without hidden markups; FlyVio commission is automatically recorded from Sitata splits.' }}
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-bold text-sm">{{ $isAr ? 'عملة التسعير' : 'Quote Currency' }}</label>
                        <select name="insurance_currency" class="form-select">
                            @foreach(['SAR', 'USD', 'EUR', 'GBP', 'AED'] as $cur)
                                <option value="{{ $cur }}" {{ ($settings['insurance_currency'] ?? 'SAR') === $cur ? 'selected' : '' }}>{{ $cur }}</option>
                            @endforeach
                        </select>
                    </div>

                    <h6 style="margin: 0; font-weight: 800; color: #ef4444; border-top: 1px solid var(--border-light); padding-top: 1rem; margin-top: 1rem; margin-bottom: 1rem;">
                        <i class="fa-solid fa-truck-medical text-danger me-2"></i>
                        {{ $isAr ? 'بيانات الطوارئ والمساعدة 24/7' : '24/7 Emergency Assistance Contacts' }}
                    </h6>

                    <div class="mb-3">
                        <label class="form-label font-bold text-sm">{{ $isAr ? 'رقم الطوارئ والمساعدة' : '24/7 Emergency Phone' }}</label>
                        <input type="text" name="insurance_emergency_phone" class="form-control" value="{{ old('insurance_emergency_phone', $settings['insurance_emergency_phone'] ?? '') }}" dir="ltr">
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-bold text-sm">{{ $isAr ? 'بريد المساعدة والمطالبات' : 'Assistance & Claims Email' }}</label>
                        <input type="email" name="insurance_emergency_email" class="form-control" value="{{ old('insurance_emergency_email', $settings['insurance_emergency_email'] ?? '') }}" dir="ltr">
                    </div>
                </div>

                <!-- Security Confirmation Card -->
                <div class="admin-card p-4" style="border: 1px solid rgba(239,68,68,0.25);">
                    <h6 style="margin: 0 0 0.75rem; font-weight: 800; color: var(--text-main);">
                        <i class="fa-solid fa-lock text-danger me-2"></i>
                        {{ $isAr ? 'تأكيد كلمة مرور المدير للحفظ' : 'Admin Password Confirmation' }}
                    </h6>
                    <div class="mb-3">
                        <input type="password" name="admin_password" class="form-control" required autocomplete="current-password" placeholder="{{ $isAr ? 'أدخل كلمة مرور حسابك الإداري لتأكيد التعديل' : 'Enter your admin password to confirm changes' }}">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-3" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 800; font-size: 1rem;">
                        <i class="fa-solid fa-save me-2"></i> {{ $isAr ? 'حفظ وتشفير إعدادات Sitata' : 'Save & Encrypt Sitata Settings' }}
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
    const isAr = {{ $isAr ? 'true' : 'false' }};
    const box = document.getElementById('testResultBox');

    // Instant AJAX save when toggling "Enable Travel Insurance Across Platform"
    const enabledSwitch = document.getElementById('insurance_enabled');
    const statusBadge = document.getElementById('insuranceStatusBadge');
    if (enabledSwitch) {
        enabledSwitch.addEventListener('change', function() {
            const desiredState = enabledSwitch.checked;
            enabledSwitch.disabled = true;

            fetch('{{ route("admin.insurance.settings.toggle-enabled") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ enabled: desiredState ? 1 : 0 })
            })
            .then(async function(r) {
                const data = await r.json();
                if (r.ok && data.success) {
                    const isOn = !!data.enabled;
                    enabledSwitch.checked = isOn;
                    if (statusBadge) {
                        statusBadge.className = 'badge ' + (isOn ? 'bg-success' : 'bg-secondary');
                        statusBadge.textContent = isOn ? (isAr ? 'مفعّل' : 'Enabled') : (isAr ? 'معطّل' : 'Disabled');
                    }
                    if (typeof Notify !== 'undefined') {
                        Notify.success(data.message);
                    }
                } else {
                    enabledSwitch.checked = !desiredState;
                    if (typeof Notify !== 'undefined') {
                        Notify.error(data.message || (isAr ? 'تعذر حفظ الحالة.' : 'Could not save status.'));
                    }
                }
            })
            .catch(function() {
                enabledSwitch.checked = !desiredState;
                if (typeof Notify !== 'undefined') {
                    Notify.error(isAr ? 'تعذر الاتصال بالخادم.' : 'Network error.');
                }
            })
            .finally(function() {
                enabledSwitch.disabled = false;
            });
        });
    }

    function renderAlert(type, title, details) {
        box.innerHTML = '';
        const div = document.createElement('div');
        div.className = 'alert alert-' + type + ' p-3 rounded';
        const strong = document.createElement('strong');
        strong.textContent = title;
        div.appendChild(strong);
        if (details) {
            const small = document.createElement('div');
            small.className = 'small mt-1';
            small.textContent = details;
            div.appendChild(small);
        }
        box.appendChild(div);
        box.style.display = 'block';
    }

    document.querySelectorAll('.btn-test-sitata').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const mode = btn.getAttribute('data-mode');
            const orgId = document.getElementById(mode + 'OrgId').value.trim();
            const apiKey = document.getElementById(mode + 'ApiKey').value.trim();
            const apiUrl = document.getElementById(mode + 'ApiUrl').value.trim();

            btn.disabled = true;
            renderAlert('info', isAr ? 'جارٍ فحص الاتصال الحي مع Sitata...' : 'Testing live Sitata API connection...', apiUrl);

            fetch('{{ route("admin.insurance.settings.test") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    mode: mode,
                    organization_id: orgId,
                    api_key: apiKey,
                    api_url: apiUrl
                })
            })
            .then(async function(r) {
                const data = await r.json();
                if (r.ok && data.success) {
                    const names = (data.products || []).map(p => p.name + ' (' + p.identifier + ')').join(', ');
                    const prepaid = data.prepaid ? (' | Prepaid: ' + (data.prepaid.enabled ? 'Enabled' : 'Disabled')) : '';
                    renderAlert('success', data.message, (names ? (isAr ? 'المنتجات المفعّلة: ' : 'Active products: ') + names : '') + prepaid);
                } else {
                    renderAlert('danger', isAr ? 'فشل الاتصال بـ Sitata' : 'Sitata Connection Failed', data.message || ('HTTP ' + r.status));
                }
            })
            .catch(function() {
                renderAlert('danger', isAr ? 'تعذر الاتصال بالخادم.' : 'Network error.');
            })
            .finally(function() {
                btn.disabled = false;
            });
        });
    });
});
</script>
@endpush
