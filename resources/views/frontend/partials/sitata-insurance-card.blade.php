@php
    $isAr = app()->getLocale() === 'ar';
    $iconClass = $iconClass ?? 'fas fa-shield-alt';
    $iconGradient = $iconGradient ?? 'linear-gradient(135deg, #0284c7 0%, #0369a1 100%)';
@endphp

<div class="fe-insurance-component" id="insuranceSection">
    <div class="fe-insurance-card">
        {{-- Header --}}
        <div class="fe-ins-header">
            <div class="fe-ins-header-main">
                <div class="fe-ins-shield-icon" style="background: {{ $iconGradient }};">
                    <i class="{{ $iconClass }}"></i>
                </div>
                <div class="fe-ins-titles">
                    <div class="fe-ins-title-row">
                        <h4 class="fe-ins-title" id="sitataProductName">
                            {{ $isAr ? 'تأمين وحماية السفر الدولي' : 'International Travel Protection' }}
                        </h4>
                        <span class="fe-ins-badge" id="sitataProviderBadge">
                            <i class="fas fa-shield-alt me-1"></i> {{ $isAr ? 'مقدم عبر Sitata' : 'Powered by Sitata' }}
                        </span>
                        <span class="fe-ins-badge" id="sitataSchengenBadge" style="display:none; background:#dcfce7; color:#166534;">
                            <i class="fas fa-passport me-1"></i> {{ $isAr ? 'مطابق لتأشيرة شنغن' : 'Schengen Compliant' }}
                        </span>
                    </div>
                    <p class="fe-ins-subtitle" id="sitataProductSubtitle">
                        {{ $isAr
                            ? 'تأمين سفر اختياري منفصل عن سعر الحجز، مُسعّر ومُصدر مباشرة عبر Sitata ومكتتبي التأمين المعتمدين.'
                            : 'Optional travel protection separate from your booking fare, priced and underwritten directly via Sitata.' }}
                    </p>
                </div>
            </div>
            <div class="fe-ins-price-pill">
                <span class="fe-ins-price-label">{{ $isAr ? 'الإجمالي شامل الضرائب' : 'Total incl. taxes' }}</span>
                <span class="fe-ins-price-val" id="insurancePriceDisplay">
                    <span class="spinner-border spinner-border-sm text-primary" role="status" style="width: 12px; height: 12px; border-width: 2px;"></span>
                    <span class="fs-12 text-muted ms-1">{{ __('Calculating...') }}</span>
                </span>
                <span class="fe-ins-price-unit" id="sitataPriceUnit">{{ $isAr ? '/ للمسافر' : '/ traveler' }}</span>
            </div>
        </div>

        {{-- Unavailable Notice (Fail-Closed if Sitata cannot quote this route/dates) --}}
        <div id="sitataUnavailableNotice" style="display:none; background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:12px; padding:12px 16px; margin-bottom:16px; font-size:0.88rem; font-weight:600;">
            <i class="fas fa-info-circle me-1"></i>
            <span id="sitataUnavailableMsg">{{ $isAr ? 'تأمين السفر غير متاح حالياً لهذه الرحلة، يمكنك متابعة حجزك بشكل طبيعي.' : 'Travel protection is currently unavailable for this itinerary. You may continue your booking normally.' }}</span>
        </div>

        {{-- Dynamic Benefits Grid (Verbatim from Sitata API) --}}
        <div class="fe-ins-benefits-grid" id="sitataBenefitsGrid">
            <div class="fe-ins-benefit-item">
                <div class="fe-ins-benefit-icon"><i class="fas fa-spinner fa-spin"></i></div>
                <div class="fe-ins-benefit-text">{{ $isAr ? 'جارٍ تحميل تفاصيل التغطية والمزايا الرسمية من Sitata...' : 'Loading official coverage details from Sitata...' }}</div>
            </div>
        </div>

        {{-- Mandatory Pre-Purchase Documents & Disclaimer (Sitata Pre-Launch Checklist) --}}
        <div id="sitataDisclosureBox" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:14px; padding:14px 16px; margin:14px 0 18px;">
            <div id="sitataDocumentsWrapper" style="display:none; margin-bottom:10px;">
                <div style="font-size:0.82rem; font-weight:800; color:#0f172a; margin-bottom:8px;">
                    <i class="fas fa-file-pdf text-danger me-1"></i>
                    {{ $isAr ? 'مستندات وثيقة التأمين الرسمية (يرجى مراجعتها قبل الشراء):' : 'Official Policy Documents (please review before purchase):' }}
                </div>
                <div id="sitataDocumentsList" style="display:flex; flex-wrap:wrap; gap:8px;"></div>
            </div>

            <div id="sitataDisclaimerWrapper" style="display:none; font-size:0.78rem; line-height:1.65; color:#475569; border-top:1px dashed #cbd5e1; padding-top:10px; margin-top:8px;">
                <strong style="color:#0f172a; display:block; margin-bottom:3px;">
                    {{ $isAr ? 'إخلاء المسؤولية وشروط التغطية:' : 'Important Disclaimer & Disclosures:' }}
                </strong>
                <span id="sitataDisclaimerText"></span>
            </div>

            <div id="sitataRefundWindowNote" style="display:none; font-size:0.76rem; color:#0369a1; margin-top:8px; font-weight:600;">
                <i class="fas fa-undo-alt me-1"></i>
                <span id="sitataRefundWindowText"></span>
            </div>
        </div>

        {{-- Selectable Opt-In Choices (Neutral decline, never pre-selected) --}}
        <div class="fe-ins-options">
            <label class="fe-ins-option-card" id="optAddInsuranceWrapper">
                <div class="fe-ins-opt-left">
                    <input type="radio" name="include_insurance" value="1" id="optAddInsurance" class="fe-ins-radio" disabled>
                    <div class="fe-ins-opt-info">
                        <span class="fe-ins-opt-title" id="sitataOptAddTitle">
                            {{ $isAr ? 'نعم، أرغب بإضافة تأمين السفر لجميع المسافرين' : 'Yes, add travel protection for all travelers' }}
                        </span>
                        <span class="fe-ins-opt-desc" id="sitataTaxBreakdown">
                            {{ $isAr ? 'السعر يشمل جميع الضرائب والرسوم الرسمية — تسليم الوثيقة إلكترونياً' : 'Price includes all applicable taxes & fees — electronic policy delivery' }}
                        </span>
                    </div>
                </div>
                <div class="fe-ins-opt-price" id="insuranceTotalOptionPrice">
                    <span class="spinner-border spinner-border-sm text-primary me-1" role="status" style="width: 12px; height: 12px; border-width: 2px;"></span>
                    <span class="fs-12 text-muted">{{ __('Calculating...') }}</span>
                </div>
            </label>

            {{-- Mandatory Affirmative Consent Checkbox (Shown & Required only when Opt-In is selected) --}}
            <div id="sitataConsentBox" style="display:none; background:#eff6ff; border:1px solid #93c5fd; border-radius:12px; padding:12px 14px; margin:8px 0;">
                <label style="display:flex; align-items:flex-start; gap:10px; cursor:pointer; margin:0; font-size:0.84rem; color:#1e3a8a; font-weight:600; line-height:1.55;">
                    <input type="checkbox" name="insurance_consent" value="1" id="insuranceConsentCheckbox" style="margin-top:4px; width:17px; height:17px; accent-color:#0284c7; flex-shrink:0;">
                    <span>
                        {{ $isAr
                            ? 'أقرّ بأنني قرأت ووافقت على إخلاء المسؤولية ومستندات وثيقة التأمين أعلاه، وأفهم أن التأمين اختياري ومُكتتب عبر Sitata وأن استلام الوثيقة سيكون إلكترونياً.'
                            : 'I confirm that I have read and accepted the disclaimer and policy documents above, understand this protection is optional and underwritten via Sitata, and consent to electronic document delivery.' }}
                    </span>
                </label>
            </div>

            <label class="fe-ins-option-card selected" id="optNoInsuranceWrapper">
                <div class="fe-ins-opt-left">
                    <input type="radio" name="include_insurance" value="0" id="optNoInsurance" checked class="fe-ins-radio">
                    <div class="fe-ins-opt-info">
                        <span class="fe-ins-opt-title" style="color: #475569; font-weight: 700;">
                            {{ $isAr ? 'لا شكراً، المتابعة بدون تأمين سفر' : 'No thanks, continue without travel protection' }}
                        </span>
                    </div>
                </div>
            </label>
        </div>

        <input type="hidden" name="insurance_quote_id" id="hiddenInsuranceQuoteId" value="">
        <input type="hidden" name="insurance_amount" id="hiddenInsuranceAmount" value="0">
    </div>
