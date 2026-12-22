@extends('admin_v2.layouts.app')

@section('title', __('Roles & Permissions Management'))

@section('content')
@php
    $isAr = app()->getLocale() == 'ar';
    $totalRoles = \Spatie\Permission\Models\Role::count();
    $totalPermissions = \Spatie\Permission\Models\Permission::count();
    $usersWithRoles = \App\Models\User::whereHas('roles')->count();
    $allPermissions = \Spatie\Permission\Models\Permission::orderBy('sort_order')->orderBy('id')->get();

    // Group permissions cleanly using DB metadata columns
    $groupedPermissions = $allPermissions->groupBy(function ($perm) {
        return $perm->group_key ?: 'other';
    });
@endphp

<style>
    /* High-contrast custom permission cards & checkboxes */
    .perm-group-shell {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        overflow: hidden;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .perm-group-shell:hover {
        border-color: rgba(37, 99, 235, 0.35);
    }
    .perm-group-header {
        background: var(--bg-body);
        border-bottom: 1px solid var(--border-color);
        padding: 0.7rem 0.9rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .perm-group-body {
        padding: 0.65rem;
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
    }
    .perm-item-label {
        display: flex;
        align-items: flex-start;
        gap: 0.65rem;
        padding: 0.52rem 0.65rem;
        border-radius: 9px;
        border: 1.5px solid var(--border-color);
        background: var(--bg-card);
        cursor: pointer;
        margin: 0;
        transition: all 0.16s ease;
        user-select: none;
    }
    .perm-item-label:hover {
        border-color: rgba(37, 99, 235, 0.5);
        background: rgba(37, 99, 235, 0.04);
    }
    .perm-item-label.is-checked {
        border-color: #2563eb;
        background: rgba(37, 99, 235, 0.08);
        box-shadow: 0 1px 4px rgba(37, 99, 235, 0.12);
    }
    /* Crisp, unmistakable checkbox */
    .perm-item-label .permission-checkbox {
        appearance: none;
        -webkit-appearance: none;
        width: 19px;
        height: 19px;
        min-width: 19px;
        min-height: 19px;
        margin-top: 2px;
        border-radius: 6px;
        border: 2px solid #64748b;
        background-color: var(--bg-card);
        display: inline-grid;
        place-content: center;
        cursor: pointer;
        transition: all 0.15s ease;
        position: relative;
        box-shadow: none !important;
    }
    .perm-item-label .permission-checkbox::after {
        content: "";
        width: 10px;
        height: 6px;
        border-left: 2.5px solid #ffffff;
        border-bottom: 2.5px solid #ffffff;
        transform: rotate(-45deg) scale(0);
        margin-top: -2px;
        transition: transform 0.14s ease-in-out;
    }
    .perm-item-label .permission-checkbox:hover {
        border-color: #2563eb;
    }
    .perm-item-label .permission-checkbox:checked {
        background-color: #2563eb;
        border-color: #2563eb;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.35) !important;
    }
    .perm-item-label .permission-checkbox:checked::after {
        transform: rotate(-45deg) scale(1);
    }
    .perm-item-label .permission-checkbox:focus-visible {
        outline: 2px solid rgba(37, 99, 235, 0.45);
        outline-offset: 2px;
    }
    .perm-filter-pill {
        border: 1px solid var(--border-color);
        background: var(--bg-card);
        color: var(--text-muted);
        border-radius: 999px;
        padding: 0.28rem 0.8rem;
        font-size: 0.76rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .perm-filter-pill:hover {
        border-color: #2563eb;
        color: #2563eb;
    }
    .perm-filter-pill.active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }
    .perm-search-wrap {
        position: relative;
    }
    .perm-search-wrap .perm-search-icon {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        {{ $isAr ? 'right: 12px;' : 'left: 12px;' }}
        color: var(--text-muted);
        pointer-events: none;
    }
    .perm-search-wrap .perm-search-clear {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        {{ $isAr ? 'left: 8px;' : 'right: 8px;' }}
        border: none;
        background: transparent;
        color: var(--text-muted);
        cursor: pointer;
        padding: 2px 6px;
        display: none;
    }
    .perm-search-wrap .perm-search-clear:hover {
        color: var(--danger, #dc2626);
    }
    .perm-search-wrap input {
        {{ $isAr ? 'padding-right: 36px; padding-left: 32px;' : 'padding-left: 36px; padding-right: 32px;' }}
    }
</style>

<div class="container-fluid p-0">

    <!-- Page Header -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 small mb-1" style="color: var(--text-muted);">
                <a href="{{ route('admin.dashboard') }}" class="text-decoration-none" style="color: var(--text-muted);">{{ __('Dashboard') }}</a>
                <i class="fa-solid {{ $isAr ? 'fa-chevron-left' : 'fa-chevron-right' }}" style="font-size: 0.7rem;"></i>
                <a href="{{ route('admin.users.index') }}" class="text-decoration-none" style="color: var(--text-muted);">{{ __('Users') }}</a>
                <i class="fa-solid {{ $isAr ? 'fa-chevron-left' : 'fa-chevron-right' }}" style="font-size: 0.7rem;"></i>
                <span class="fw-bold" style="color: var(--text-main);">{{ __('Roles & Permissions') }}</span>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">
                <i class="fa-solid fa-shield-halved text-primary me-2"></i> {{ __('Roles & Permissions') }}
            </h1>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin: 0;">
                {{ $isAr ? 'إدارة الأدوار الوظيفية، مصفوفة الصلاحيات، والتحكم في مستويات الوصول للنظام.' : 'Manage access roles, permission matrices, and administrative security levels.' }}
            </p>
        </div>

        @can('roles.create')
        <div>
            <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#roleModal" onclick="resetRoleForm()" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700;">
                <i class="fa-solid fa-plus me-1"></i> {{ __('Create New Role') }}
            </button>
        </div>
        @endcan
    </div>

    <!-- KPI Stats -->
    <div class="stat-grid mb-4">
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ __('Total Roles') }}</div>
                <div class="stat-value">{{ number_format($totalRoles) }}</div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-user-shield"></i> {{ $isAr ? 'الأدوار المفعلة' : 'Configured roles' }}</div>
            </div>
            <div class="stat-icon icon-primary">
                <i class="fa-solid fa-user-shield"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ __('Permissions') }}</div>
                <div class="stat-value text-success">{{ number_format($totalPermissions) }}</div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-key"></i> {{ $isAr ? 'صلاحية مسجلة' : 'System capabilities' }}</div>
            </div>
            <div class="stat-icon icon-success">
                <i class="fa-solid fa-key"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ __('Users with Roles') }}</div>
                <div class="stat-value text-info">{{ number_format($usersWithRoles) }}</div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-users-gear"></i> {{ $isAr ? 'مستخدمون مرتبطون' : 'Assigned users' }}</div>
            </div>
            <div class="stat-icon icon-info">
                <i class="fa-solid fa-users-gear"></i>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="v2-filter-card mb-4">
        <div class="v2-filter-grid">
            <div style="grid-column: 1 / -1;">
                <label class="form-label">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> {{ __('Search roles...') }}
                </label>
                <input type="text" id="custom-search" class="form-control" placeholder="{{ __('Search roles by name or capability...') }}">
            </div>
        </div>
    </div>

    <!-- Roles Table Card -->
    <div class="admin-card p-0 mb-4" style="overflow: hidden;">
        <div class="card-header-flex p-3 m-0" style="background: var(--bg-card); border-bottom: 1px solid var(--border-color);">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-list-check text-primary me-2"></i> {{ __('Configured Access Roles') }}
                </div>
            </div>
            <div class="v2-header-tools">
                <button type="button" class="btn btn-sm btn-icon" id="refreshRolesBtn" title="{{ __('Refresh') }}" style="height: 34px; width: 34px;">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </button>
            </div>
        </div>

        <div class="v2-table-responsive">
            <table id="roles-table" class="v2-table w-full">
                <thead>
                    <tr>
                        <th data-sort="id" style="width: 70px;">#</th>
                        <th data-sort="name">{{ __('Role Name') }}</th>
                        <th>{{ __('Permissions') }}</th>
                        <th data-sort="users_count" style="width: 140px;">{{ __('Users Count') }}</th>
                        <th style="text-align: center; width: 150px;">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

