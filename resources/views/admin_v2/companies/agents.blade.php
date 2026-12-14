@extends('admin_v2.layouts.app')

@section('title', (app()->getLocale() == 'ar' ? 'وكلاء وموظفو شركة ' : 'Agents for ') . $company->name)

@section('content')
@php
    $isAr = app()->getLocale() == 'ar';
    $totalAgents = $company->agents()->count();
    $activeAgents = $company->agents()->where('status', 'active')->count();
    $inactiveAgents = $company->agents()->where('status', 'inactive')->count();
@endphp
<div class="container-fluid p-0">

    <!-- Company Context Header -->
    <div class="admin-card mb-4" style="padding: 1.25rem 1.5rem;">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('admin.companies.index') }}" class="btn btn-icon" title="{{ $isAr ? 'العودة للشركات' : 'Back to Companies' }}" style="width: 40px; height: 40px; flex-shrink: 0;">
                    <i class="fa-solid {{ $isAr ? 'fa-arrow-right' : 'fa-arrow-left' }}"></i>
                </a>
                <img src="{{ $company->logo_url }}" alt="{{ $company->name }}" class="rounded-circle border shadow-sm" style="width: 52px; height: 52px; object-fit: cover; flex-shrink: 0;">
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h1 style="font-size: 1.35rem; font-weight: 800; color: var(--text-main); margin: 0;">
                            {{ $isAr ? 'إدارة وكلاء شركة' : 'Agents & Staff for' }}
                            <span style="color: var(--primary);">{{ $company->name }}</span>
                        </h1>
                        <span class="badge-v2 {{ $company->active ? 'badge-success' : 'badge-danger' }}">
                            {{ $company->active ? ($isAr ? 'نشطة' : 'Active') : ($isAr ? 'متوقفة' : 'Inactive') }}
                        </span>
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-3 mt-1" style="color: var(--text-muted); font-size: 0.82rem;">
                        <span><i class="fa-solid fa-envelope me-1"></i> {{ $company->email }}</span>
                        @if($company->phone)
                            <span dir="ltr"><i class="fa-solid fa-phone me-1"></i> {{ $company->phone_code ? '+' . $company->phone_code . ' ' : '' }}{{ $company->phone }}</span>
                        @endif
                        <span>
                            <i class="fa-solid fa-percent me-1"></i>
                            {{ $company->commission_type === 'fixed' ? number_format($company->commission_value ?? 0, 2) . ' SAR' : number_format($company->commission_value ?? 0, 2) . '%' }}
                        </span>
                    </div>
                </div>
            </div>

            <div>
                <button type="button" class="btn btn-primary shadow-sm" style="background: var(--primary); border: none; border-radius: var(--radius-md); font-weight: 700;" data-bs-toggle="modal" data-bs-target="#addAgentModal" onclick="resetAgentForm()">
                    <i class="fa-solid fa-user-plus me-1"></i> {{ $isAr ? 'إضافة وكيل جديد' : 'Add New Agent' }}
                </button>
            </div>
        </div>
    </div>

    <!-- KPI Stats -->
    <div class="stat-grid mb-4">
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'إجمالي الوكلاء' : 'Total Agents' }}</div>
                <div class="stat-value" id="statTotalAgents">{{ number_format($totalAgents) }}</div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-users"></i> {{ $isAr ? 'كل الحسابات' : 'All staff accounts' }}</div>
            </div>
            <div class="stat-icon icon-primary">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'وكلاء نشطون' : 'Active Agents' }}</div>
                <div class="stat-value text-success" id="statActiveAgents">{{ number_format($activeAgents) }}</div>
                <div class="stat-trend trend-up"><i class="fa-solid fa-circle-check"></i> {{ $isAr ? 'مفعل للدخول' : 'Enabled' }}</div>
            </div>
            <div class="stat-icon icon-success">
                <i class="fa-solid fa-user-check"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-label">{{ $isAr ? 'وكلاء موقوفون' : 'Inactive Agents' }}</div>
                <div class="stat-value text-danger" id="statInactiveAgents">{{ number_format($inactiveAgents) }}</div>
                <div class="stat-trend trend-down"><i class="fa-solid fa-circle-xmark"></i> {{ $isAr ? 'معطل مؤقتاً' : 'Disabled' }}</div>
            </div>
            <div class="stat-icon icon-danger">
                <i class="fa-solid fa-user-slash"></i>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="v2-filter-card mb-4">
        <div class="v2-filter-grid">
            <div>
                <label class="form-label">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> {{ $isAr ? 'بحث عن وكيل' : 'Search Agent' }}
                </label>
                <input type="text" id="custom-search" class="form-control" placeholder="{{ $isAr ? 'الاسم، البريد الإلكتروني أو الهاتف...' : 'Name, email, or phone...' }}">
            </div>

            <div>
                <label class="form-label">
                    <i class="fa-solid fa-toggle-on me-1"></i> {{ $isAr ? 'حالة الحساب' : 'Account Status' }}
                </label>
                <select id="filter-status" class="select2 form-select" data-placeholder="{{ $isAr ? 'جميع الحالات' : 'All Statuses' }}">
                    <option value="">{{ $isAr ? 'جميع الحالات' : 'All Statuses' }}</option>
                    <option value="active">{{ $isAr ? 'نشط (Active)' : 'Active' }}</option>
                    <option value="inactive">{{ $isAr ? 'غير نشط (Inactive)' : 'Inactive' }}</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Agents Table Card (V2Table Engine) -->
    <div class="admin-card p-0 mb-4" style="overflow: hidden;">
        <div class="card-header-flex p-3 m-0" style="background: var(--bg-card); border-bottom: 1px solid var(--border-color);">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-users-gear text-primary me-2"></i> {{ $isAr ? 'قائمة الوكلاء المعتمدين' : 'Authorized Agents List' }}
                </div>
            </div>
            <div class="v2-header-tools">
                <button type="button" id="refreshAgentsBtn" class="btn btn-sm btn-icon" title="{{ $isAr ? 'تحديث الجدول' : 'Refresh' }}" style="height: 34px; width: 34px;">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </button>
            </div>
        </div>

        <div class="v2-table-responsive">
            <table id="agents-table" class="v2-table w-full">
                <thead>
                    <tr>
                        <th data-sort="name">{{ $isAr ? 'اسم الوكيل' : 'Agent Name' }}</th>
                        <th data-sort="email">{{ $isAr ? 'البريد الإلكتروني' : 'Email' }}</th>
                        <th>{{ $isAr ? 'رقم الهاتف' : 'Phone' }}</th>
                        <th data-sort="status">{{ $isAr ? 'الحالة' : 'Status' }}</th>
                        <th style="text-align: center; width: 140px;">{{ $isAr ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

</div>

<!-- Add Agent Modal -->
<div class="modal fade" id="addAgentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 px-4 py-3">
                <h5 class="modal-title fw-bold text-primary">
                    <i class="fa-solid fa-user-plus me-2"></i> {{ $isAr ? 'إضافة وكيل جديد للشركة' : 'Add New Agent' }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addAgentForm" action="{{ route('admin.companies.agents.store', $company->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-bold small">{{ $isAr ? 'الاسم الأول' : 'First Name' }} <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-bold small">{{ $isAr ? 'اسم العائلة' : 'Last Name' }} <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold small">{{ $isAr ? 'البريد الإلكتروني' : 'Email' }} <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="agent@company.com" required>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-bold small">{{ $isAr ? 'رمز الدولة' : 'Code' }} <span class="text-danger">*</span></label>
                            <select name="country_code" id="add_agent_country_code" class="form-select" style="width: 100%;" required>
                                @if(isset($countries) && $countries->count())
                                    @foreach($countries as $country)
                                        <option value="{{ $country->phonecode }}" {{ $country->phonecode == '966' ? 'selected' : '' }}>
                                            +{{ $country->phonecode }} ({{ $country->name }})
                                        </option>
                                    @endforeach
                                @else
                                    <option value="966" selected>+966</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-sm-8">
                            <label class="form-label fw-bold small">{{ $isAr ? 'رقم الهاتف' : 'Phone' }} <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control" placeholder="5xxxxxxxx" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-bold small">{{ $isAr ? 'كلمة المرور' : 'Password' }} <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" minlength="8" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-bold small">{{ $isAr ? 'تأكيد كلمة المرور' : 'Confirm Password' }} <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">{{ $isAr ? 'إلغاء' : 'Cancel' }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" style="background: var(--primary); border: none; font-weight: 700;">
                        <i class="fa-solid fa-save me-1"></i> {{ $isAr ? 'حفظ الوكيل' : 'Save Agent' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Agent Modal -->
<div class="modal fade" id="editAgentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 px-4 py-3">
                <h5 class="modal-title fw-bold text-primary">
                    <i class="fa-solid fa-pen-to-square me-2"></i> {{ $isAr ? 'تعديل بيانات الوكيل' : 'Edit Agent' }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editAgentForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-bold small">{{ $isAr ? 'الاسم الأول' : 'First Name' }} <span class="text-danger">*</span></label>
                            <input type="text" id="edit_first_name" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-bold small">{{ $isAr ? 'اسم العائلة' : 'Last Name' }} <span class="text-danger">*</span></label>
                            <input type="text" id="edit_last_name" name="last_name" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold small">{{ $isAr ? 'البريد الإلكتروني' : 'Email' }} <span class="text-danger">*</span></label>
                            <input type="email" id="edit_email" name="email" class="form-control" required>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-bold small">{{ $isAr ? 'رمز الدولة' : 'Code' }} <span class="text-danger">*</span></label>
                            <select id="edit_country_code" name="country_code" class="form-select" style="width: 100%;" required>
                                @if(isset($countries) && $countries->count())
                                    @foreach($countries as $country)
                                        <option value="{{ $country->phonecode }}">
                                            +{{ $country->phonecode }} ({{ $country->name }})
                                        </option>
                                    @endforeach
                                @else
                                    <option value="966">+966</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-sm-8">
                            <label class="form-label fw-bold small">{{ $isAr ? 'رقم الهاتف' : 'Phone' }} <span class="text-danger">*</span></label>
                            <input type="text" id="edit_phone" name="phone" class="form-control" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-bold small">{{ $isAr ? 'كلمة المرور الجديدة (اختياري)' : 'New Password (optional)' }}</label>
                            <input type="password" id="edit_password" name="password" class="form-control" minlength="8" placeholder="{{ $isAr ? 'اتركها فارغة للإبقاء على الحالية' : 'Leave empty to keep current' }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-bold small">{{ $isAr ? 'تأكيد كلمة المرور الجديدة' : 'Confirm New Password' }}</label>
                            <input type="password" id="edit_password_confirmation" name="password_confirmation" class="form-control" minlength="8">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">{{ $isAr ? 'إلغاء' : 'Cancel' }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" style="background: var(--primary); border: none; font-weight: 700;">
                        <i class="fa-solid fa-save me-1"></i> {{ $isAr ? 'تحديث البيانات' : 'Update Agent' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let agentsTable;
const agentsDataUrl = "{{ route('admin.companies.agents.data', $company->id) }}";
const isAr = {{ $isAr ? 'true' : 'false' }};

document.addEventListener('DOMContentLoaded', function() {
    agentsTable = new V2Table('#agents-table', {
        ajax: {
            url: agentsDataUrl,
            data: function() {
                return {
                    status: $('#filter-status').val()
                };
            }
        },
        searchInput: '#custom-search',
        perPage: 15,
        perPageOptions: [10, 25, 50, 100],
        columns: [
            { data: 'name', className: 'font-bold' },
            { data: 'email' },
            { data: 'phone', className: 'font-mono' },
            { data: 'status' },
            {
                data: 'actions',
                orderable: false,
                searchable: false,
                className: 'text-center',
                render: function(data, row) {
                    if (!row || !row.id) return data || '';
                    const id = row.id;
                    return `
                        <div class="v2-actions-inline" data-v2-compact="1">
                            <button type="button" class="v2-action-btn v2-action-btn-edit" title="${isAr ? 'تعديل البيانات' : 'Edit'}" onclick="editAgent(${id})">
                                <i class="fa-solid fa-pen-to-square text-primary"></i>
                            </button>
                            <button type="button" class="v2-action-btn" title="${isAr ? 'تبديل الحالة' : 'Toggle Status'}" onclick="toggleAgentStatus(${id})">
                                <i class="fa-solid fa-ban text-warning"></i>
                            </button>
                            <button type="button" class="v2-action-btn v2-action-btn-delete" title="${isAr ? 'حذف الوكيل' : 'Delete'}" onclick="deleteAgent(${id})">
                                <i class="fa-solid fa-trash text-danger"></i>
                            </button>
                        </div>
                    `;
                }
            }
        ]
    });

    $('#filter-status').on('change', function() {
        agentsTable.reload(true);
    });

    $('#refreshAgentsBtn').on('click', function() {
        agentsTable.reload();
        Notify.info(isAr ? 'تم تحديث البيانات' : 'Data refreshed');
    });

    if ($.fn.select2) {
        $('#add_agent_country_code').select2({ dropdownParent: $('#addAgentModal'), width: '100%' });
        $('#edit_country_code').select2({ dropdownParent: $('#editAgentModal'), width: '100%' });
    }

    function submitAgentForm(formEl, modalId, successMsg, resetOnSuccess) {
        const $form = $(formEl);
        const $btn = $form.find('button[type="submit"]');
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>');

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            success: function(res) {
                const modalEl = document.getElementById(modalId);
                const bsModal = bootstrap.Modal.getInstance(modalEl);
                if (bsModal) bsModal.hide();
                if (resetOnSuccess) formEl.reset();
                agentsTable.reload();
                Notify.success(res.message || successMsg);
            },
            error: function(xhr) {
                if (xhr.status === 422 && xhr.responseJSON?.errors) {
                    const firstErr = Object.values(xhr.responseJSON.errors)[0]?.[0];
                    Notify.error(firstErr || (isAr ? 'يرجى التحقق من البيانات المدخلة' : 'Validation failed'));
                } else {
                    Notify.error(xhr.responseJSON?.message || (isAr ? 'حدث خطأ أثناء الحفظ' : 'Error saving agent'));
                }
            },
            complete: function() {
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
    }

    $('#addAgentForm').on('submit', function(e) {
        e.preventDefault();
        submitAgentForm(this, 'addAgentModal', isAr ? 'تمت إضافة الوكيل بنجاح' : 'Agent added successfully', true);
    });

    $('#editAgentForm').on('submit', function(e) {
        e.preventDefault();
        submitAgentForm(this, 'editAgentModal', isAr ? 'تم تحديث بيانات الوكيل' : 'Agent updated successfully', false);
    });
});

function resetAgentForm() {
    const form = document.getElementById('addAgentForm');
    if (form) form.reset();
    $('#add_agent_country_code').val('966').trigger('change');
}

function editAgent(id) {
    const editUrl = "{{ route('admin.companies.agents.edit', ':id') }}".replace(':id', id);
    const updateUrl = "{{ route('admin.companies.agents.update', ':id') }}".replace(':id', id);
    $.get(editUrl, function(response) {
        const agent = response.data || response;
        $('#edit_first_name').val(agent.first_name || '');
        $('#edit_last_name').val(agent.last_name || '');
        $('#edit_email').val(agent.email || '');
        const cleanCode = String(agent.country_code || '966').replace(/^\+/, '');
        $('#edit_country_code').val(cleanCode).trigger('change');
        $('#edit_phone').val(agent.phone || '');
        $('#edit_password').val('');
        $('#edit_password_confirmation').val('');
        $('#editAgentForm').attr('action', updateUrl);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editAgentModal')).show();
    }).fail(function() {
        Notify.error(isAr ? 'تعذر جلب بيانات الوكيل' : 'Failed to load agent data');
    });
}

function toggleAgentStatus(id) {
    const toggleUrl = "{{ route('admin.companies.agents.toggle-status', ':id') }}".replace(':id', id);
    Notify.confirm({
        title: isAr ? 'تغيير حالة الوكيل' : 'Toggle Agent Status',
        text: isAr ? 'هل تريد تغيير حالة تفعيل حساب هذا الوكيل؟' : 'Do you want to toggle this agent status?',
        confirmButtonText: isAr ? 'نعم، غيّر الحالة' : 'Yes, Toggle'
    }).then(result => {
        if (result.isConfirmed) {
            $.post(toggleUrl, { _token: '{{ csrf_token() }}' }, function(res) {
                agentsTable.reload();
                Notify.success(res.message || (isAr ? 'تم تغيير حالة الوكيل' : 'Agent status updated'));
            }).fail(function() {
                Notify.error(isAr ? 'فشل تغيير الحالة' : 'Failed to toggle status');
            });
        }
    });
}

function deleteAgent(id) {
    const deleteUrl = "{{ route('admin.companies.agents.destroy', ':id') }}".replace(':id', id);
    Notify.confirm({
        title: isAr ? 'حذف الوكيل' : 'Delete Agent',
        text: isAr ? 'هل أنت متأكد من حذف حساب هذا الوكيل نهائياً؟' : 'Are you sure you want to delete this agent?',
        confirmButtonText: isAr ? 'نعم، احذف' : 'Yes, Delete'
    }).then(result => {
        if (result.isConfirmed) {
            $.ajax({
                url: deleteUrl,
                method: 'DELETE',
                data: { _token: '{{ csrf_token() }}' },
                success: function(res) {
                    agentsTable.reload();
                    Notify.success(res.message || (isAr ? 'تم حذف الوكيل بنجاح' : 'Agent deleted successfully'));
                },
                error: function() {
                    Notify.error(isAr ? 'فشل حذف الوكيل' : 'Failed to delete agent');
                }
            });
        }
    });
}
</script>
@endpush