</div>

<script>
(function() {
    const isAr = {{ $isAr ? 'true' : 'false' }};

    window.renderSitataInsuranceQuote = function(res) {
        if (!res || !res.success) {
            window.handleSitataInsuranceUnavailable(res && res.message ? res.message : null);
            return;
        }

        const currency = res.currency || 'SAR';
        const uPrice = parseFloat(res.unit_price) || 0;
        const sPrice = parseFloat(res.selling_price) || 0;
        const basePrem = parseFloat(res.base_premium) || 0;
        const taxes = parseFloat(res.taxes) || 0;

        // Enable Add Insurance radio
        const addRadio = document.getElementById('optAddInsurance');
        if (addRadio) addRadio.disabled = false;

        const unavail = document.getElementById('sitataUnavailableNotice');
        if (unavail) unavail.style.display = 'none';

        // Product Name & Schengen badge
        const nameEl = document.getElementById('sitataProductName');
        if (nameEl && res.product_name) {
            nameEl.textContent = res.product_name;
        }
        const schengenEl = document.getElementById('sitataSchengenBadge');
        if (schengenEl) {
            schengenEl.style.display = res.schengen_compliant ? 'inline-flex' : 'none';
        }

        // Exact Sitata total price display (inclusive of taxes)
        const unitEl = document.getElementById('insurancePriceDisplay');
        if (unitEl) unitEl.textContent = uPrice.toFixed(2) + ' ' + currency;

        const optPriceEl = document.getElementById('insuranceTotalOptionPrice');
        if (optPriceEl) optPriceEl.textContent = '+ ' + sPrice.toFixed(2) + ' ' + currency;

        const quoteIdEl = document.getElementById('hiddenInsuranceQuoteId');
        if (quoteIdEl) quoteIdEl.value = res.quote_id || '';

        const taxEl = document.getElementById('sitataTaxBreakdown');
        if (taxEl) {
            if (taxes > 0) {
                taxEl.textContent = isAr
                    ? ('شامل الضرائب (' + basePrem.toFixed(2) + ' قسط + ' + taxes.toFixed(2) + ' ضريبة ' + currency + ') — تسليم إلكتروني')
                    : ('Includes taxes (' + basePrem.toFixed(2) + ' premium + ' + taxes.toFixed(2) + ' tax ' + currency + ') — electronic delivery');
            } else {
                taxEl.textContent = isAr
                    ? 'الإجمالي شامل جميع الرسوم والضرائب — تسليم إلكتروني فوري للوثيقة'
                    : 'Total includes all applicable taxes & fees — instant electronic delivery';
            }
        }

        // Render Sitata official benefits safely (DOM textContent, no raw innerHTML)
        const grid = document.getElementById('sitataBenefitsGrid');
        if (grid) {
            grid.innerHTML = '';
            const benefits = Array.isArray(res.benefits) ? res.benefits : [];
            const shown = benefits.slice(0, 6);

            if (shown.length === 0) {
                const emptyItem = document.createElement('div');
                emptyItem.className = 'fe-ins-benefit-item';
                emptyItem.textContent = isAr
                    ? 'راجع مستندات الوثيقة الرسمية أدناه للاطلاع على كامل تفاصيل التغطية.'
                    : 'Please review the official policy documents below for full coverage details.';
                grid.appendChild(emptyItem);
            } else {
                shown.forEach(function(b) {
                    const item = document.createElement('div');
                    item.className = 'fe-ins-benefit-item';

                    const iconWrap = document.createElement('div');
                    iconWrap.className = 'fe-ins-benefit-icon';
                    const ic = document.createElement('i');
                    ic.className = 'fas fa-check-circle';
                    iconWrap.appendChild(ic);

                    const textWrap = document.createElement('div');
                    textWrap.className = 'fe-ins-benefit-text';
                    const titleStrong = document.createElement('strong');
                    titleStrong.textContent = b.title || '';
                    textWrap.appendChild(titleStrong);

                    if (b.limit) {
                        const sep = document.createTextNode(' — ');
                        const limSpan = document.createElement('span');
                        limSpan.style.color = '#0369a1';
                        limSpan.style.fontWeight = '700';
                        limSpan.textContent = b.limit + (b.excess ? ' (' + b.excess + ')' : '');
                        textWrap.appendChild(sep);
                        textWrap.appendChild(limSpan);
                    }

                    item.appendChild(iconWrap);
                    item.appendChild(textWrap);
                    grid.appendChild(item);
                });
            }
        }

        // Render Mandatory Pre-Purchase Documents & Disclaimer
        const discBox = document.getElementById('sitataDisclosureBox');
        const docsWrap = document.getElementById('sitataDocumentsWrapper');
        const docsList = document.getElementById('sitataDocumentsList');
        const discWrap = document.getElementById('sitataDisclaimerWrapper');
        const discText = document.getElementById('sitataDisclaimerText');
        const refWrap = document.getElementById('sitataRefundWindowNote');
        const refText = document.getElementById('sitataRefundWindowText');

        let hasDisclosure = false;

        if (docsList) {
            docsList.innerHTML = '';
            const docs = Array.isArray(res.documents) ? res.documents : [];
            if (docs.length > 0) {
                hasDisclosure = true;
                if (docsWrap) docsWrap.style.display = 'block';
                docs.forEach(function(doc) {
                    if (!doc || !doc.url) return;
                    const a = document.createElement('a');
                    a.href = doc.url;
                    a.target = '_blank';
                    a.rel = 'noopener noreferrer';
                    a.style.cssText = 'display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;background:#ffffff;border:1px solid #cbd5e1;color:#0369a1;font-size:0.8rem;font-weight:700;text-decoration:none;';
                    const icon = document.createElement('i');
                    icon.className = 'fas fa-external-link-alt';
                    icon.style.fontSize = '0.72rem';
                    const lbl = document.createElement('span');
                    lbl.textContent = doc.name || (isAr ? 'مستند الوثيقة' : 'Policy Document');
                    a.appendChild(icon);
                    a.appendChild(lbl);
                    docsList.appendChild(a);
                });
            } else if (docsWrap) {
                docsWrap.style.display = 'none';
            }
        }

        if (res.disclaimer && String(res.disclaimer).trim() !== '') {
            hasDisclosure = true;
            if (discWrap) discWrap.style.display = 'block';
            if (discText) discText.textContent = res.disclaimer;
        } else {
            hasDisclosure = true;
            if (discWrap) discWrap.style.display = 'block';
            if (discText) {
                discText.textContent = isAr
                    ? 'يتم توفير هذه التغطية وتحديد شروطها واستثناءاتها مباشرة عبر Sitata ومكتتبي التأمين المعتمدين. تخضع جميع المطالبات لشروط وثيقة التأمين المرفقة أعلاه.'
                    : 'This travel protection is provided and underwritten via Sitata and its licensed underwriting partners. Coverage, limits, and exclusions are governed by the official policy documents linked above.';
            }
        }

        if (res.refund_window && parseInt(res.refund_window, 10) > 0) {
            hasDisclosure = true;
            if (refWrap) refWrap.style.display = 'block';
            if (refText) {
                refText.textContent = isAr
                    ? ('فترة الإلغاء والاسترداد المتاحة وفق شروط الوثيقة: ' + res.refund_window + ' يوماً من تاريخ الشراء (قبل بدء السفر).')
                    : ('Cooling-off / refund review window per policy wording: ' + res.refund_window + ' days from purchase (prior to departure).');
            }
        } else if (refWrap) {
            refWrap.style.display = 'none';
        }

        if (discBox) discBox.style.display = hasDisclosure ? 'block' : 'none';

        if (typeof window.syncSitataConsentVisibility === 'function') {
            window.syncSitataConsentVisibility();
        }
    };

    window.syncSitataConsentVisibility = function() {
        const addRadio = document.getElementById('optAddInsurance');
        const consentBox = document.getElementById('sitataConsentBox');
        const consentCb = document.getElementById('insuranceConsentCheckbox');
        const wantIns = !!(addRadio && addRadio.checked && !addRadio.disabled);

        if (consentBox) {
            consentBox.style.display = wantIns ? 'block' : 'none';
        }
        if (consentCb) {
            consentCb.required = wantIns;
            if (!wantIns) {
                consentCb.checked = false;
            }
        }
    };

    window.handleSitataInsuranceUnavailable = function(msg) {
        const addRadio = document.getElementById('optAddInsurance');
        const noRadio = document.getElementById('optNoInsurance');
        if (addRadio) {
            addRadio.checked = false;
            addRadio.disabled = true;
        }
        if (noRadio) noRadio.checked = true;

        const addWrap = document.getElementById('optAddInsuranceWrapper');
        const noWrap = document.getElementById('optNoInsuranceWrapper');
        if (addWrap) addWrap.classList.remove('selected');
        if (noWrap) noWrap.classList.add('selected');

        window.syncSitataConsentVisibility();

        const unitEl = document.getElementById('insurancePriceDisplay');
        if (unitEl) unitEl.textContent = '--';
        const optEl = document.getElementById('insuranceTotalOptionPrice');
        if (optEl) optEl.textContent = isAr ? 'غير متاح' : 'Unavailable';

        const grid = document.getElementById('sitataBenefitsGrid');
        if (grid) grid.style.display = 'none';

        const discBox = document.getElementById('sitataDisclosureBox');
        if (discBox) discBox.style.display = 'none';

        const unavail = document.getElementById('sitataUnavailableNotice');
        const unavailMsg = document.getElementById('sitataUnavailableMsg');
        if (unavail) unavail.style.display = 'block';
        if (unavailMsg && msg) unavailMsg.textContent = msg;
    };

    // Listen to native DOM change AND wrapper clicks
    document.addEventListener('change', function(e) {
        if (e.target && e.target.name === 'include_insurance') {
            window.syncSitataConsentVisibility();
        }
    });

    document.addEventListener('click', function(e) {
        if (e.target && (e.target.closest('#optAddInsuranceWrapper') || e.target.closest('#optNoInsuranceWrapper'))) {
            setTimeout(window.syncSitataConsentVisibility, 0);
        }
    });

    // Also bind to jQuery .trigger('change') events used by booking pages & draft restore
    document.addEventListener('DOMContentLoaded', function() {
        if (window.jQuery) {
            window.jQuery(document).on('change', 'input[name="include_insurance"]', function() {
                window.syncSitataConsentVisibility();
            });
        }
        window.syncSitataConsentVisibility();
        setTimeout(window.syncSitataConsentVisibility, 400);
    });
})();
</script>