</div>

<!-- View Role Details Modal -->
<div class="modal fade" id="viewRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 px-4 py-3">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-shield-halved text-primary me-2"></i>
                    <span id="viewRoleTitle">{{ __('Role Details') }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 rounded-3 mb-4" style="background: var(--bg-body); border: 1px solid var(--border-light);">
                    <div>
                        <div class="text-muted small mb-1">{{ __('Role Name') }}</div>
                        <div class="fw-bold fs-5 d-flex align-items-center gap-2" id="viewRoleName">—</div>
                    </div>
                    <div class="d-flex gap-3">
                        <div class="text-center px-3 py-1 rounded-3" style="background: var(--bg-card); border: 1px solid var(--border-light);">
                            <div class="text-muted" style="font-size: 0.75rem;">{{ __('Users Count') }}</div>
                            <div class="fw-bold text-primary" id="viewRoleUsersCount">0</div>
                        </div>
                        <div class="text-center px-3 py-1 rounded-3" style="background: var(--bg-card); border: 1px solid var(--border-light);">
                            <div class="text-muted" style="font-size: 0.75rem;">{{ __('Permissions') }}</div>
                            <div class="fw-bold text-success" id="viewRolePermsCount">0</div>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="form-label fw-bold small mb-2">
                        <i class="fa-solid fa-key text-primary me-1"></i> {{ __('Assigned Permissions') }}
                    </label>
                    <div id="viewRolePermsList" class="d-flex flex-wrap gap-2 p-3 rounded-3" style="max-height: 320px; overflow-y: auto; background: var(--bg-body); border: 1px solid var(--border-light);"></div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 py-3">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">{{ __('Close') }}</button>
                @can('roles.edit')
                <button type="button" class="btn btn-primary rounded-pill px-4" id="viewToEditRoleBtn" style="background: var(--primary); border: none; font-weight: 700;">
                    <i class="fa-solid fa-pen-to-square me-1"></i> {{ __('Edit') }}
                </button>
                @endcan
            </div>
        </div>
    </div>
</div>

<!-- Add / Edit Role Modal -->
<div class="modal fade" id="roleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 px-4 py-3">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-shield-halved text-primary me-2"></i>
                    <span id="roleModalTitle">{{ __('Add Role') }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="roleForm">
                @csrf
                <input type="hidden" id="role_id" name="id">
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">{{ __('Role Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="role_name" class="form-control" required placeholder="e.g. Sales Manager, Support Agent">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold small">{{ $isAr ? 'بحث وفلترة الصلاحيات' : 'Search Permissions' }}</label>
                            <div class="perm-search-wrap">
                                <i class="fa-solid fa-magnifying-glass perm-search-icon"></i>
                                <input type="text" id="modalPermSearch" class="form-control" placeholder="{{ $isAr ? 'ابحث باسم الصلاحية أو القسم أو الرمز (مثل: flights أو settings)...' : 'Search by name, group, or code...' }}">
                                <button type="button" id="clearPermSearchBtn" class="perm-search-clear" title="{{ $isAr ? 'مسح البحث' : 'Clear' }}">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small">{{ $isAr ? 'القسم' : 'Section' }}</label>
                            <select id="modalPermGroupFilter" class="form-select">
                                <option value="">{{ $isAr ? 'جميع الأقسام' : 'All Sections' }} ({{ $groupedPermissions->count() }})</option>
                                @foreach($groupedPermissions as $gKey => $gItems)
                                    @php
                                        $gFirst = $gItems->first();
                                        $gTitle = $isAr ? ($gFirst->group_label_ar ?: ucfirst($gKey)) : ($gFirst->group_label_en ?: ucfirst($gKey));
                                    @endphp
                                    <option value="{{ $gKey }}">{{ $gTitle }} ({{ $gItems->count() }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 p-2 rounded-3" style="background: var(--bg-body); border: 1px solid var(--border-color);">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold small">{{ __('Assign Permissions') }}</span>
                            <span class="badge-v2 badge-info font-mono" id="selectedPermsCounter">0 / {{ $totalPermissions }}</span>
                            <span class="text-muted small">|</span>
                            <button type="button" class="perm-filter-pill active" data-state="all">{{ $isAr ? 'الكل' : 'All' }}</button>
                            <button type="button" class="perm-filter-pill" data-state="checked">{{ $isAr ? 'المحددة فقط' : 'Selected' }}</button>
                            <button type="button" class="perm-filter-pill" data-state="unchecked">{{ $isAr ? 'غير المحددة' : 'Unselected' }}</button>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold" onclick="toggleVisiblePermissions()">
                                <i class="fa-solid fa-check-double me-1"></i> {{ $isAr ? 'تحديد / إلغاء الظاهر' : 'Toggle Visible' }}
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-bold" onclick="clearAllPermissions()">
                                <i class="fa-solid fa-eraser me-1"></i> {{ $isAr ? 'إلغاء الكل' : 'Clear All' }}
                            </button>
                        </div>
                    </div>

                    <div class="row g-3" id="permGroupsContainer" style="max-height: 460px; overflow-y: auto;">
                        @foreach($groupedPermissions as $groupKey => $groupPerms)
                        @php
                            $firstPerm = $groupPerms->first();
                            $groupTitle = $isAr
                                ? ($firstPerm->group_label_ar ?: ucfirst($groupKey))
                                : ($firstPerm->group_label_en ?: ucfirst($groupKey));
                        @endphp
                        <div class="col-md-6 col-lg-4 perm-group-card" data-group="{{ $groupKey }}">
                            <div class="perm-group-shell h-100">
                                <div class="perm-group-header">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="fw-bold small text-primary text-truncate" title="{{ $groupTitle }}">{{ $groupTitle }}</span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 rounded-pill group-count-badge font-mono" style="font-size: 0.7rem;">0/{{ $groupPerms->count() }}</span>
                                    </div>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small toggle-group-btn flex-shrink-0" style="font-size: 0.74rem; font-weight: 700;">
                                        {{ $isAr ? 'تحديد الكل' : 'Select All' }}
                                    </button>
                                </div>
                                <div class="perm-group-body">
                                    @foreach($groupPerms as $permission)
                                    @php
                                        $permLabel = $isAr
                                            ? ($permission->label_ar ?: $permission->name)
                                            : ($permission->label_en ?: $permission->name);
                                    @endphp
                                    <label class="perm-item-label" data-perm="{{ strtolower($permission->name . ' ' . $permLabel . ' ' . $groupTitle . ' ' . ($permission->label_en ?? '')) }}">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" class="permission-checkbox">
                                        <span class="d-flex flex-column" style="line-height: 1.3; min-width: 0;">
                                            <span style="color: var(--text-main); font-weight: 600; font-size: 0.82rem;">{{ $permLabel }}</span>
                                            <code class="text-muted text-truncate" style="font-size: 0.69rem; direction: ltr; text-align: start;">{{ $permission->name }}</code>
                                        </span>
                                    </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @endforeach
                        <div class="col-12 d-none" id="noPermsMatchState">
                            <div class="text-center py-5 text-muted">
                                <i class="fa-solid fa-magnifying-glass fa-2x mb-2 opacity-50"></i>
                                <div class="fw-bold">{{ $isAr ? 'لا توجد صلاحيات مطابقة للبحث أو الفلتر' : 'No permissions match your filter' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" style="background: var(--primary); border: none; font-weight: 700;">
                        <i class="fa-solid fa-save me-1"></i> {{ __('Save Role') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let rolesTable;
    let currentViewingRoleId = null;
    const isAr = {{ $isAr ? 'true' : 'false' }};
    const totalPermsCount = {{ $totalPermissions }};

    function updateSelectedCounter() {
        const checked = $('.permission-checkbox:checked').length;
        $('#selectedPermsCounter').text(checked + ' / ' + totalPermsCount);
        $('.permission-checkbox').each(function() {
            $(this).closest('.perm-item-label').toggleClass('is-checked', this.checked);
        });
        $('.perm-group-card').each(function() {
            const total = $(this).find('.permission-checkbox').length;
            const grpChecked = $(this).find('.permission-checkbox:checked').length;
            $(this).find('.group-count-badge').text(grpChecked + '/' + total);
            const allChecked = total > 0 && grpChecked === total;
            $(this).find('.toggle-group-btn').text(allChecked ? (isAr ? 'إلغاء الكل' : 'Unselect') : (isAr ? 'تحديد الكل' : 'Select All'));
        });
    }

    function applyPermFilters() {
        const q = ($('#modalPermSearch').val() || '').trim().toLowerCase();
        const grp = ($('#modalPermGroupFilter').val() || '').trim();
        const state = $('.perm-filter-pill.active').data('state') || 'all';

        $('#clearPermSearchBtn').toggle(q.length > 0);

        let totalVisibleGroups = 0;
        $('.perm-group-card').each(function() {
            const cardGroup = $(this).data('group') || '';
            const groupMatch = !grp || String(cardGroup) === String(grp);
            let anyVisible = false;

            $(this).find('.perm-item-label').each(function() {
                const isChecked = $(this).find('.permission-checkbox').prop('checked');
                const textMatch = !q || String($(this).data('perm') || '').includes(q);
                const stateMatch = state === 'all' || (state === 'checked' && isChecked) || (state === 'unchecked' && !isChecked);
                const show = groupMatch && textMatch && stateMatch;
                $(this).toggleClass('d-none', !show).toggleClass('d-flex', show);
                if (show) anyVisible = true;
            });

            $(this).toggle(anyVisible);
            if (anyVisible) totalVisibleGroups++;
        });

        $('#noPermsMatchState').toggleClass('d-none', totalVisibleGroups > 0);
    }

    document.addEventListener('DOMContentLoaded', function() {
        rolesTable = new V2Table('#roles-table', {
            ajax: {
                url: "{{ route('admin.roles.data') }}"
            },
            searchInput: '#custom-search',
            perPage: 15,
            perPageOptions: [10, 25, 50, 100],
            defaultSort: { key: 'id', order: 'asc' },
            columns: [
                { data: 'id', className: 'font-mono fw-bold' },
                {
                    data: 'name',
                    render: function(name, row) {
                        const badge = row?.is_super
                            ? `<span class="badge-v2 badge-danger ms-1">${isAr ? 'مدير عام' : 'Super'}</span>`
                            : (row?.is_system ? `<span class="badge-v2 badge-warning ms-1">${isAr ? 'نظامي' : 'System'}</span>` : '');
                        return `<div class="d-flex align-items-center gap-2"><span class="fw-bold">${name}</span>${badge}</div>`;
                    }
                },
                {
                    data: 'permissions',
                    render: function(perms) {
                        if (!Array.isArray(perms) || perms.length === 0) {
                            return `<span class="text-muted small">${isAr ? 'لا توجد صلاحيات' : 'No permissions'}</span>`;
                        }
                        const preview = perms.slice(0, 4).map(p => `<span class="badge-v2 badge-info">${p}</span>`).join('');
                        const extra = perms.length > 4 ? `<span class="badge-v2 badge-warning">+${perms.length - 4}</span>` : '';
                        return `<div class="d-flex flex-wrap align-items-center gap-1">${preview}${extra}</div>`;
                    }
                },
                {
                    data: 'users_count',
                    render: function(cnt) {
                        return `<span class="badge-v2 badge-success"><i class="fa-solid fa-user me-1"></i>${cnt ?? 0}</span>`;
                    }
                },
                {
                    data: 'actions',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function(data, row) {
                        if (!row || !row.id) return data || '';
                        const id = row.id;
                        const canEdit = @json(auth()->user()?->can('roles.edit') ?? false);
                        const canDelete = @json(auth()->user()?->can('roles.delete') ?? false);
                        return `
                            <div class="v2-actions-inline" data-v2-compact="1">
                                <button type="button" class="v2-action-btn v2-action-btn-view view-role-perms-btn" data-id="${id}" title="{{ __('View Details') }}">
                                    <i class="fa-solid fa-eye text-info"></i>
                                </button>
                                ${canEdit ? `
                                <button type="button" class="v2-action-btn v2-action-btn-edit edit-role-btn" data-id="${id}" title="{{ __('Edit') }}">
                                    <i class="fa-solid fa-pen-to-square text-primary"></i>
                                </button>` : ''}
                                ${canDelete && !row.is_super ? `
                                <button type="button" class="v2-action-btn v2-action-btn-delete delete-role-btn" data-id="${id}" title="{{ __('Delete') }}">
                                    <i class="fa-solid fa-trash text-danger"></i>
                                </button>` : ''}
                            </div>
                        `;
                    }
                }
            ]
        });

        $('#refreshRolesBtn').on('click', function() {
            rolesTable.reload();
            Notify.info(isAr ? 'تم تحديث البيانات' : 'Data refreshed');
        });

        $(document).on('change', '.permission-checkbox', function() {
            updateSelectedCounter();
            if ($('.perm-filter-pill.active').data('state') !== 'all') {
                applyPermFilters();
            }
        });

        $(document).on('click', '.toggle-group-btn', function() {
            const $card = $(this).closest('.perm-group-card');
            const $boxes = $card.find('.perm-item-label:not(.d-none) .permission-checkbox');
            const allChecked = $boxes.length > 0 && $boxes.filter(':checked').length === $boxes.length;
            $boxes.prop('checked', !allChecked);
            updateSelectedCounter();
            if ($('.perm-filter-pill.active').data('state') !== 'all') {
                applyPermFilters();
            }
        });

        $('#modalPermSearch').on('input', applyPermFilters);
        $('#modalPermGroupFilter').on('change', applyPermFilters);
        $('#clearPermSearchBtn').on('click', function() {
            $('#modalPermSearch').val('').focus();
            applyPermFilters();
        });
        $(document).on('click', '.perm-filter-pill', function() {
            $('.perm-filter-pill').removeClass('active');
            $(this).addClass('active');
            applyPermFilters();
        });

        // View role details & permissions
        $(document).on('click', '.view-role-perms-btn', function() {
            const id = $(this).data('id');
            const role = (rolesTable.rawData || []).find(r => String(r.id) === String(id));
            if (!role) return;

            currentViewingRoleId = role.id;
            $('#viewRoleName').text(role.name || '—');
            $('#viewRoleUsersCount').text(role.users_count ?? 0);
            const perms = Array.isArray(role.permissions) ? role.permissions : [];
            $('#viewRolePermsCount').text(perms.length);

            if (perms.length > 0) {
                $('#viewRolePermsList').html(perms.map(p => `<span class="badge-v2 badge-info">${p}</span>`).join(''));
            } else {
                $('#viewRolePermsList').html(`<span class="text-muted small">${isAr ? 'لا توجد صلاحيات مخصصة لهذا الدور' : 'No permissions assigned'}</span>`);
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('viewRoleModal')).show();
        });

        $('#viewToEditRoleBtn').on('click', function() {
            if (!currentViewingRoleId) return;
            const viewModal = bootstrap.Modal.getInstance(document.getElementById('viewRoleModal'));
            if (viewModal) viewModal.hide();
            openEditRole(currentViewingRoleId);
        });

        function openEditRole(id) {
            const editUrl = "{{ route('admin.roles.edit', ':id') }}".replace(':id', id);
            $.get(editUrl, function(res) {
                if (res.success && res.role) {
                    resetRoleForm();
                    $('#role_id').val(res.role.id);
                    $('#role_name').val(res.role.name);
                    $('#roleModalTitle').text('{{ __("Edit Role") }}');

                    const assigned = Array.isArray(res.permissions) ? res.permissions : [];
                    $('.permission-checkbox').each(function() {
                        $(this).prop('checked', assigned.includes($(this).val()));
                    });
                    updateSelectedCounter();

                    bootstrap.Modal.getOrCreateInstance(document.getElementById('roleModal')).show();
                }
            }).fail(function(xhr) {
                Notify.error(xhr.responseJSON?.message || '{{ __("Failed to load role details") }}');
            });
        }

        $(document).on('click', '.edit-role-btn', function() {
            openEditRole($(this).data('id'));
        });

        $(document).on('click', '.delete-role-btn', function() {
            const id = $(this).data('id');
            const deleteUrl = "{{ route('admin.roles.destroy', ':id') }}".replace(':id', id);

            Notify.confirm({
                title: '{{ __("Are you sure?") }}',
                text: '{{ __("You won\'t be able to revert this!") }}',
                confirmButtonText: '{{ __("Yes, delete it!") }}'
            }).then(function(result) {
                if (result.isConfirmed) {
                    $.ajax({
                        url: deleteUrl,
                        type: 'DELETE',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function(res) {
                            if (res.success) {
                                rolesTable.reload();
                                Notify.success(res.message || '{{ __("Role deleted successfully") }}');
                            } else {
                                Notify.error(res.message || '{{ __("Failed to delete role") }}');
                            }
                        },
                        error: function(xhr) {
                            Notify.error(xhr.responseJSON?.message || '{{ __("Failed to delete role") }}');
                        }
                    });
                }
            });
        });

        $('#roleForm').on('submit', function(e) {
            e.preventDefault();
            const id = $('#role_id').val();
            const url = id
                ? "{{ route('admin.roles.update', ':id') }}".replace(':id', id)
                : "{{ route('admin.roles.store') }}";

            const $btn = $(this).find('button[type="submit"]');
            const origHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>');

            let data = $(this).serializeArray();
            if (id) data.push({ name: '_method', value: 'PUT' });

            $.ajax({
                url: url,
                type: 'POST',
                data: $.param(data),
                success: function(res) {
                    if (res.success) {
                        const modalEl = document.getElementById('roleModal');
                        const bsModal = bootstrap.Modal.getInstance(modalEl);
                        if (bsModal) bsModal.hide();
                        rolesTable.reload();
                        Notify.success(res.message || '{{ __("Role saved successfully") }}');
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        const firstErr = Object.values(xhr.responseJSON.errors)[0]?.[0];
                        Notify.error(firstErr || '{{ __("Validation failed.") }}');
                    } else {
                        Notify.error(xhr.responseJSON?.message || '{{ __("Failed to save role") }}');
                    }
                },
                complete: function() {
                    $btn.prop('disabled', false).html(origHtml);
                }
            });
        });
    });

    function resetRoleForm() {
        $('#roleForm')[0].reset();
        $('#role_id').val('');
        $('#roleModalTitle').text('{{ __("Add Role") }}');
        $('#modalPermSearch').val('');
        $('#modalPermGroupFilter').val('');
        $('.perm-filter-pill').removeClass('active').filter('[data-state="all"]').addClass('active');
        $('.permission-checkbox').prop('checked', false);
        updateSelectedCounter();
        applyPermFilters();
    }

    function toggleVisiblePermissions() {
        const $visibleBoxes = $('.perm-group-card:visible .perm-item-label:not(.d-none) .permission-checkbox');
        if ($visibleBoxes.length === 0) return;
        const allChecked = $visibleBoxes.filter(':checked').length === $visibleBoxes.length;
        $visibleBoxes.prop('checked', !allChecked);
        updateSelectedCounter();
        applyPermFilters();
    }

    function clearAllPermissions() {
        $('.permission-checkbox').prop('checked', false);
        updateSelectedCounter();
        applyPermFilters();
    }
</script>
@endpush
