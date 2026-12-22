@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'تذاكر الدعم الفني وخدمة العملاء' : 'Customer Support Tickets')

@section('content')
@php
    $isAr = app()->getLocale() == 'ar';
    $stats = $stats ?? [
        'total' => 0,
        'open' => 0,
        'pending' => 0,
        'closed' => 0,
        'high_open' => 0,
        'unassigned' => 0,
    ];
    $closedRate = $stats['total'] > 0 ? round(($stats['closed'] / $stats['total']) * 100, 1) : 0;
    $hasFilters = request()->filled('search') || request()->filled('status') || request()->filled('priority') || request()->filled('assigned');
    $currentStatus = request('status', '');
    $currentPriority = request('priority', '');
    $currentAssigned = request('assigned', '');
@endphp

<style>
    .sup-stat-card {
        cursor: pointer;
        text-decoration: none !important;
        color: inherit !important;
        transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
        border: 1px solid var(--border-color);
    }
    .sup-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    }
    .sup-stat-card.is-active {
        border-color: var(--primary);
        box-shadow: 0 0 0 2px rgba(var(--primary-rgb, 37, 99, 235), 0.12);
    }
    .sup-stat-sub {
        font-size: 0.78rem;
        color: var(--text-muted);
        font-weight: 600;
        margin-top: 0.25rem;
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }
    .sup-quick-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.32rem 0.85rem;
        border-radius: 999px;
        border: 1px solid var(--border-color);
        background: var(--bg-card);
        color: var(--text-muted);
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none !important;
        transition: all 0.18s ease;
    }
    .sup-quick-pill:hover {
        border-color: var(--primary);
        color: var(--primary);
    }
    .sup-quick-pill.active {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }
    .sup-reply-btn {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        width: auto !important;
        height: 32px !important;
        padding: 0 0.85rem !important;
        border-radius: 8px !important;
        font-size: 0.78rem !important;
        font-weight: 700 !important;
        line-height: 1 !important;
        white-space: nowrap;
        text-decoration: none !important;
        background: rgba(37, 99, 235, 0.08) !important;
        color: var(--primary, #2563eb) !important;
        border: 1px solid rgba(37, 99, 235, 0.2) !important;
        box-shadow: none !important;
        transition: all 0.18s ease !important;
    }
    .sup-reply-btn i {
        font-size: 0.78rem;
        color: inherit !important;
    }
    .sup-reply-btn:hover {
        background: var(--primary, #2563eb) !important;
        color: #fff !important;
        border-color: var(--primary, #2563eb) !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.22) !important;
    }
    .sup-avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: rgba(37, 99, 235, 0.1);
        color: var(--primary, #2563eb);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.82rem;
        flex-shrink: 0;
    }
    .sup-meta-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.12rem 0.5rem;
        border-radius: 6px;
        font-size: 0.71rem;
        font-weight: 600;
        background: var(--bg-body, #f8fafc);
        color: var(--text-muted);
        border: 1px solid var(--border-color);
    }
</style>

<div class="container-fluid p-0">
    <!-- Unified Header (matching /admin/payments, /admin/wallets, /admin/bank-transfers) -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">
                <i class="fa-solid fa-headset text-primary me-2"></i> {{ $isAr ? 'تذاكر الدعم الفني وخدمة العملاء' : 'Support Tickets' }}
            </h1>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0;">
                {{ $isAr ? 'متابعة استفسارات العملاء، توزيع التذاكر على المشرفين، والرد السريع على طلبات المساعدة.' : 'Track customer inquiries, assign tickets to staff, and respond quickly to support requests.' }}
            </p>
        </div>

        <div style="display: flex; gap: 0.55rem; flex-wrap: wrap; align-items: center;">
            @if($stats['high_open'] > 0)
                <a href="{{ route('admin.support.index', ['priority' => 'high']) }}" class="badge-v2 badge-danger" style="padding: 0.5rem 0.9rem; font-size: 0.8rem; text-decoration: none;">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i>
                    {{ number_format($stats['high_open']) }} {{ $isAr ? 'تذكرة عاجلة' : 'High Priority' }}
                </a>
            @endif
            <a href="{{ route('admin.support.index', ['assigned' => 'me']) }}" class="btn btn-secondary" style="border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-user-check me-1"></i> {{ $isAr ? 'تذاكري المسندة' : 'Assigned to Me' }}
            </a>
            <a href="{{ route('admin.support.index') }}" class="btn btn-primary" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-arrows-rotate me-1"></i> {{ $isAr ? 'تحديث' : 'Refresh' }}
            </a>
        </div>
    </div>

    <!-- KPI Stat Cards -->
    <div class="stat-grid mb-4">
        <a href="{{ route('admin.support.index') }}" class="stat-card sup-stat-card {{ $currentStatus === '' && $currentPriority === '' && $currentAssigned === '' ? 'is-active' : '' }}">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'إجمالي التذاكر' : 'Total Tickets' }}</div>
                <div class="stat-value font-mono">{{ number_format($stats['total']) }}</div>
                <div class="sup-stat-sub">
                    <i class="fa-solid fa-user-slash text-warning"></i>
                    <span>{{ number_format($stats['unassigned']) }} {{ $isAr ? 'غير مسندة' : 'unassigned' }}</span>
                </div>
            </div>
            <div class="stat-icon icon-primary">
                <i class="fa-solid fa-ticket"></i>
            </div>
        </a>

        <a href="{{ route('admin.support.index', ['status' => 'open']) }}" class="stat-card sup-stat-card {{ $currentStatus === 'open' ? 'is-active' : '' }}">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'تذاكر مفتوحة' : 'Open Tickets' }}</div>
                <div class="stat-value text-success font-mono">{{ number_format($stats['open']) }}</div>
                <div class="sup-stat-sub">
                    <i class="fa-solid fa-circle-dot text-success"></i>
                    <span>{{ $isAr ? 'بانتظار أول رد' : 'Awaiting first reply' }}</span>
                </div>
            </div>
            <div class="stat-icon icon-success">
                <i class="fa-solid fa-envelope-open-text"></i>
            </div>
        </a>

        <a href="{{ route('admin.support.index', ['status' => 'pending']) }}" class="stat-card sup-stat-card {{ $currentStatus === 'pending' ? 'is-active' : '' }}">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'قيد الانتظار والمتابعة' : 'Pending / In Progress' }}</div>
                <div class="stat-value text-warning font-mono">{{ number_format($stats['pending']) }}</div>
                <div class="sup-stat-sub">
                    <i class="fa-solid fa-clock text-warning"></i>
                    <span>{{ $isAr ? 'جاري المتابعة مع العميل' : 'In active conversation' }}</span>
                </div>
            </div>
            <div class="stat-icon icon-warning">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
        </a>

        <a href="{{ route('admin.support.index', ['status' => 'closed']) }}" class="stat-card sup-stat-card {{ $currentStatus === 'closed' ? 'is-active' : '' }}">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'مغلقة ومنجزة' : 'Closed / Resolved' }}</div>
                <div class="stat-value text-muted font-mono">{{ number_format($stats['closed']) }}</div>
                <div class="sup-stat-sub">
                    <i class="fa-solid fa-circle-check text-primary"></i>
                    <span>{{ $closedRate }}% {{ $isAr ? 'نسبة الإنجاز' : 'resolution rate' }}</span>
                </div>
            </div>
            <div class="stat-icon icon-info">
                <i class="fa-solid fa-check-double"></i>
            </div>
        </a>
    </div>

    <!-- Filter Card -->
    <div class="v2-filter-card mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div class="fw-bold small text-muted">
                <i class="fa-solid fa-bolt me-1 text-primary"></i> {{ $isAr ? 'تصفية سريعة:' : 'Quick Filters:' }}
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('admin.support.index') }}" class="sup-quick-pill {{ !$hasFilters ? 'active' : '' }}">
                    {{ $isAr ? 'الكل' : 'All' }}
                </a>
                <a href="{{ route('admin.support.index', ['status' => 'open']) }}" class="sup-quick-pill {{ $currentStatus === 'open' ? 'active' : '' }}">
                    <i class="fa-solid fa-circle-dot"></i> {{ $isAr ? 'مفتوحة' : 'Open' }}
                </a>
                <a href="{{ route('admin.support.index', ['status' => 'pending']) }}" class="sup-quick-pill {{ $currentStatus === 'pending' ? 'active' : '' }}">
                    <i class="fa-solid fa-clock"></i> {{ $isAr ? 'قيد الانتظار' : 'Pending' }}
                </a>
                <a href="{{ route('admin.support.index', ['status' => 'closed']) }}" class="sup-quick-pill {{ $currentStatus === 'closed' ? 'active' : '' }}">
                    <i class="fa-solid fa-lock"></i> {{ $isAr ? 'مغلقة' : 'Closed' }}
                </a>
                <a href="{{ route('admin.support.index', ['priority' => 'high']) }}" class="sup-quick-pill {{ $currentPriority === 'high' ? 'active' : '' }}">
                    <i class="fa-solid fa-fire"></i> {{ $isAr ? 'أولوية عالية' : 'High Priority' }}
                </a>
                <a href="{{ route('admin.support.index', ['assigned' => 'unassigned']) }}" class="sup-quick-pill {{ $currentAssigned === 'unassigned' ? 'active' : '' }}">
                    <i class="fa-solid fa-user-slash"></i> {{ $isAr ? 'غير مسندة' : 'Unassigned' }}
                </a>
            </div>
        </div>

        <form action="{{ route('admin.support.index') }}" method="GET">
            <div class="v2-filter-grid">
                <div>
                    <label class="form-label">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> {{ $isAr ? 'بحث في التذاكر' : 'Search Tickets' }}
                    </label>
                    <input type="text" name="search" class="form-control" placeholder="{{ $isAr ? 'رقم التذكرة، الموضوع، أو العميل...' : 'Ticket #, subject, or customer...' }}" value="{{ request('search') }}">
                </div>

                <div>
                    <label class="form-label">
                        <i class="fa-solid fa-tags me-1"></i> {{ $isAr ? 'الحالة' : 'Status' }}
                    </label>
                    <select name="status" class="form-select">
                        <option value="">{{ $isAr ? 'جميع الحالات' : 'All Statuses' }}</option>
                        <option value="open" {{ $currentStatus === 'open' ? 'selected' : '' }}>{{ $isAr ? 'مفتوحة' : 'Open' }}</option>
                        <option value="pending" {{ $currentStatus === 'pending' ? 'selected' : '' }}>{{ $isAr ? 'قيد الانتظار' : 'Pending' }}</option>
                        <option value="closed" {{ $currentStatus === 'closed' ? 'selected' : '' }}>{{ $isAr ? 'مغلقة' : 'Closed' }}</option>
                    </select>
                </div>

                <div>
                    <label class="form-label">
                        <i class="fa-solid fa-signal me-1"></i> {{ $isAr ? 'الأولوية' : 'Priority' }}
                    </label>
                    <select name="priority" class="form-select">
                        <option value="">{{ $isAr ? 'جميع الأولويات' : 'All Priorities' }}</option>
                        <option value="high" {{ $currentPriority === 'high' ? 'selected' : '' }}>{{ $isAr ? 'عالية' : 'High' }}</option>
                        <option value="medium" {{ $currentPriority === 'medium' ? 'selected' : '' }}>{{ $isAr ? 'متوسطة' : 'Medium' }}</option>
                        <option value="low" {{ $currentPriority === 'low' ? 'selected' : '' }}>{{ $isAr ? 'منخفضة' : 'Low' }}</option>
                    </select>
                </div>

                <div>
                    <label class="form-label">
                        <i class="fa-solid fa-user-shield me-1"></i> {{ $isAr ? 'الإسناد' : 'Assignment' }}
                    </label>
                    <select name="assigned" class="form-select">
                        <option value="">{{ $isAr ? 'الكل' : 'All' }}</option>
                        <option value="unassigned" {{ $currentAssigned === 'unassigned' ? 'selected' : '' }}>{{ $isAr ? 'غير مسندة' : 'Unassigned' }}</option>
                        <option value="me" {{ $currentAssigned === 'me' ? 'selected' : '' }}>{{ $isAr ? 'المسندة لي' : 'Assigned to Me' }}</option>
                    </select>
                </div>

                <div style="display: flex; align-items: end; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary w-100" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700; height: 38px;">
                        <i class="fa-solid fa-filter me-1"></i> {{ $isAr ? 'تطبيق' : 'Apply' }}
                    </button>
                    <a href="{{ route('admin.support.index') }}" class="btn btn-icon" title="{{ $isAr ? 'إعادة ضبط الفلاتر' : 'Reset' }}" style="height: 38px; width: 38px; flex-shrink: 0;">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Table Card -->
    <div class="admin-card p-0 mb-4" style="overflow: hidden;">
        <div class="card-header-flex p-3 m-0" style="background: var(--bg-card); border-bottom: 1px solid var(--border-color);">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="card-title mb-0">
                    <i class="fa-solid fa-list-check text-primary me-2"></i> {{ $isAr ? 'قائمة تذاكر الدعم الفني' : 'Support Tickets List' }}
                </div>
                @if(isset($tickets) && method_exists($tickets, 'total'))
                    <span class="badge-v2 badge-info font-mono">{{ number_format($tickets->total()) }}</span>
                @endif
            </div>
            <div class="v2-header-tools">
                @if(isset($tickets) && method_exists($tickets, 'perPage'))
                    @include('admin_v2.partials.per_page', ['paginator' => $tickets])
                @endif
                <a href="{{ route('admin.support.index') }}" class="btn btn-sm btn-icon" title="{{ $isAr ? 'تحديث' : 'Refresh' }}" style="height: 34px; width: 34px;">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </a>
            </div>
        </div>

        <div class="v2-table-responsive">
            <table class="v2-table w-full">
                <thead>
                    <tr>
                        <th style="width: 70px;">#</th>
                        <th>{{ $isAr ? 'الموضوع والتصنيف' : 'Subject' }}</th>
                        <th>{{ $isAr ? 'العميل' : 'Customer' }}</th>
                        <th>{{ $isAr ? 'الأولوية' : 'Priority' }}</th>
                        <th>{{ $isAr ? 'الحالة' : 'Status' }}</th>
                        <th>{{ $isAr ? 'المسؤول' : 'Assigned To' }}</th>
                        <th>{{ $isAr ? 'تاريخ الإنشاء' : 'Created' }}</th>
                        <th style="text-align: center; width: 130px;">{{ $isAr ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets ?? [] as $ticket)
                        @php
                            $customerName = $ticket->user
                                ? (trim(($ticket->user->first_name ?? '') . ' ' . ($ticket->user->last_name ?? '')) ?: ($ticket->user->email ?? '—'))
                                : ($isAr ? 'زائر' : 'Guest');
                            $customerInitial = mb_strtoupper(mb_substr($customerName, 0, 1));
                            $assignedName = $ticket->assignedAdmin
                                ? (trim(($ticket->assignedAdmin->first_name ?? '') . ' ' . ($ticket->assignedAdmin->last_name ?? '')) ?: ($ticket->assignedAdmin->email ?? '—'))
                                : null;
                        @endphp
                        <tr>
                            <td class="font-mono text-muted" style="font-weight: 700;">#{{ $ticket->id }}</td>
                            <td>
                                <a href="{{ route('admin.support.show', $ticket->id) }}" style="font-weight: 700; color: var(--text-main); text-decoration: none; display: block; margin-bottom: 0.25rem;">
                                    {{ $ticket->subject }}
                                </a>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    @if(!empty($ticket->category))
                                        <span class="sup-meta-chip">
                                            <i class="fa-regular fa-folder"></i> {{ $ticket->category }}
                                        </span>
                                    @endif
                                    <span class="sup-meta-chip">
                                        <i class="fa-regular fa-comments"></i> {{ (int) ($ticket->messages_count ?? 0) }} {{ $isAr ? 'رسائل' : 'msgs' }}
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="sup-avatar">{{ $customerInitial }}</div>
                                    <div class="text-truncate" style="max-width: 180px;">
                                        <div style="font-weight: 700; color: var(--text-main); font-size: 0.86rem;" class="text-truncate">{{ $customerName }}</div>
                                        @if($ticket->user && !empty($ticket->user->email))
                                            <div class="text-muted text-truncate" style="font-size: 0.74rem;">{{ $ticket->user->email }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if(in_array($ticket->priority, ['high', 'urgent'], true))
                                    <span class="badge-v2 badge-danger"><i class="fa-solid fa-fire me-1"></i>{{ $isAr ? 'عالية' : 'High' }}</span>
                                @elseif($ticket->priority === 'medium')
                                    <span class="badge-v2 badge-warning"><i class="fa-solid fa-minus me-1"></i>{{ $isAr ? 'متوسطة' : 'Medium' }}</span>
                                @else
                                    <span class="badge-v2 badge-info"><i class="fa-solid fa-arrow-down me-1"></i>{{ $isAr ? 'منخفضة' : 'Low' }}</span>
                                @endif
                            </td>
                            <td>
                                @if($ticket->status === 'open')
                                    <span class="badge-v2 badge-success"><i class="fa-solid fa-circle-dot me-1"></i>{{ $isAr ? 'مفتوحة' : 'Open' }}</span>
                                @elseif($ticket->status === 'pending')
                                    <span class="badge-v2 badge-warning"><i class="fa-solid fa-clock me-1"></i>{{ $isAr ? 'قيد الانتظار' : 'Pending' }}</span>
                                @else
                                    <span class="badge-v2 badge-secondary"><i class="fa-solid fa-lock me-1"></i>{{ $isAr ? 'مغلقة' : 'Closed' }}</span>
                                @endif
                            </td>
                            <td>
                                @if($assignedName)
                                    <span class="sup-meta-chip" style="color: var(--text-main); font-weight: 700;">
                                        <i class="fa-solid fa-user-check text-primary"></i> {{ $assignedName }}
                                    </span>
                                @else
                                    <span class="text-muted small">{{ $isAr ? 'غير مسندة' : 'Unassigned' }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="font-mono text-muted" style="font-size: 0.78rem;">{{ optional($ticket->created_at)->format('Y-m-d') }}</div>
                                <div class="font-mono text-muted" style="font-size: 0.71rem;">{{ optional($ticket->created_at)->format('H:i') }}</div>
                            </td>
                            <td style="text-align: center;">
                                <div class="v2-actions-inline" style="justify-content: center;">
                                    <a href="{{ route('admin.support.show', $ticket->id) }}" class="v2-action-btn v2-action-btn-view sup-reply-btn" title="{{ $isAr ? 'عرض والرد' : 'View & Reply' }}">
                                        <i class="fa-solid fa-reply"></i>
                                        <span>{{ $isAr ? 'عرض والرد' : 'Reply' }}</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-0">
                                <div class="v2-empty-state" style="padding: 3.5rem 1.5rem;">
                                    <div class="v2-empty-icon text-muted"><i class="fa-solid fa-inbox"></i></div>
                                    <div class="v2-empty-title">
                                        {{ $hasFilters ? ($isAr ? 'لا توجد نتائج مطابقة للفلاتر' : 'No matching tickets found') : ($isAr ? 'لا توجد تذاكر دعم فني حالياً' : 'No support tickets yet') }}
                                    </div>
                                    <div class="v2-empty-text">
                                        {{ $hasFilters ? ($isAr ? 'جرّب تغيير شروط البحث أو إعادة ضبط الفلاتر لعرض جميع التذاكر.' : 'Try adjusting or resetting your filters to view all tickets.') : ($isAr ? 'تمت معالجة والرد على كافة طلبات العملاء، ستظهر التذاكر الجديدة هنا فور وصولها.' : 'All customer support tickets have been resolved. New tickets will appear here.') }}
                                    </div>
                                    @if($hasFilters)
                                        <a href="{{ route('admin.support.index') }}" class="btn btn-secondary btn-sm mt-3" style="border-radius: 8px; font-weight: 700;">
                                            <i class="fa-solid fa-rotate-left me-1"></i> {{ $isAr ? 'إعادة ضبط الفلاتر' : 'Reset Filters' }}
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(isset($tickets) && method_exists($tickets, 'links'))
            <div class="p-3 border-top" style="border-color: var(--border-light) !important;">
                @include('admin_v2.partials.pagination', ['paginator' => $tickets])
            </div>
        @endif
    </div>
</div>
@endsection
