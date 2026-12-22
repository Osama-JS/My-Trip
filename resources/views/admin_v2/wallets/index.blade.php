@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'إدارة المحافظ والأرصدة' : 'Wallets Management')

@section('content')
@php
    $isAr = app()->getLocale() == 'ar';
    $stats = $stats ?? [
        'total_balance'    => (float) \App\Models\Wallet::sum('balance'),
        'total_wallets'    => (int) \App\Models\Wallet::count(),
        'positive_wallets' => (int) \App\Models\Wallet::where('balance', '>', 0)->count(),
        'total_credits'    => (float) \App\Models\WalletTransaction::where('type', 'credit')->sum('amount'),
        'total_debits'     => (float) \App\Models\WalletTransaction::where('type', 'debit')->sum('amount'),
    ];
@endphp

<div class="container-fluid p-0">
    <!-- Header (matching /admin/payments) -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">
                <i class="fa-solid fa-wallet text-primary me-2"></i> {{ $isAr ? 'إدارة محافظ العملاء والأرصدة' : 'Customer Wallets & Balances' }}
            </h1>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0;">
                {{ $isAr ? 'متابعة إجمالي أرصدة المحافظ، عمليات الإيداع والاسترداد والسحب، وإدارة رصيد كل عميل.' : 'Track wallet liquidity, cumulative credits/debits, and manage individual customer balances.' }}
            </p>
        </div>

        <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
            <a href="{{ route('admin.payments.index') }}" class="btn btn-secondary" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-credit-card me-1"></i> {{ $isAr ? 'سجلات الدفع' : 'Payments' }}
            </a>
            <a href="{{ route('admin.bank-transfers.index') }}" class="btn btn-primary" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-building-columns me-1"></i> {{ $isAr ? 'التحويلات البنكية' : 'Bank Transfers' }}
            </a>
        </div>
    </div>

    <!-- Summary KPI Stat Cards -->
    <div class="stat-grid mb-4">
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'إجمالي الأرصدة المتاحة بالمحافظ' : 'Total Wallet Liability' }}</div>
                <div class="stat-value text-success">{{ number_format($stats['total_balance'], 2) }} <span style="font-size: 0.82rem; font-weight: 600; color: var(--text-muted);">SAR</span></div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-coins"></i> {{ number_format($stats['positive_wallets']) }} {{ $isAr ? 'محفظة برصيد إيجابي' : 'with positive balance' }}</div>
            </div>
            <div class="stat-icon icon-success"><i class="fa-solid fa-sack-dollar"></i></div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'إجمالي عدد المحافظ' : 'Total Wallets' }}</div>
                <div class="stat-value">{{ number_format($stats['total_wallets']) }}</div>
                <div class="stat-trend"><i class="fa-solid fa-users"></i> {{ $isAr ? 'حساب عميل مسجّل' : 'Registered accounts' }}</div>
            </div>
            <div class="stat-icon icon-primary"><i class="fa-solid fa-wallet"></i></div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'إجمالي الإيداعات والمستردات' : 'Total Credits (In)' }}</div>
                <div class="stat-value text-primary">+{{ number_format($stats['total_credits'], 2) }} <span style="font-size: 0.82rem; font-weight: 600; color: var(--text-muted);">SAR</span></div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-arrow-down-left"></i> {{ $isAr ? 'شحن واسترداد' : 'Top-ups & refunds' }}</div>
            </div>
            <div class="stat-icon icon-info"><i class="fa-solid fa-circle-arrow-down"></i></div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'إجمالي المدفوعات/الخصومات' : 'Total Debits (Out)' }}</div>
                <div class="stat-value text-danger">-{{ number_format($stats['total_debits'], 2) }} <span style="font-size: 0.82rem; font-weight: 600; color: var(--text-muted);">SAR</span></div>
                <div class="stat-trend trend-down"><i class="fa-solid fa-arrow-up-right"></i> {{ $isAr ? 'مستخدمة في الحجوزات' : 'Used in bookings' }}</div>
            </div>
            <div class="stat-icon icon-danger"><i class="fa-solid fa-circle-arrow-up"></i></div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="v2-filter-card mb-4">
        <form action="{{ route('admin.wallets.index') }}" method="GET">
            <div class="v2-filter-grid">
                <div>
                    <label class="form-label">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> {{ $isAr ? 'بحث بالاسم، البريد، أو الجوال' : 'Search User' }}
                    </label>
                    <input type="text" name="search" class="form-control" placeholder="{{ $isAr ? 'الاسم أو البريد أو الهاتف...' : 'Name, email, or phone...' }}" value="{{ request('search') }}">
                </div>

                <div>
                    <label class="form-label">
                        <i class="fa-solid fa-filter me-1"></i> {{ $isAr ? 'حالة الرصيد' : 'Balance Filter' }}
                    </label>
                    <select name="balance_filter" class="form-select">
                        <option value="">{{ $isAr ? 'جميع المحافظ' : 'All Balances' }}</option>
                        <option value="positive" {{ request('balance_filter') === 'positive' ? 'selected' : '' }}>{{ $isAr ? 'برصيد أعلى من 0' : 'Positive Balance (> 0)' }}</option>
                        <option value="zero" {{ request('balance_filter') === 'zero' ? 'selected' : '' }}>{{ $isAr ? 'رصيد صفري (0)' : 'Zero Balance (= 0)' }}</option>
                    </select>
                </div>

                <div>
                    <label class="form-label">
                        <i class="fa-solid fa-arrow-down-wide-short me-1"></i> {{ $isAr ? 'ترتيب النتائج' : 'Sort By' }}
                    </label>
                    <select name="sort" class="form-select">
                        <option value="balance_desc" {{ request('sort', 'balance_desc') === 'balance_desc' ? 'selected' : '' }}>{{ $isAr ? 'الأعلى رصيداً' : 'Highest Balance' }}</option>
                        <option value="balance_asc" {{ request('sort') === 'balance_asc' ? 'selected' : '' }}>{{ $isAr ? 'الأقل رصيداً' : 'Lowest Balance' }}</option>
                        <option value="latest" {{ request('sort') === 'latest' ? 'selected' : '' }}>{{ $isAr ? 'الأحدث إنشاءً' : 'Newest First' }}</option>
                    </select>
                </div>

                <div style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary w-100" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700; height: 38px;">
                        <i class="fa-solid fa-filter me-1"></i> {{ $isAr ? 'تطبيق' : 'Apply' }}
                    </button>
                    <a href="{{ route('admin.wallets.index') }}" class="btn btn-icon" title="{{ $isAr ? 'إعادة ضبط' : 'Reset' }}" style="height: 38px; width: 38px; flex-shrink: 0;">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Table Card -->
    <div class="admin-card p-0 mb-4" style="overflow: hidden;">
        <div class="card-header-flex p-3 m-0" style="background: var(--bg-card); border-bottom: 1px solid var(--border-color);">
            <div class="card-title">
                <i class="fa-solid fa-list-check text-primary me-2"></i> {{ $isAr ? 'قائمة المحافظ والأرصدة' : 'User Wallets List' }}
            </div>
            <div class="v2-header-tools">
                @if(isset($wallets) && method_exists($wallets, 'perPage'))
                    @include('admin_v2.partials.per_page', ['paginator' => $wallets])
                @endif
                <a href="{{ route('admin.wallets.index') }}" class="btn btn-sm btn-icon" title="{{ $isAr ? 'تحديث' : 'Refresh' }}" style="height: 34px; width: 34px;">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </a>
            </div>
        </div>

        <div class="v2-table-responsive">
            <table class="v2-table w-full">
                <thead>
                    <tr>
                        <th style="width: 70px;">#</th>
                        <th>{{ $isAr ? 'العميل' : 'Customer' }}</th>
                        <th>{{ $isAr ? 'التواصل' : 'Contact' }}</th>
                        <th class="text-end">{{ $isAr ? 'الرصيد الحالي' : 'Current Balance' }}</th>
                        <th class="text-center">{{ $isAr ? 'عدد العمليات' : 'Transactions' }}</th>
                        <th>{{ $isAr ? 'الحالة' : 'Status' }}</th>
                        <th style="text-align: center; width: 110px;">{{ $isAr ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($wallets as $wallet)
                        @php
                            $fullName = $wallet->user ? trim(($wallet->user->first_name ?? '') . ' ' . ($wallet->user->last_name ?? '')) : '';
                            $displayName = $fullName !== '' ? $fullName : ($wallet->user->email ?? 'N/A');
                            $initials = mb_strtoupper(mb_substr($displayName, 0, 1));
                            $hasBalance = (float) $wallet->balance > 0;
                        @endphp
                        <tr>
                            <td class="font-mono text-muted" style="font-weight: 700;">#{{ $wallet->id }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div style="width: 36px; height: 36px; border-radius: 50%; background: rgba(37,99,235,0.12); color: var(--primary); display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.85rem; flex-shrink: 0;">
                                        {{ $initials }}
                                    </div>
                                    <div class="d-flex flex-column">
                                        <span style="font-weight: 700; color: var(--text-main); font-size: 0.88rem;">{{ $displayName }}</span>
                                        <small class="text-muted" style="font-size: 0.72rem;">{{ $isAr ? 'حساب رقم' : 'User ID' }} #{{ $wallet->user_id }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: var(--text-main); font-size: 0.82rem;">{{ $wallet->user->email ?? '---' }}</div>
                                <div class="font-mono text-muted" style="font-size: 0.74rem;" dir="ltr">{{ $wallet->user->phone ?? '---' }}</div>
                            </td>
                            <td class="text-end font-mono">
                                <span style="font-weight: 800; font-size: 0.95rem; color: {{ $hasBalance ? 'var(--success)' : 'var(--text-muted)' }};">
                                    {{ number_format((float) $wallet->balance, 2) }}
                                </span>
                                <span class="text-xs text-muted">{{ $wallet->currency ?? 'SAR' }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge-v2 badge-info font-mono">
                                    {{ $wallet->transactions_count ?? $wallet->transactions()->count() }}
                                </span>
                            </td>
                            <td>
                                @if($wallet->status === 'active')
                                    <span class="badge-v2 badge-success"><i class="fa-solid fa-circle-check me-1"></i>{{ $isAr ? 'نشطة' : 'Active' }}</span>
                                @else
                                    <span class="badge-v2 badge-danger">{{ ucfirst($wallet->status) }}</span>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                <div class="v2-actions-inline">
                                    <a href="{{ route('admin.wallets.show', $wallet->id) }}" class="v2-action-btn v2-action-btn-view" title="{{ $isAr ? 'إدارة الرصيد وعرض العمليات' : 'Manage Balance & Transactions' }}">
                                        <i class="fa-solid fa-eye text-primary"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-0">
                                <div class="v2-empty-state">
                                    <div class="v2-empty-icon text-muted"><i class="fa-solid fa-wallet"></i></div>
                                    <div class="v2-empty-title">{{ $isAr ? 'لم يتم العثور على أي محافظ' : 'No wallets found' }}</div>
                                    <div class="v2-empty-text">{{ $isAr ? 'لا توجد محافظ مستخدمين تطابق شروط البحث الحالية.' : 'No wallet records match your current criteria.' }}</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(isset($wallets) && method_exists($wallets, 'links'))
            <div class="p-3 border-top" style="border-color: var(--border-light) !important;">
                @include('admin_v2.partials.pagination', ['paginator' => $wallets])
            </div>
        @endif
    </div>
</div>
@endsection
