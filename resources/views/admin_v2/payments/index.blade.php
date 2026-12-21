@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'سجلات المدفوعات وبوابات الدفع' : 'Payment Transactions')

@section('content')
@php
    $paidStatuses = ['paid', 'completed', 'approved', 'success'];
    $totalAmount = \App\Models\Payment::whereIn('status', $paidStatuses)->sum('amount');
    $totalCount = \App\Models\Payment::count();
    $successCount = \App\Models\Payment::whereIn('status', $paidStatuses)->count();
    $failedCount = \App\Models\Payment::whereIn('status', ['failed', 'pending'])->count();
@endphp

<div class="container-fluid p-0">
    <!-- Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">
                <i class="fa-solid fa-credit-card text-primary me-2"></i> {{ app()->getLocale() == 'ar' ? 'سجلات وعمليات الدفع الإلكتروني' : 'Payment Gateway Transactions' }}
            </h1>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0;">
                {{ app()->getLocale() == 'ar' ? 'متابعة كافة حركات الدفع عبر بوابات Moyasar، Tabby، والمحفظة الرقمية.' : 'Transaction records, raw API responses, and gateway settlement logs.' }}
            </p>
        </div>

        <div style="display: flex; gap: 0.6rem;">
            <a href="{{ route('admin.wallets.index') }}" class="btn btn-secondary" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-wallet me-1"></i> {{ app()->getLocale() == 'ar' ? 'المحافظ الرقمية' : 'Wallets' }}
            </a>
            <a href="{{ route('admin.bank-transfers.index') }}" class="btn btn-primary" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-building-columns me-1"></i> {{ app()->getLocale() == 'ar' ? 'التحويلات البنكية' : 'Bank Transfers' }}
            </a>
        </div>
    </div>

    <!-- Summary KPI Stat Cards -->
    <div class="stat-grid mb-4">
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ app()->getLocale() == 'ar' ? 'إجمالي المدفوعات الناجحة' : 'Total Transacted Volume' }}</div>
                <div class="stat-value text-success">{{ number_format($totalAmount, 2) }} <span style="font-size: 0.85rem; font-weight: 600; color: var(--text-muted);">SAR</span></div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-circle-check"></i> {{ app()->getLocale() == 'ar' ? 'مقبوضات ناجحة' : 'Settled' }}</div>
            </div>
            <div class="stat-icon icon-success">
                <i class="fa-solid fa-coins"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ app()->getLocale() == 'ar' ? 'إجمالي عدد العمليات' : 'Total Transactions' }}</div>
                <div class="stat-value">{{ number_format($totalCount) }}</div>
                <div class="stat-trend"><i class="fa-solid fa-receipt"></i> {{ app()->getLocale() == 'ar' ? 'كل المحاولات' : 'All transactions' }}</div>
            </div>
            <div class="stat-icon icon-primary">
                <i class="fa-solid fa-receipt"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ app()->getLocale() == 'ar' ? 'العمليات الناجحة' : 'Successful Payments' }}</div>
                <div class="stat-value text-primary">{{ number_format($successCount) }}</div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-check"></i> {{ app()->getLocale() == 'ar' ? 'مكتملة' : 'Completed' }}</div>
            </div>
            <div class="stat-icon icon-info">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ app()->getLocale() == 'ar' ? 'فاشلة / معلقة' : 'Failed / Pending' }}</div>
                <div class="stat-value text-danger">{{ number_format($failedCount) }}</div>
                <div class="stat-trend trend-down"><i class="fa-solid fa-triangle-exclamation"></i> {{ app()->getLocale() == 'ar' ? 'غير مكتملة' : 'Unfinished' }}</div>
            </div>
            <div class="stat-icon icon-danger">
                <i class="fa-solid fa-ban"></i>
            </div>
        </div>
    </div>

    <!-- Filter Card (Separated & Non-Overlapping) -->
    <div class="v2-filter-card mb-4">
        <form method="GET" action="{{ route('admin.payments.index') }}">
            <div class="v2-filter-grid">
                <div>
                    <label class="form-label">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> {{ app()->getLocale() == 'ar' ? 'بحث برقم العملية أو الحجز' : 'Search Trans ID / Ref' }}
                    </label>
                    <input type="text" name="search" class="form-control" placeholder="{{ app()->getLocale() == 'ar' ? 'رقم العملية أو الحجز...' : 'Trans ID or Booking Ref...' }}" value="{{ request('search') }}">
                </div>

                <div>
                    <label class="form-label">
                        <i class="fa-solid fa-credit-card me-1"></i> {{ app()->getLocale() == 'ar' ? 'بوابة الدفع' : 'Payment Gateway' }}
                    </label>
                    <select name="gateway" class="select2 form-select" data-placeholder="{{ app()->getLocale() == 'ar' ? 'جميع البوابات' : 'All Gateways' }}">
                        <option value="">{{ app()->getLocale() == 'ar' ? 'جميع البوابات' : 'All Gateways' }}</option>
                        <option value="hyperpay" {{ request('gateway') === 'hyperpay' ? 'selected' : '' }}>HyperPay</option>
                        <option value="tap" {{ request('gateway') === 'tap' ? 'selected' : '' }}>Tap</option>
                        <option value="tabby" {{ request('gateway') === 'tabby' ? 'selected' : '' }}>Tabby</option>
                        <option value="tamara" {{ request('gateway') === 'tamara' ? 'selected' : '' }}>Tamara</option>
                        <option value="moyasar" {{ request('gateway') === 'moyasar' ? 'selected' : '' }}>Moyasar</option>
                        <option value="wallet" {{ request('gateway') === 'wallet' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'المحفظة (Wallet)' : 'Wallet' }}</option>
                        <option value="bank_transfer" {{ request('gateway') === 'bank_transfer' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'تحويل بنكي' : 'Bank Transfer' }}</option>
                    </select>
                </div>

                <div>
                    <label class="form-label">
                        <i class="fa-solid fa-toggle-on me-1"></i> {{ app()->getLocale() == 'ar' ? 'حالة العملية' : 'Transaction Status' }}
                    </label>
                    <select name="status" class="select2 form-select" data-placeholder="{{ app()->getLocale() == 'ar' ? 'جميع الحالات' : 'All Statuses' }}">
                        <option value="">{{ app()->getLocale() == 'ar' ? 'جميع الحالات' : 'All Statuses' }}</option>
                        <option value="paid" {{ in_array(request('status'), ['paid', 'success']) ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'ناجحة (Paid)' : 'Paid / Success' }}</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'معلقة (Pending)' : 'Pending' }}</option>
                        <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'فاشلة (Failed)' : 'Failed' }}</option>
                        <option value="refunded" {{ request('status') === 'refunded' ? 'selected' : '' }}>{{ app()->getLocale() == 'ar' ? 'مستردة (Refunded)' : 'Refunded' }}</option>
                    </select>
                </div>

                <div style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary w-100" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700; height: 38px;">
                        <i class="fa-solid fa-filter me-1"></i> {{ app()->getLocale() == 'ar' ? 'تطبيق الفلترة' : 'Filter' }}
                    </button>
                    <a href="{{ route('admin.payments.index') }}" class="btn btn-icon" title="{{ app()->getLocale() == 'ar' ? 'إعادة ضبط' : 'Reset' }}" style="height: 38px; width: 38px; flex-shrink: 0;">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Payments Table Card -->
    <div class="admin-card p-0 mb-4" style="overflow: hidden;">
        <div class="card-header-flex p-3 m-0" style="background: var(--bg-card); border-bottom: 1px solid var(--border-color);">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-list-check text-primary me-2"></i> {{ app()->getLocale() == 'ar' ? 'قائمة العمليات وسجلات البوابات' : 'Payment Transactions List' }}
                </div>
            </div>
            <div class="v2-header-tools">
                @if(isset($payments) && method_exists($payments, 'perPage'))
                    @include('admin_v2.partials.per_page', ['paginator' => $payments])
                @endif
                <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-icon" title="{{ app()->getLocale() == 'ar' ? 'تحديث' : 'Refresh' }}" style="height: 34px; width: 34px;">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </a>
            </div>
        </div>

        <div class="v2-table-responsive">
            <table class="v2-table w-full">
                <thead>
                    <tr>
                        <th>{{ app()->getLocale() == 'ar' ? 'رقم العملية (ID)' : 'Trans ID' }}</th>
                        <th>{{ app()->getLocale() == 'ar' ? 'مرجع الحجز' : 'Booking Ref' }}</th>
                        <th>{{ app()->getLocale() == 'ar' ? 'العميل' : 'Customer' }}</th>
                        <th class="text-end">{{ app()->getLocale() == 'ar' ? 'المبلغ' : 'Amount' }}</th>
                        <th>{{ app()->getLocale() == 'ar' ? 'بوابة الدفع' : 'Gateway' }}</th>
                        <th>{{ app()->getLocale() == 'ar' ? 'الحالة' : 'Status' }}</th>
                        <th>{{ app()->getLocale() == 'ar' ? 'التاريخ والوقت' : 'Date' }}</th>
                        <th style="text-align: center; width: 100px;">{{ app()->getLocale() == 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td>
                                <code class="px-2 py-1 rounded font-mono font-bold text-xs" style="background: var(--bg-input); color: var(--primary); border: 1px solid var(--border-light);">
                                    {{ $payment->transaction_id ?? ('#' . $payment->id) }}
                                </code>
                            </td>
                            @php
                                $customer = $payment->user ?? ($payment->booking->user ?? ($payment->payable->user ?? null));
                                $payable = $payment->payable;
                            @endphp
                            <td>
                                @if($payment->booking)
                                    <a href="{{ route('admin.trip-bookings.show', $payment->booking->id) }}" class="font-bold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                                        <i class="fa-solid fa-suitcase-rolling text-xs"></i>
                                        <span>{{ $payment->booking->booking_reference ?? ('TRP-' . $payment->booking->id) }}</span>
                                    </a>
                                @elseif($payable instanceof \App\Models\HotelBooking)
                                    <a href="{{ route('admin.bookings.hotels.show', $payable->id) }}" class="font-bold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                                        <i class="fa-solid fa-hotel text-xs"></i>
                                        <span>{{ $payable->reference_num ?? ('HTL-' . $payable->id) }}</span>
                                    </a>
                                @elseif($payable instanceof \App\Models\Booking)
                                    <a href="{{ route('admin.bookings.show', $payable->id) }}" class="font-bold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                                        <i class="fa-solid fa-plane text-xs"></i>
                                        <span>{{ $payable->booking_reference ?? ('FLT-' . $payable->id) }}</span>
                                    </a>
                                @elseif($payment->payable_id)
                                    <span class="font-bold text-xs">#{{ $payment->payable_id }}</span>
                                @else
                                    <span class="text-muted text-xs">N/A</span>
                                @endif
                            </td>
                            <td>
                                @if($customer)
                                    <div class="d-flex flex-column">
                                        <span class="font-bold text-xs" style="color: var(--text-main);">{{ $customer->full_name ?: $customer->name }}</span>
                                        <small class="text-muted" style="font-size: 0.7rem;">{{ $customer->email }}</small>
                                    </div>
                                @else
                                    <span class="text-muted text-xs">---</span>
                                @endif
                            </td>
                            <td class="text-end font-mono font-bold" style="color: var(--text-main);">
                                {{ number_format($payment->amount, 2) }} <span class="text-xs text-muted">{{ $payment->currency ?? 'SAR' }}</span>
                            </td>
                            <td>
                                @php
                                    $gwName = strtolower((string) ($payment->payment_gateway ?? $payment->gateway ?? ''));
                                    $rawArr = is_array($payment->raw_response) ? $payment->raw_response : (is_string($payment->raw_response) ? (json_decode($payment->raw_response, true) ?: []) : []);
                                    $brand = strtoupper((string) ($rawArr['paymentBrand'] ?? $rawArr['card']['brand'] ?? $rawArr['source']['company'] ?? $payment->payment_method ?? ''));
                                    $brandMap = [
                                        'MADA' => ['مدى (MADA)', 'fa-solid fa-credit-card', 'color:#059669; background:rgba(16,185,129,0.12);'],
                                        'VISA' => ['VISA', 'fa-brands fa-cc-visa', 'color:#1d4ed8; background:rgba(37,99,235,0.12);'],
                                        'VISA_MASTER' => ['Visa / Master', 'fa-regular fa-credit-card', 'color:#1d4ed8; background:rgba(37,99,235,0.12);'],
                                        'MASTER' => ['MasterCard', 'fa-brands fa-cc-mastercard', 'color:#ea580c; background:rgba(234,88,12,0.12);'],
                                        'MASTERCARD' => ['MasterCard', 'fa-brands fa-cc-mastercard', 'color:#ea580c; background:rgba(234,88,12,0.12);'],
                                        'APPLEPAY' => ['Apple Pay', 'fa-brands fa-apple', 'color:#0f172a; background:rgba(100,116,139,0.14);'],
                                        'APPLE_PAY' => ['Apple Pay', 'fa-brands fa-apple', 'color:#0f172a; background:rgba(100,116,139,0.14);'],
                                        'TABBY' => ['Tabby', 'fa-solid fa-bag-shopping', 'color:#0d9488; background:rgba(13,148,136,0.12);'],
                                        'TAMARA' => ['Tamara', 'fa-solid fa-wallet', 'color:#7c3aed; background:rgba(124,58,237,0.12);'],
                                        'WALLET' => [app()->getLocale() == 'ar' ? 'المحفظة' : 'Wallet', 'fa-solid fa-wallet', 'color:#7c3aed; background:rgba(124,58,237,0.12);'],
                                        'BANK_TRANSFER' => [app()->getLocale() == 'ar' ? 'تحويل بنكي' : 'Bank Transfer', 'fa-solid fa-building-columns', 'color:#475569; background:rgba(100,116,139,0.12);'],
                                    ];
                                    $brandMeta = $brandMap[$brand] ?? ($brand !== '' ? [$brand, 'fa-solid fa-credit-card', 'color:#475569; background:rgba(100,116,139,0.12);'] : null);
                                @endphp
                                <div class="d-flex flex-column align-items-start gap-1">
                                    <span class="badge-v2 badge-info text-xs text-uppercase font-bold">
                                        {{ $gwName !== '' ? $gwName : 'N/A' }}
                                    </span>
                                    @if($brandMeta && strtolower($brand) !== $gwName)
                                        <span class="d-inline-flex align-items-center gap-1 px-2 py-0 rounded-pill font-bold" style="font-size: 0.68rem; {{ $brandMeta[2] }}">
                                            <i class="{{ $brandMeta[1] }}"></i>
                                            <span>{{ $brandMeta[0] }}</span>
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if(in_array($payment->status, ['paid', 'completed', 'approved', 'success']))
                                    <span class="badge-v2 badge-success"><i class="fa-solid fa-circle-check"></i> {{ app()->getLocale() == 'ar' ? 'ناجحة' : 'Success' }}</span>
                                @elseif($payment->status === 'failed')
                                    <span class="badge-v2 badge-danger"><i class="fa-solid fa-circle-xmark"></i> {{ app()->getLocale() == 'ar' ? 'فاشلة' : 'Failed' }}</span>
                                @elseif($payment->status === 'refunded')
                                    <span class="badge-v2 badge-info"><i class="fa-solid fa-rotate-left"></i> {{ app()->getLocale() == 'ar' ? 'مستردة' : 'Refunded' }}</span>
                                @else
                                    <span class="badge-v2 badge-warning"><i class="fa-solid fa-clock"></i> {{ app()->getLocale() == 'ar' ? 'معلقة' : 'Pending' }}</span>
                                @endif
                            </td>
                            <td class="text-xs text-muted font-mono">
                                {{ $payment->created_at ? $payment->created_at->format('Y-m-d H:i') : '---' }}
                            </td>
                            <td class="text-center">
                                <div class="v2-actions-inline">
                                    <button type="button" class="v2-action-btn v2-action-btn-view view-payment-json"
                                        data-json="{{ json_encode($payment->raw_response ?: $payment->toArray()) }}"
                                        data-meta="{{ json_encode([
                                            'id' => $payment->id,
                                            'transaction_id' => $payment->transaction_id,
                                            'gateway' => $payment->payment_gateway ?? $payment->gateway,
                                            'payment_method' => $payment->payment_method,
                                            'amount' => number_format((float) $payment->amount, 2),
                                            'currency' => $payment->currency ?? 'SAR',
                                            'status' => $payment->status,
                                            'created_at' => $payment->created_at ? $payment->created_at->format('Y-m-d H:i:s') : null,
                                        ]) }}"
                                        title="{{ app()->getLocale() == 'ar' ? 'عرض تفاصيل العملية' : 'View Payload' }}">
                                        <i class="fa-solid fa-eye text-primary"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-credit-card fa-2x mb-2 opacity-25 d-block"></i>
                                {{ app()->getLocale() == 'ar' ? 'لا توجد سجلات دفع مطابقة' : 'No payment records found' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(isset($payments) && method_exists($payments, 'hasPages') && $payments->hasPages())
            <div class="p-3 border-top" style="border-color: var(--border-light) !important;">
                @include('admin_v2.partials.pagination', ['paginator' => $payments])
            </div>
        @endif
    </div>
</div>

<!-- Modal for Raw Response & Human-Readable Summary -->
<div class="modal fade" id="jsonModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="background: var(--bg-card); border-radius: var(--radius-lg); border: 1px solid var(--border-color);">
            <div class="modal-header border-bottom p-4 pb-3" style="border-color: var(--border-light) !important;">
                <div>
                    <h5 class="modal-title font-bold mb-1" style="color: var(--text-main);">
                        <i class="fa-solid fa-receipt text-primary me-2"></i> {{ app()->getLocale() == 'ar' ? 'تفاصيل واستجابة عملية الدفع' : 'Payment Details & Gateway Response' }}
                    </h5>
                    <p class="text-muted text-xs mb-0">{{ app()->getLocale() == 'ar' ? 'عرض مبسط لأهم تفاصيل العملية أو الاستجابة الكاملة بصيغة JSON.' : 'Human-readable summary or raw JSON gateway payload.' }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 pt-3">
                <ul class="nav nav-pills gap-2 mb-3 pb-3 border-bottom" id="payloadTabs" role="tablist" style="border-color: var(--border-light) !important;">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active px-3 py-2 text-xs font-bold" id="summary-tab-btn" data-bs-toggle="tab" data-bs-target="#payloadSummaryPane" type="button" role="tab">
                            <i class="fa-solid fa-list-ul me-1"></i> {{ app()->getLocale() == 'ar' ? 'ملخص واضح للعملية' : 'Clear Summary' }}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-3 py-2 text-xs font-bold" id="raw-json-tab-btn" data-bs-toggle="tab" data-bs-target="#payloadJsonPane" type="button" role="tab">
                            <i class="fa-solid fa-code me-1"></i> {{ app()->getLocale() == 'ar' ? 'الاستجابة الكاملة (JSON)' : 'Raw JSON' }}
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Tab 1: Human-Readable Summary -->
                    <div class="tab-pane fade show active" id="payloadSummaryPane" role="tabpanel">
                        <div id="paymentSummaryGrid" class="row g-3"></div>
                    </div>

                    <!-- Tab 2: Raw JSON -->
                    <div class="tab-pane fade" id="payloadJsonPane" role="tabpanel">
                        <div class="d-flex justify-content-end mb-2">
                            <button type="button" class="btn btn-sm btn-secondary" id="copyJsonBtn">
                                <i class="fa-regular fa-copy me-1"></i> {{ app()->getLocale() == 'ar' ? 'نسخ البيانات' : 'Copy JSON' }}
                            </button>
                        </div>
                        <pre id="jsonContent" dir="ltr" class="p-3 rounded-lg border font-mono text-xs mb-0" style="background: var(--bg-input); color: var(--text-main); max-height: 440px; overflow-y: auto; border-color: var(--border-light) !important; text-align: left;"></pre>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top p-3" style="border-color: var(--border-light) !important;">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ app()->getLocale() == 'ar' ? 'إغلاق' : 'Close' }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const isAr = {{ app()->getLocale() == 'ar' ? 'true' : 'false' }};

        function addSummaryCard(container, label, value, icon, highlightClass) {
            if (value === undefined || value === null || value === '') return;
            const col = document.createElement('div');
            col.className = 'col-md-6';

            const card = document.createElement('div');
            card.className = 'p-3 rounded-lg border h-100';
            card.style.background = 'var(--bg-input)';
            card.style.borderColor = 'var(--border-light)';

            const lbl = document.createElement('div');
            lbl.className = 'text-xs text-muted mb-1 d-flex align-items-center gap-1';
            lbl.innerHTML = `<i class="${icon} text-primary"></i> `;
            const lblText = document.createElement('span');
            lblText.textContent = label;
            lbl.appendChild(lblText);

            const val = document.createElement('div');
            val.className = `font-bold text-sm ${highlightClass || ''}`;
            val.style.color = highlightClass ? '' : 'var(--text-main)';
            val.style.wordBreak = 'break-word';
            val.textContent = String(value);

            card.appendChild(lbl);
            card.appendChild(val);
            col.appendChild(card);
            container.appendChild(col);
        }

        function renderSummary(raw, meta) {
            const grid = document.getElementById('paymentSummaryGrid');
            grid.innerHTML = '';

            const obj = (raw && typeof raw === 'object') ? raw : {};
            const card = obj.card || {};
            const result = obj.result || {};
            const customer = obj.customer || {};
            const billing = obj.billing || {};
            const threeDs = obj.threeDSecure || {};

            const brand = obj.paymentBrand || card.brand || (meta && meta.payment_method) || '';
            const last4 = card.last4Digits ? `•••• ${card.last4Digits}` : '';
            const expiry = (card.expiryMonth && card.expiryYear) ? `${card.expiryMonth}/${card.expiryYear}` : '';

            addSummaryCard(grid, isAr ? 'حالة العملية' : 'Status', (meta && meta.status) || obj.status, 'fa-solid fa-circle-info',
                (meta && ['paid', 'completed', 'approved', 'success'].includes(meta.status)) ? 'text-success' : ((meta && meta.status === 'failed') ? 'text-danger' : 'text-warning'));
            addSummaryCard(grid, isAr ? 'المبلغ والعملة' : 'Amount', `${obj.amount || (meta ? meta.amount : '')} ${obj.currency || (meta ? meta.currency : '')}`.trim(), 'fa-solid fa-coins');
            addSummaryCard(grid, isAr ? 'بوابة الدفع' : 'Gateway', (meta && meta.gateway ? String(meta.gateway).toUpperCase() : ''), 'fa-solid fa-building-columns');
            addSummaryCard(grid, isAr ? 'طريقة الدفع / نوع البطاقة' : 'Payment Brand / Method', brand ? String(brand).toUpperCase() : '', 'fa-solid fa-credit-card');
            addSummaryCard(grid, isAr ? 'رقم البطاقة (آخر 4 أرقام)' : 'Card Last 4 Digits', last4, 'fa-regular fa-credit-card');
            addSummaryCard(grid, isAr ? 'حامل البطاقة' : 'Card Holder', card.holder, 'fa-regular fa-user');
            addSummaryCard(grid, isAr ? 'تاريخ الانتهاء' : 'Card Expiry', expiry, 'fa-regular fa-calendar');
            addSummaryCard(grid, isAr ? 'رقم العملية (Transaction ID)' : 'Transaction ID', obj.id || (meta && meta.transaction_id), 'fa-solid fa-hashtag');
            addSummaryCard(grid, isAr ? 'الرقم المرجعي للتاجر' : 'Merchant Transaction ID', obj.merchantTransactionId, 'fa-solid fa-receipt');
            addSummaryCard(grid, isAr ? 'رمز نتيجة البوابة' : 'Result Code', result.code, 'fa-solid fa-terminal');
            addSummaryCard(grid, isAr ? 'وصف نتيجة البوابة' : 'Result Description', result.description || obj.message || obj.description, 'fa-regular fa-comment-dots');
            addSummaryCard(grid, isAr ? 'نوع العملية (Payment Type)' : 'Payment Type', obj.paymentType, 'fa-solid fa-arrow-right-arrow-left');
            addSummaryCard(grid, isAr ? 'تاريخ ووقت الاستجابة' : 'Timestamp', obj.timestamp || (meta && meta.created_at), 'fa-regular fa-clock');
            addSummaryCard(grid, isAr ? 'البريد الإلكتروني للعميل' : 'Customer Email', customer.email, 'fa-regular fa-envelope');
            addSummaryCard(grid, isAr ? 'المدينة / الدولة' : 'Billing Location', [billing.city, billing.country].filter(Boolean).join(', '), 'fa-solid fa-location-dot');
            addSummaryCard(grid, isAr ? 'حالة 3D Secure (ECI)' : '3D Secure (ECI)', threeDs.eci, 'fa-solid fa-shield-halved');

            if (grid.children.length === 0) {
                grid.innerHTML = `<div class="col-12 text-center py-4 text-muted text-sm">${isAr ? 'لا توجد حقول ملخص متاحة — راجع تبويب الاستجابة الكاملة (JSON).' : 'No summary fields found — check the Raw JSON tab.'}</div>`;
            }
        }

        $('.view-payment-json').on('click', function() {
            let raw = $(this).data('json');
            if (typeof raw === 'string') {
                try { raw = JSON.parse(raw); } catch (e) {}
            }
            let meta = $(this).data('meta');
            if (typeof meta === 'string') {
                try { meta = JSON.parse(meta); } catch (e) { meta = {}; }
            }

            renderSummary(raw, meta || {});
            $('#jsonContent').text(JSON.stringify(raw, null, 2));

            // Always reset to Summary tab when opening modal
            const summaryTab = document.getElementById('summary-tab-btn');
            if (summaryTab && typeof bootstrap !== 'undefined') {
                new bootstrap.Tab(summaryTab).show();
            }

            const modal = new bootstrap.Modal(document.getElementById('jsonModal'));
            modal.show();
        });

        $('#copyJsonBtn').on('click', function() {
            const text = $('#jsonContent').text();
            navigator.clipboard.writeText(text).then(function() {
                Notify.success(isAr ? 'تم نسخ البيانات إلى الحافظة' : 'Copied to clipboard');
            });
        });
    });
</script>
@endpush
