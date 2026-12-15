@extends('admin_v2.layouts.app')

@section('title', app()->getLocale() == 'ar' ? 'صحة النظام والصيانة الذكية' : 'System Health & Maintenance Hub')

@push('styles')
<style>
    .health-hero-v2 {
        background: linear-gradient(135deg, #091026 0%, #0d2259 50%, #1e3a8a 100%);
        border-radius: var(--radius-lg);
        padding: 28px;
        color: #fff;
        position: relative;
        overflow: hidden;
        margin-bottom: 25px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.12);
    }
    .pulse-dot-v2 {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
        animation: pulse-green-v2 2s infinite;
    }
    @keyframes pulse-green-v2 {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(34, 197, 94, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
    }
    .terminal-window-v2 {
        background: #090d16;
        border-radius: 14px;
        color: #38bdf8;
        font-family: 'Courier New', Courier, monospace;
        padding: 18px;
        font-size: 0.85rem;
        max-height: 250px;
        overflow-y: auto;
        direction: ltr;
        text-align: left;
    }
    .log-item-v2 {
        border-radius: 10px;
        border-inline-start: 4px solid var(--border-color);
        background: var(--bg-card);
        padding: 14px 18px;
        margin-bottom: 10px;
    }
    .log-item-v2.level-ERROR, .log-item-v2.level-CRITICAL {
        border-inline-start-color: #ef4444;
        background: rgba(239, 68, 68, 0.04);
    }
    .log-item-v2.level-WARNING {
        border-inline-start-color: #f59e0b;
        background: rgba(245, 158, 11, 0.04);
    }
    .log-item-v2.level-INFO {
        border-inline-start-color: #3b82f6;
    }
</style>
@endpush

@section('content')
<div class="container-fluid p-0">

    <!-- Hero Banner -->
    <div class="health-hero-v2">
        <div class="row align-items-center gy-3">
            <div class="col-lg-7">
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    @php
                        $statusClass = match($health['overview']['status'] ?? 'healthy') {
                            'healthy' => 'bg-success text-white',
                            'warning' => 'bg-warning text-dark',
                            'critical' => 'bg-danger text-white',
                            'maintenance' => 'bg-info text-white',
                            default => 'bg-secondary text-white'
                        };
                    @endphp
                    <span class="badge {{ $statusClass }} py-2 px-3 rounded-pill d-inline-flex align-items-center gap-2" id="hero-status-badge">
                        <span class="pulse-dot-v2 bg-white"></span>
                        <i class="{{ $health['overview']['icon'] ?? 'fas fa-heartbeat' }}"></i>
                        <span id="hero-status-label">{{ $health['overview']['label'] ?? 'Healthy' }}</span>
                    </span>
                    <span class="badge bg-white bg-opacity-25 text-white">
                        <i class="fa-solid fa-server me-1"></i> Laravel v{{ $health['environment']['laravel_version'] ?? '11' }}
                    </span>
                    <span class="badge bg-white bg-opacity-25 text-white">
                        <i class="fa-brands fa-php me-1"></i> PHP {{ $health['environment']['php_version'] ?? '8.2' }}
                    </span>
                    <span class="badge bg-white bg-opacity-25 text-white">
                        <i class="fa-solid fa-globe me-1"></i> {{ strtoupper($health['environment']['app_env'] ?? 'local') }}
                    </span>
                </div>
                <h2 class="text-white fw-bold mb-1" style="font-size: 1.5rem;">{{ __('System Health & Maintenance Hub') }}</h2>
                <p class="text-light text-opacity-75 mb-0" style="font-size: 0.88rem;" id="hero-status-message">
                    {{ $health['overview']['message'] ?? '' }}
                </p>
            </div>
            <div class="col-lg-5 text-lg-end">
                <div class="d-flex justify-content-lg-end align-items-center gap-2 flex-wrap">
                    @if(Route::has('system.status.public'))
                    <a href="{{ route('system.status.public') }}" target="_blank" class="btn btn-outline-light btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> {{ __('Public Status Page') }}
                    </a>
                    @endif
                    <button type="button" class="btn btn-light btn-sm rounded-pill px-3 font-bold" id="btn-refresh-health">
                        <i class="fa-solid fa-arrows-rotate me-1" id="refresh-spinner"></i> {{ __('Refresh Metrics') }}
                    </button>
                </div>
                <small class="text-white text-opacity-50 d-block mt-2">
                    <i class="fa-regular fa-clock me-1"></i> {{ __('Server Time:') }} <span id="live-server-time">{{ $health['server']['server_time'] ?? now()->toTimeString() }}</span>
                </small>
            </div>
        </div>
    </div>

    <!-- Top Metrics Cards -->
    <div class="row g-3 mb-4">
        <!-- Disk -->
        <div class="col-xl-3 col-md-6">
            <div class="admin-card p-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <small class="text-muted d-block mb-1">{{ __('Storage Space (Disk)') }}</small>
                        <h4 class="fw-bold mb-1 text-main" id="metric-disk-usage">{{ $health['server']['disk_used'] ?? '0' }} / {{ $health['server']['disk_total'] ?? '0' }}</h4>
                    </div>
                    <span class="badge {{ ($health['server']['disk_used_pct'] ?? 0) > 85 ? 'bg-danger' : 'bg-primary' }} rounded-pill" id="metric-disk-pct">
                        {{ $health['server']['disk_used_pct'] ?? '0' }}% {{ __('Used') }}
                    </span>
                </div>
                <div class="progress mt-3" style="height: 6px; border-radius: 3px;">
                    <div class="progress-bar {{ ($health['server']['disk_used_pct'] ?? 0) > 85 ? 'bg-danger' : 'bg-primary' }}" id="metric-disk-bar" style="width: {{ $health['server']['disk_used_pct'] ?? 0 }}%"></div>
                </div>
                <small class="text-muted d-block mt-2">
                    <i class="fa-solid fa-circle-check text-success me-1"></i> <span id="metric-disk-free">{{ $health['server']['disk_free'] ?? '0' }}</span> {{ __('Free space available') }}
                </small>
            </div>
        </div>

        <!-- DB -->
        <div class="col-xl-3 col-md-6">
            <div class="admin-card p-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <small class="text-muted d-block mb-1">{{ __('Database Latency') }}</small>
                        <h4 class="fw-bold mb-1 text-main" id="metric-db-latency">{{ $health['database']['latency_ms'] ?? 0 }} <span class="fs-6 text-muted">ms</span></h4>
                    </div>
                    <span class="badge {{ ($health['database']['connected'] ?? false) ? 'bg-success' : 'bg-danger' }} rounded-pill" id="metric-db-status">
                        {{ ($health['database']['connected'] ?? false) ? __('Connected') : __('Disconnected') }}
                    </span>
                </div>
                <div class="d-flex justify-content-between text-muted small mt-3 pt-2 border-top" style="border-color: var(--border-light) !important;">
                    <span><i class="fa-solid fa-table me-1"></i> <span id="metric-db-tables">{{ $health['database']['tables_count'] ?? 0 }}</span> {{ __('Tables') }}</span>
                    <span><i class="fa-solid fa-weight-hanging me-1"></i> <span id="metric-db-size">{{ $health['database']['size'] ?? '0 MB' }}</span></span>
                </div>
                <small class="text-muted d-block mt-1">
                    {{ __('Driver:') }} <strong>{{ strtoupper($health['database']['driver'] ?? 'MYSQL') }}</strong>
                </small>
            </div>
        </div>

        <!-- Memory -->
        <div class="col-xl-3 col-md-6">
            <div class="admin-card p-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <small class="text-muted d-block mb-1">{{ __('PHP Memory Usage') }}</small>
                        <h4 class="fw-bold mb-1 text-main" id="metric-memory-used">{{ $health['server']['memory_used'] ?? '0 MB' }}</h4>
                    </div>
                    <span class="badge bg-purple text-dark rounded-pill" style="background: rgba(168,85,247,0.15); color: #7e22ce;">
                        {{ __('Limit:') }} {{ $health['server']['memory_limit'] ?? '256M' }}
                    </span>
                </div>
                <div class="d-flex justify-content-between text-muted small mt-3 pt-2 border-top" style="border-color: var(--border-light) !important;">
                    <span>{{ __('Peak:') }} <strong id="metric-memory-peak">{{ $health['server']['memory_peak'] ?? '0 MB' }}</strong></span>
                    <span>{{ $health['server']['timezone'] ?? 'UTC' }}</span>
                </div>
                <small class="text-muted d-block mt-1">
                    <i class="fa-solid fa-microchip me-1"></i> {{ $health['server']['os'] ?? 'Linux/Windows' }}
                </small>
            </div>
        </div>

        <!-- Queues & Errors -->
        <div class="col-xl-3 col-md-6">
            <div class="admin-card p-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <small class="text-muted d-block mb-1">{{ __('Queue & Error Status') }}</small>
                        <h4 class="fw-bold mb-1 text-main {{ ($health['queue']['failed_count'] ?? 0) > 0 ? 'text-danger' : '' }}" id="metric-failed-jobs">
                            {{ $health['queue']['failed_count'] ?? 0 }} <span class="fs-6 text-muted">{{ __('Failed') }}</span>
                        </h4>
                    </div>
                    <span class="badge {{ ($health['logs_summary']['error_count'] ?? 0) > 0 ? 'bg-danger' : 'bg-success' }} rounded-pill" id="metric-log-errors">
                        {{ $health['logs_summary']['error_count'] ?? 0 }} {{ __('Log Errors') }}
                    </span>
                </div>
                <div class="d-flex justify-content-between text-muted small mt-3 pt-2 border-top" style="border-color: var(--border-light) !important;">
                    <span>{{ __('Log Size:') }} <strong id="metric-log-size">{{ $health['logs_summary']['size'] ?? '0 KB' }}</strong></span>
                    <span>{{ __('Driver:') }} {{ $health['queue']['driver'] ?? 'sync' }}</span>
                </div>
                <small class="text-muted d-block mt-1">
                    @if(($health['queue']['failed_count'] ?? 0) > 0)
                        <a href="javascript:void(0)" class="text-danger fw-bold action-trigger" data-action="queue-retry">
                            <i class="fa-solid fa-arrows-rotate me-1"></i> {{ __('Retry Failed Jobs') }}
                        </a>
                    @else
                        <i class="fa-solid fa-check text-success me-1"></i> {{ __('All background queues clear') }}
                    @endif
                </small>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs mb-4 border-bottom" id="healthTabs" role="tablist" style="border-color: var(--border-light) !important;">
        <li class="nav-item">
            <button class="nav-link active font-bold py-2 px-3 border-0" data-bs-toggle="tab" data-bs-target="#tab-overview" type="button" role="tab" style="border-bottom: 2px solid var(--primary) !important; color: var(--text-main);">
                <i class="fa-solid fa-heart-pulse me-2"></i> {{ __('System Components & Environment') }}
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link font-bold py-2 px-3 border-0" data-bs-toggle="tab" data-bs-target="#tab-ops" type="button" role="tab" style="color: var(--text-muted);">
                <i class="fa-solid fa-screwdriver-wrench me-2"></i> {{ __('Maintenance & Quick Operations') }}
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link font-bold py-2 px-3 border-0" data-bs-toggle="tab" data-bs-target="#tab-logs" type="button" role="tab" style="color: var(--text-muted);">
                <i class="fa-solid fa-file-code me-2"></i> {{ __('Live Error Logs') }}
                @if(($health['logs_summary']['error_count'] ?? 0) > 0)
                    <span class="badge bg-danger rounded-pill ms-1" id="tab-logs-error-badge">{{ $health['logs_summary']['error_count'] }}</span>
                @else
                    <span class="badge bg-danger rounded-pill ms-1 d-none" id="tab-logs-error-badge">0</span>
                @endif
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link font-bold py-2 px-3 border-0" data-bs-toggle="tab" data-bs-target="#tab-backups" type="button" role="tab" style="color: var(--text-muted);">
                <i class="fa-solid fa-database me-2"></i> {{ __('Instant Backup Hub') }}
                @if(($backupStats['total_count'] ?? 0) > 0)
                    <span class="badge bg-success rounded-pill ms-1">{{ $backupStats['total_count'] }}</span>
                @endif
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link font-bold py-2 px-3 border-0" data-bs-toggle="tab" data-bs-target="#tab-benchmark" type="button" role="tab" style="color: var(--text-muted);">
                <i class="fa-solid fa-network-wired me-2"></i> {{ __('Suppliers & APIs Benchmark') }}
            </button>
        </li>
    </ul>

    <!-- Tab Contents -->
    <div class="tab-content" id="healthTabsContent">
        <!-- TAB 1: Components & Overview -->
        <div class="tab-pane fade show active" id="tab-overview" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="admin-card p-4 mb-4">
                        <h6 style="font-weight: 800; color: var(--text-main); margin-bottom: 1.25rem;">
                            <i class="fa-solid fa-network-wired text-primary me-2"></i> {{ __('Critical Platform Services') }}
                        </h6>

                        <div class="table-responsive">
                            <table class="table align-middle mb-0" style="width: 100%; font-size: 0.85rem;">
                                <thead>
                                    <tr>
                                        <th>{{ __('Service / Component') }}</th>
                                        <th>{{ __('Details & Configuration') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <strong>{{ __('Primary Database') }}</strong>
                                            <small class="text-muted d-block">{{ __('MySQL / Relational Storage') }}</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ $health['database']['driver'] ?? 'mysql' }}</span>
                                            <span class="text-muted ms-2 small">{{ $health['database']['database'] ?? '' }}</span>
                                        </td>
                                        <td>
                                            @if($health['database']['connected'] ?? false)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">
                                                    <i class="fa-solid fa-circle-check me-1"></i> {{ __('Healthy') }} ({{ $health['database']['latency_ms'] ?? 0 }}ms)
                                                </span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill">
                                                    <i class="fa-solid fa-circle-xmark me-1"></i> {{ __('Disconnected') }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <strong>{{ __('Cache & Memory Store') }}</strong>
                                            <small class="text-muted d-block">{{ __('Application Cache Driver') }}</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ $health['cache']['driver'] ?? 'file' }}</span>
                                            <span class="text-muted ms-2 small">{{ $health['cache']['latency_ms'] ?? 0 }}ms</span>
                                        </td>
                                        <td>
                                            @if(($health['cache']['writable'] ?? false) && ($health['cache']['readable'] ?? false))
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">
                                                    <i class="fa-solid fa-circle-check me-1"></i> {{ __('Active & Writable') }}
                                                </span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill">
                                                    {{ __('Cache Error') }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <strong>{{ __('Storage & Symlinks') }}</strong>
                                            <small class="text-muted d-block">{{ __('Public Storage Media Symlink') }}</small>
                                        </td>
                                        <td>
                                            <span class="badge {{ ($health['storage']['storage_writable'] ?? false) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} border">
                                                storage/ {{ ($health['storage']['storage_writable'] ?? false) ? __('Writable') : __('Protected') }}
                                            </span>
                                        </td>
                                        <td>
                                            @if(($health['storage']['symlink_valid'] ?? false) && ($health['storage']['storage_writable'] ?? false))
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">
                                                    <i class="fa-solid fa-circle-check me-1"></i> {{ __('Ready') }}
                                                </span>
                                            @else
                                                <button class="btn btn-warning btn-sm rounded-pill action-trigger px-3" data-action="storage-link">
                                                    <i class="fa-solid fa-link me-1"></i> {{ __('Fix Symlink') }}
                                                </button>
                                            @endif
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <strong>{{ __('Email & Notifications (SMTP)') }}</strong>
                                            <small class="text-muted d-block">{{ __('Transactional Mails & Vouchers') }}</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ $health['services']['mail']['driver'] ?? 'smtp' }}</span>
                                            <span class="text-muted ms-2 small">{{ $health['services']['mail']['host'] ?? '127.0.0.1' }}</span>
                                        </td>
                                        <td>
                                            @if(($health['services']['mail']['status'] ?? '') === 'good')
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">
                                                    <i class="fa-solid fa-circle-check me-1"></i> {{ __('Configured') }}
                                                </span>
                                            @else
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-1 rounded-pill">
                                                    <i class="fa-solid fa-circle-info me-1"></i> {{ __('Default Config') }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Failed Queue Jobs Card -->
                    <div class="admin-card p-4" id="failed-jobs-card">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <h6 style="font-weight: 800; color: var(--text-main); margin: 0;">
                                <i class="fa-solid fa-layer-group text-danger me-2"></i> {{ __('Failed Queue Jobs') }}
                                <span class="badge {{ count($failedJobs) > 0 ? 'bg-danger' : 'bg-success' }} rounded-pill ms-1" id="failed-jobs-count-badge">{{ count($failedJobs) }}</span>
                            </h6>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm font-bold" id="btn-retry-failed-jobs" {{ count($failedJobs) === 0 ? 'disabled' : '' }}>
                                    <i class="fa-solid fa-arrows-rotate me-1"></i> {{ __('Retry All') }}
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm font-bold" id="btn-flush-failed-jobs" {{ count($failedJobs) === 0 ? 'disabled' : '' }}>
                                    <i class="fa-solid fa-trash me-1"></i> {{ __('Flush All') }}
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive" id="failed-jobs-table-wrap">
                            @if(count($failedJobs) > 0)
                                <table class="table align-middle mb-0" style="width: 100%; font-size: 0.82rem;">
                                    <thead>
                                        <tr>
                                            <th>{{ __('UUID / Queue') }}</th>
                                            <th>{{ __('Exception') }}</th>
                                            <th>{{ __('Failed At') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($failedJobs as $job)
                                            <tr>
                                                <td>
                                                    <span class="font-monospace d-block text-main">{{ \Illuminate\Support\Str::limit($job->uuid ?? ('#' . $job->id), 18) }}</span>
                                                    <small class="text-muted">{{ $job->connection ?? '' }} / {{ $job->queue ?? 'default' }}</small>
                                                </td>
                                                <td class="text-danger text-break" style="max-width: 340px;">
                                                    {{ \Illuminate\Support\Str::limit($job->exception ?? '', 120) }}
                                                </td>
                                                <td class="text-muted text-nowrap">{{ $job->failed_at ?? '' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="text-center py-3 text-muted small">
                                    <i class="fa-solid fa-circle-check text-success me-1"></i> {{ __('No failed background jobs recorded.') }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="admin-card p-4">
                        <h6 style="font-weight: 800; color: var(--text-main); margin-bottom: 1.25rem;">
                            <i class="fa-brands fa-php text-primary me-2"></i> {{ __('Environment Specs') }}
                        </h6>

                        <ul class="list-group list-group-flush small">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2" style="background: transparent;">
                                <span class="text-muted">{{ __('PHP Version') }}</span>
                                <strong>{{ $health['environment']['php_version'] ?? '8.2' }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2" style="background: transparent;">
                                <span class="text-muted">{{ __('Laravel Version') }}</span>
                                <strong>v{{ $health['environment']['laravel_version'] ?? '11' }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2" style="background: transparent;">
                                <span class="text-muted">{{ __('App Environment') }}</span>
                                <span class="badge bg-dark">{{ $health['environment']['app_env'] ?? 'local' }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2" style="background: transparent;">
                                <span class="text-muted">{{ __('Debug Mode') }}</span>
                                <span class="badge {{ ($health['environment']['app_debug'] ?? false) ? 'bg-warning text-dark' : 'bg-success' }}">
                                    {{ ($health['environment']['app_debug'] ?? false) ? __('ON') : __('OFF') }}
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2" style="background: transparent;">
                                <span class="text-muted">{{ __('Max Execution') }}</span>
                                <strong>{{ $health['environment']['max_execution'] ?? '60s' }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2" style="background: transparent;">
                                <span class="text-muted">{{ __('Upload Max') }}</span>
                                <strong>{{ $health['environment']['upload_max'] ?? '64M' }}</strong>
                            </li>
                        </ul>

                        <h6 class="font-bold mt-4 mb-2 small text-main">{{ __('PHP Core Extensions') }}</h6>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach(($health['environment']['extensions'] ?? []) as $ext => $loaded)
                                <span class="badge {{ $loaded ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger' }} rounded-pill px-2 py-1" style="font-size: 0.7rem;">
                                    <i class="fa-solid {{ $loaded ? 'fa-check' : 'fa-xmark' }} me-1"></i> {{ $ext }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: Maintenance & Operations -->
        <div class="tab-pane fade" id="tab-ops" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="admin-card p-4 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 style="font-weight: 800; color: var(--text-main); margin: 0;">
                                <i class="fa-solid fa-shield-virus text-warning me-2"></i> {{ __('Smart Maintenance Mode') }}
                            </h6>
                            <span class="badge {{ ($health['maintenance']['is_down'] ?? false) ? 'bg-danger' : 'bg-success' }} rounded-pill px-3 py-2 font-bold">
                                {{ ($health['maintenance']['is_down'] ?? false) ? __('DOWN (Maintenance)') : __('LIVE (Online)') }}
                            </span>
                        </div>

                        <p class="text-muted small">
                            {{ __('When maintenance mode is enabled, visitors will see a 503 screen, while administrators can bypass it using a secret token.') }}
                        </p>

                        @if($health['maintenance']['is_down'] ?? false)
                            <div class="p-3 mb-3 rounded-3" style="background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.2);">
                                <strong class="text-main d-block mb-1">{{ __('Site is currently in Maintenance Mode') }}</strong>
                                @if(!empty($health['maintenance']['message']))
                                    <p class="text-muted small mb-2">{{ $health['maintenance']['message'] }}</p>
                                @endif
                                @if(!empty($health['maintenance']['secret']))
                                    <div class="input-group my-2">
                                        <input type="text" class="form-control form-control-sm" id="bypass-url-input" value="{{ url('/' . $health['maintenance']['secret']) }}" readonly>
                                        <button class="btn btn-dark btn-sm" type="button" id="btn-copy-bypass">
                                            <i class="fa-solid fa-copy me-1"></i> {{ __('Copy URL') }}
                                        </button>
                                    </div>
                                @endif
                            </div>

                            <button type="button" class="btn btn-success w-100 font-bold py-2" id="btn-disable-maintenance">
                                <i class="fa-solid fa-power-off me-2"></i> {{ __('Disable Maintenance Mode (Bring Site Online)') }}
                            </button>
                        @else
                            <form id="form-enable-maintenance">
                                <div class="mb-3">
                                    <label class="form-label font-bold text-sm">{{ __('Custom Visitor Message') }}</label>
                                    <input type="text" class="form-control form-control-sm" name="message" placeholder="{{ __('We are performing scheduled maintenance. We will be back shortly.') }}">
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label font-bold text-sm">{{ __('Secret Bypass Token') }}</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control" name="secret" id="maintenance-secret-input" value="{{ Str::random(16) }}">
                                            <button class="btn btn-outline-secondary" type="button" id="btn-gen-secret" title="Generate">
                                                <i class="fa-solid fa-shuffle"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label font-bold text-sm">{{ __('Retry-After (Seconds)') }}</label>
                                        <input type="number" class="form-control form-control-sm" name="retry" value="60" min="10">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-danger w-100 font-bold py-2">
                                    <i class="fa-solid fa-wrench me-2"></i> {{ __('Enable Maintenance Mode') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="admin-card p-4 h-100">
                        <h6 style="font-weight: 800; color: var(--text-main); margin-bottom: 1.25rem;">
                            <i class="fa-solid fa-bolt text-primary me-2"></i> {{ __('One-Click Performance & Cache Control') }}
                        </h6>

                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <button class="btn btn-outline-primary w-100 p-2 text-start action-trigger" data-action="clear-cache" style="border-radius: 10px;">
                                    <strong class="d-block text-main">{{ __('Clear App Cache') }}</strong>
                                    <small class="text-muted">{{ __('Purge memory and cache') }}</small>
                                </button>
                            </div>
                            <div class="col-sm-6">
                                <button class="btn btn-outline-primary w-100 p-2 text-start action-trigger" data-action="cache-config" style="border-radius: 10px;">
                                    <strong class="d-block text-main">{{ __('Cache Config') }}</strong>
                                    <small class="text-muted">{{ __('Build unified config') }}</small>
                                </button>
                            </div>
                            <div class="col-sm-6">
                                <button class="btn btn-outline-primary w-100 p-2 text-start action-trigger" data-action="cache-route" style="border-radius: 10px;">
                                    <strong class="d-block text-main">{{ __('Cache Routes') }}</strong>
                                    <small class="text-muted">{{ __('Optimize URL routing') }}</small>
                                </button>
                            </div>
                            <div class="col-sm-6">
                                <button class="btn btn-outline-primary w-100 p-2 text-start action-trigger" data-action="clear-view" style="border-radius: 10px;">
                                    <strong class="d-block text-main">{{ __('Clear Views') }}</strong>
                                    <small class="text-muted">{{ __('Recompile Blade templates') }}</small>
                                </button>
                            </div>
                            <div class="col-sm-6">
                                <button class="btn btn-outline-primary w-100 p-2 text-start action-trigger" data-action="optimize-clear" style="border-radius: 10px;">
                                    <strong class="d-block text-main">{{ __('Flush All (Reset)') }}</strong>
                                    <small class="text-muted">{{ __('Wipe config, routes & views') }}</small>
                                </button>
                            </div>
                            <div class="col-sm-6">
                                <button class="btn btn-outline-primary w-100 p-2 text-start action-trigger" data-action="storage-link" style="border-radius: 10px;">
                                    <strong class="d-block text-main">{{ __('Fix Storage Link') }}</strong>
                                    <small class="text-muted">{{ __('Re-link public/storage') }}</small>
                                </button>
                            </div>
                        </div>

                        <!-- Terminal Box -->
                        <div class="mt-3">
                            <label class="form-label font-bold text-sm text-muted">{{ __('Command Execution Console') }}</label>
                            <div class="terminal-window-v2" id="terminal-output">
                                <span class="text-success">$ ready</span><br>
                                <span class="text-muted"># Select any action above to run artisan command...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: Live Logs -->
        <div class="tab-pane fade" id="tab-logs" role="tabpanel">
            <div class="admin-card p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 pb-2 border-bottom" style="border-color: var(--border-light) !important;">
                    <div>
                        <h6 style="font-weight: 800; color: var(--text-main); margin: 0;">
                            <i class="fa-solid fa-file-lines text-danger me-2"></i> {{ __('Application Logs Explorer') }} (laravel.log)
                        </h6>
                        <small class="text-muted">{{ __('File Size:') }} <span id="logs-file-size">{{ $health['logs_summary']['size'] ?? '0 KB' }}</span></small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <select class="form-select form-select-sm" id="log-level-filter" style="width: 140px;">
                            <option value="">{{ __('All Levels') }}</option>
                            <option value="ERROR">ERROR</option>
                            <option value="WARNING">WARNING</option>
                            <option value="INFO">INFO</option>
                            <option value="CRITICAL">CRITICAL</option>
                        </select>
                        <button type="button" class="btn btn-outline-danger btn-sm px-3 font-bold" id="btn-clear-logs">
                            <i class="fa-solid fa-trash me-1"></i> {{ __('Wipe Log File') }}
                        </button>
                    </div>
                </div>

                <div id="logs-container">
                    @forelse($logs as $log)
                        <div class="log-item-v2 level-{{ $log['level'] }}">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge {{ $log['badge'] ?? 'bg-danger' }} px-2 py-1">{{ $log['level'] }}</span>
                                    <small class="text-muted"><i class="fa-regular fa-clock me-1"></i>{{ $log['timestamp'] }}</small>
                                </div>
                            </div>
                            <div class="font-bold text-main mt-1 small text-break">
                                {{ $log['message'] }}
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="fa-regular fa-file-code fs-1 mb-2 d-block text-success"></i>
                            <strong class="d-block">{{ __('Log file is clean and empty.') }}</strong>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- TAB 4: Backups Hub -->
        <div class="tab-pane fade" id="tab-backups" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="admin-card p-4 h-100">
                        <h6 style="font-weight: 800; color: var(--text-main); margin-bottom: 1.25rem;">
                            <i class="fa-solid fa-shield-halved text-success me-2"></i> {{ __('Instant Data Protection & Snapshots') }}
                        </h6>

                        <div class="p-3 border rounded-3 mb-3" style="background: var(--bg-body); border-color: var(--border-light) !important;">
                            <strong class="d-block text-main mb-1">{{ __('Database Snapshot (SQL)') }}</strong>
                            <small class="text-muted d-block mb-3">{{ __('Complete dump of all tables, trips, bookings & users') }}</small>
                            <button type="button" class="btn btn-success w-100 font-bold" id="btn-create-db-backup">
                                <i class="fa-solid fa-download me-1" id="icon-db-backup"></i> {{ __('Create Database Backup Now') }}
                            </button>
                        </div>

                        <div class="p-3 border rounded-3 mb-3" style="background: var(--bg-body); border-color: var(--border-light) !important;">
                            <strong class="d-block text-main mb-1">{{ __('Storage Media (ZIP)') }}</strong>
                            <small class="text-muted d-block mb-3">{{ __('Archive public storage files, banners, and vouchers') }}</small>
                            <button type="button" class="btn btn-primary w-100 font-bold" id="btn-create-storage-backup">
                                <i class="fa-solid fa-file-zipper me-1" id="icon-storage-backup"></i> {{ __('Create Storage ZIP Backup') }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="admin-card p-4 h-100">
                        <h6 style="font-weight: 800; color: var(--text-main); margin-bottom: 1.25rem;">
                            <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> {{ __('Backups Archive & Download') }}
                        </h6>

                        <div class="table-responsive">
                            <table class="table align-middle mb-0" style="width: 100%; font-size: 0.85rem;">
                                <thead>
                                    <tr>
                                        <th>{{ __('Backup File') }}</th>
                                        <th>{{ __('Type') }}</th>
                                        <th>{{ __('Size') }}</th>
                                        <th class="text-end">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($backups as $b)
                                        <tr id="backup-row-{{ md5($b['filename']) }}">
                                            <td>
                                                <strong class="d-block text-main small font-monospace">{{ $b['filename'] }}</strong>
                                                <small class="text-muted">{{ $b['created_human'] ?? '' }}</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary-subtle text-secondary rounded-pill font-bold">
                                                    {{ $b['type'] === 'database' ? 'SQL' : 'ZIP' }}
                                                </span>
                                            </td>
                                            <td><strong class="text-main small">{{ $b['size_formatted'] }}</strong></td>
                                            <td class="text-end">
                                                <a href="{{ route('admin.system.backups.download', $b['filename']) }}" class="btn btn-sm btn-icon" title="{{ __('Download') }}" style="background: rgba(34,197,94,0.1); color: #16a34a; width: 32px; height: 32px; border-radius: 8px;">
                                                    <i class="fa-solid fa-download"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-icon btn-delete-backup" data-filename="{{ $b['filename'] }}" data-row="backup-row-{{ md5($b['filename']) }}" title="{{ __('Delete') }}" style="background: rgba(239,68,68,0.1); color: #ef4444; width: 32px; height: 32px; border-radius: 8px;">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">
                                                {{ __('No backup files found.') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Failed Queue Jobs Card -->
                    <div class="admin-card p-4" id="failed-jobs-card">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <h6 style="font-weight: 800; color: var(--text-main); margin: 0;">
                                <i class="fa-solid fa-layer-group text-danger me-2"></i> {{ __('Failed Queue Jobs') }}
                                <span class="badge {{ count($failedJobs) > 0 ? 'bg-danger' : 'bg-success' }} rounded-pill ms-1" id="failed-jobs-count-badge">{{ count($failedJobs) }}</span>
                            </h6>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm font-bold" id="btn-retry-failed-jobs" {{ count($failedJobs) === 0 ? 'disabled' : '' }}>
                                    <i class="fa-solid fa-arrows-rotate me-1"></i> {{ __('Retry All') }}
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm font-bold" id="btn-flush-failed-jobs" {{ count($failedJobs) === 0 ? 'disabled' : '' }}>
                                    <i class="fa-solid fa-trash me-1"></i> {{ __('Flush All') }}
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive" id="failed-jobs-table-wrap">
                            @if(count($failedJobs) > 0)
                                <table class="table align-middle mb-0" style="width: 100%; font-size: 0.82rem;">
                                    <thead>
                                        <tr>
                                            <th>{{ __('UUID / Queue') }}</th>
                                            <th>{{ __('Exception') }}</th>
                                            <th>{{ __('Failed At') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($failedJobs as $job)
                                            <tr>
                                                <td>
                                                    <span class="font-monospace d-block text-main">{{ \Illuminate\Support\Str::limit($job->uuid ?? ('#' . $job->id), 18) }}</span>
                                                    <small class="text-muted">{{ $job->connection ?? '' }} / {{ $job->queue ?? 'default' }}</small>
                                                </td>
                                                <td class="text-danger text-break" style="max-width: 340px;">
                                                    {{ \Illuminate\Support\Str::limit($job->exception ?? '', 120) }}
                                                </td>
                                                <td class="text-muted text-nowrap">{{ $job->failed_at ?? '' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="text-center py-3 text-muted small">
                                    <i class="fa-solid fa-circle-check text-success me-1"></i> {{ __('No failed background jobs recorded.') }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 5: Benchmark -->
        <div class="tab-pane fade" id="tab-benchmark" role="tabpanel">
            <div class="admin-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h6 style="font-weight: 800; color: var(--text-main); margin: 0;">
                            <i class="fa-solid fa-network-wired text-primary me-2"></i> {{ __('Suppliers & Third-Party APIs Benchmark') }}
                        </h6>
                        <small class="text-muted">
                            {{ __('Live latency probes and status across flight/hotel suppliers and gateways.') }}
                            <span class="ms-2">
                                <i class="fa-regular fa-clock me-1"></i>{{ __('Last Probed:') }} <strong id="benchmark-last-probed">{{ $benchmarks['summary']['last_probed_at'] ?? __('Not probed yet') }}</strong>
                            </span>
                        </small>
                    </div>

                    <button type="button" class="btn btn-primary px-4 font-bold" id="btn-run-benchmark" style="background: var(--primary); border: none;">
                        <i class="fa-solid fa-rocket me-2" id="icon-run-benchmark"></i> {{ __('Ping & Benchmark All Suppliers') }}
                    </button>
                </div>
            </div>

            <div class="row g-4">
                @php
                    $primaryBenchCards = [
                        'flights'   => ['icon' => 'fa-solid fa-plane', 'fallbackName' => 'Flight API'],
                        'hotels'    => ['icon' => 'fa-solid fa-hotel', 'fallbackName' => 'Hotel API'],
                        'insurance' => ['icon' => 'fa-solid fa-shield-halved', 'fallbackName' => 'Insurance API'],
                        'messaging' => ['icon' => 'fa-brands fa-whatsapp', 'fallbackName' => 'Messaging API'],
                    ];
                @endphp
                @foreach($primaryBenchCards as $bKey => $bMeta)
                    @php $bItem = $benchmarks[$bKey] ?? []; @endphp
                    <div class="col-lg-6">
                        <div class="admin-card p-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                                <strong class="text-main"><i class="{{ $bMeta['icon'] }} text-primary me-2"></i> {{ $bItem['name'] ?? $bMeta['fallbackName'] }}</strong>
                                <span class="badge {{ $bItem['badge']['class'] ?? 'bg-secondary-subtle text-secondary' }} rounded-pill px-3 py-1 font-bold" id="badge-{{ $bKey }}">
                                    {{ $bItem['badge']['label'] ?? __('Ready to Probe') }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h3 class="fw-bold mb-0 text-main" id="latency-{{ $bKey }}">{{ $bItem['latency_ms'] ?? 0 }} <span class="fs-6 text-muted">ms</span></h3>
                                <span class="badge bg-dark" id="http-{{ $bKey }}">{{ !empty($bItem['http_code']) ? $bItem['http_code'] : 'N/A' }}</span>
                            </div>
                            <small class="text-muted d-block font-monospace text-truncate mb-1" dir="ltr">{{ $bItem['endpoint'] ?? '' }}</small>
                            <small class="text-muted d-block text-break" id="msg-{{ $bKey }}">{{ $bItem['message'] ?? '' }}</small>
                        </div>
                    </div>
                @endforeach

                <div class="col-12">
                    <div class="admin-card p-4">
                        <h6 style="font-weight: 800; color: var(--text-main); margin-bottom: 1rem;">
                            <i class="fa-solid fa-credit-card text-success me-2"></i> {{ __('Payment Gateway Endpoints & Connectivity') }}
                        </h6>
                        <div class="row g-3">
                            @foreach(($benchmarks['payments'] ?? []) as $pKey => $pItem)
                                <div class="col-lg-4 col-md-6">
                                    <div class="p-3 border rounded-3 h-100" style="background: var(--bg-body); border-color: var(--border-light) !important;">
                                        <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                                            <strong class="text-main small"><i class="{{ $pItem['icon'] ?? 'fas fa-credit-card' }} text-primary me-1"></i> {{ $pItem['name'] ?? ucfirst($pKey) }}</strong>
                                            <span class="badge {{ $pItem['badge']['class'] ?? 'bg-secondary-subtle text-secondary' }} rounded-pill px-2 py-1" id="badge-payment-{{ $pKey }}">
                                                {{ $pItem['badge']['label'] ?? __('Ready to Probe') }}
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <h5 class="fw-bold mb-0 text-main" id="latency-payment-{{ $pKey }}">{{ $pItem['latency_ms'] ?? 0 }} <span class="fs-6 text-muted">ms</span></h5>
                                            <span class="badge bg-dark" id="http-payment-{{ $pKey }}">{{ !empty($pItem['http_code']) ? $pItem['http_code'] : 'N/A' }}</span>
                                        </div>
                                        <small class="text-muted d-block font-monospace text-truncate mb-1" dir="ltr">{{ $pItem['endpoint'] ?? '' }}</small>
                                        <small class="text-muted d-block text-break" id="msg-payment-{{ $pKey }}">{{ $pItem['message'] ?? '' }}</small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    $('#healthTabs button').on('click', function () {
        $('#healthTabs button').css({ 'border-bottom': 'none', 'color': 'var(--text-muted)' });
        $(this).css({ 'border-bottom': '2px solid var(--primary)', 'color': 'var(--text-main)' });
    });

    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function notifySuccess(msg) {
        if (window.Notify) Notify.success(msg);
        else if (window.Swal) Swal.fire('{{ __("Success") }}', msg, 'success');
    }

    function notifyError(msg) {
        if (window.Notify) Notify.error(msg);
        else if (window.Swal) Swal.fire('{{ __("Error") }}', msg, 'error');
    }

    async function confirmAction(title, text, confirmText) {
        if (!window.Swal) return window.confirm(text);
        const res = await Swal.fire({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: confirmText || '{{ __("Confirm") }}',
            cancelButtonText: '{{ __("Cancel") }}'
        });
        return Boolean(res && (res.isConfirmed || res.value));
    }

    async function safeFetchJson(url, options = {}) {
        const headers = Object.assign({
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
        }, options.headers || {});

        const response = await fetch(url, Object.assign({}, options, { headers }));
        const rawText = await response.text();
        let data = null;
        try {
            data = rawText ? JSON.parse(rawText) : {};
        } catch (e) {
            throw new Error('HTTP ' + response.status + ': {{ __("Unexpected server response.") }}');
        }

        if (!response.ok || (data && data.success === false)) {
            const validationErrors = data && data.errors ? Object.values(data.errors).flat().join(' ') : '';
            throw new Error((data && data.message) || validationErrors || ('HTTP ' + response.status));
        }

        return data;
    }

    function logToTerminal(command, output, isError = false) {
        const term = document.getElementById('terminal-output');
        if (!term) return;
        const color = isError ? 'text-danger' : 'text-success';
        const timestamp = escapeHtml(new Date().toLocaleTimeString());
        const safeCmd = escapeHtml(command);
        const safeOut = escapeHtml(output).replace(/\n/g, '<br>');
        const html = `
            <div class="mt-2 border-top border-secondary pt-1">
                <span class="text-info">[${timestamp}]</span> <span class="${color}">$ php artisan ${safeCmd}</span><br>
                <span class="text-light">${safeOut}</span>
            </div>
        `;
        term.innerHTML = html + term.innerHTML;
    }

    // 1. Execute Maintenance / Cache Action
    document.querySelectorAll('.action-trigger').forEach(el => {
        el.addEventListener('click', async function (e) {
            e.preventDefault();
            const action = this.getAttribute('data-action');
            if (!action) return;

            this.disabled = true;
            try {
                const data = await safeFetchJson("{{ route('admin.system.actions.cache') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: action })
                });
                notifySuccess(data.message);
                logToTerminal(action, data.message, false);
                if (action === 'queue-retry' || action === 'storage-link') {
                    setTimeout(() => location.reload(), 900);
                }
            } catch (err) {
                notifyError(err.message);
                logToTerminal(action, err.message, true);
            } finally {
                this.disabled = false;
            }
        });
    });

    // 2. Refresh live metrics
    const btnRefresh = document.getElementById('btn-refresh-health');
    if (btnRefresh) {
        btnRefresh.addEventListener('click', async function () {
            const spinner = document.getElementById('refresh-spinner');
            if (spinner) spinner.classList.add('fa-spin');
            btnRefresh.disabled = true;

            try {
                const res = await safeFetchJson("{{ route('admin.system.data') }}");
                const d = res.data || {};

                if (d.server) {
                    const liveTime = document.getElementById('live-server-time');
                    if (liveTime) liveTime.textContent = d.server.server_time || '';

                    const diskUsage = document.getElementById('metric-disk-usage');
                    if (diskUsage) diskUsage.textContent = (d.server.disk_used || '0') + ' / ' + (d.server.disk_total || '0');

                    const diskPct = document.getElementById('metric-disk-pct');
                    if (diskPct) {
                        const pct = Number(d.server.disk_used_pct || 0);
                        diskPct.textContent = pct + '% {{ __("Used") }}';
                        diskPct.className = 'badge rounded-pill ' + (pct > 85 ? 'bg-danger' : 'bg-primary');
                    }

                    const diskBar = document.getElementById('metric-disk-bar');
                    if (diskBar) {
                        const pct = Number(d.server.disk_used_pct || 0);
                        diskBar.style.width = pct + '%';
                        diskBar.className = 'progress-bar ' + (pct > 85 ? 'bg-danger' : 'bg-primary');
                    }

                    const diskFree = document.getElementById('metric-disk-free');
                    if (diskFree) diskFree.textContent = d.server.disk_free || '0';

                    const memUsed = document.getElementById('metric-memory-used');
                    if (memUsed) memUsed.textContent = d.server.memory_used || '0 MB';

                    const memPeak = document.getElementById('metric-memory-peak');
                    if (memPeak) memPeak.textContent = d.server.memory_peak || '0 MB';
                }

                if (d.database) {
                    const dbLat = document.getElementById('metric-db-latency');
                    if (dbLat) dbLat.innerHTML = escapeHtml(d.database.latency_ms ?? 0) + ' <span class="fs-6 text-muted">ms</span>';

                    const dbStat = document.getElementById('metric-db-status');
                    if (dbStat) {
                        dbStat.className = 'badge rounded-pill ' + (d.database.connected ? 'bg-success' : 'bg-danger');
                        dbStat.textContent = d.database.connected ? '{{ __("Connected") }}' : '{{ __("Disconnected") }}';
                    }

                    const dbTables = document.getElementById('metric-db-tables');
                    if (dbTables) dbTables.textContent = d.database.tables_count ?? 0;

                    const dbSize = document.getElementById('metric-db-size');
                    if (dbSize) dbSize.textContent = d.database.size || '0 MB';
                }

                if (d.queue) {
                    const failedEl = document.getElementById('metric-failed-jobs');
                    if (failedEl) {
                        const fc = Number(d.queue.failed_count || 0);
                        failedEl.className = 'fw-bold mb-1 text-main ' + (fc > 0 ? 'text-danger' : '');
                        failedEl.innerHTML = escapeHtml(fc) + ' <span class="fs-6 text-muted">{{ __("Failed") }}</span>';
                    }
                }

                if (d.logs_summary) {
                    const ec = Number(d.logs_summary.error_count || 0);
                    const logErrEl = document.getElementById('metric-log-errors');
                    if (logErrEl) {
                        logErrEl.className = 'badge rounded-pill ' + (ec > 0 ? 'bg-danger' : 'bg-success');
                        logErrEl.textContent = ec + ' {{ __("Log Errors") }}';
                    }
                    const logSizeEl = document.getElementById('metric-log-size');
                    if (logSizeEl) logSizeEl.textContent = d.logs_summary.size || '0 KB';

                    const logsFileSize = document.getElementById('logs-file-size');
                    if (logsFileSize) logsFileSize.textContent = d.logs_summary.size || '0 KB';

                    const tabBadge = document.getElementById('tab-logs-error-badge');
                    if (tabBadge) {
                        tabBadge.textContent = ec;
                        tabBadge.classList.toggle('d-none', ec <= 0);
                    }
                }

                if (d.overview) {
                    const heroLabel = document.getElementById('hero-status-label');
                    if (heroLabel && d.overview.label) heroLabel.textContent = d.overview.label;
                    const heroMsg = document.getElementById('hero-status-message');
                    if (heroMsg && d.overview.message) heroMsg.textContent = d.overview.message;
                }

                notifySuccess("{{ __('System metrics updated!') }}");
            } catch (err) {
                notifyError(err.message);
            } finally {
                if (spinner) spinner.classList.remove('fa-spin');
                btnRefresh.disabled = false;
            }
        });
    }

    // 3. Maintenance Mode Controls
    const btnGenSecret = document.getElementById('btn-gen-secret');
    if (btnGenSecret) {
        btnGenSecret.addEventListener('click', function () {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            let token = '';
            for (let i = 0; i < 16; i++) {
                token += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            const input = document.getElementById('maintenance-secret-input');
            if (input) input.value = token;
        });
    }

    const btnCopyBypass = document.getElementById('btn-copy-bypass');
    if (btnCopyBypass) {
        btnCopyBypass.addEventListener('click', async function () {
            const input = document.getElementById('bypass-url-input');
            if (!input) return;
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(input.value);
                } else {
                    input.select();
                    document.execCommand('copy');
                }
                notifySuccess('{{ __("Bypass URL copied to clipboard!") }}');
            } catch (err) {
                input.select();
                document.execCommand('copy');
                notifySuccess('{{ __("Bypass URL copied to clipboard!") }}');
            }
        });
    }

    const formEnableMaint = document.getElementById('form-enable-maintenance');
    if (formEnableMaint) {
        formEnableMaint.addEventListener('submit', async function (e) {
            e.preventDefault();
            const ok = await confirmAction(
                '{{ __("Enable Maintenance Mode?") }}',
                '{{ __("Public visitors will see a 503 maintenance screen until disabled.") }}',
                '{{ __("Enable") }}'
            );
            if (!ok) return;

            const submitBtn = formEnableMaint.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const fd = new FormData(formEnableMaint);
                const payload = {
                    status: 'down',
                    message: fd.get('message') || '',
                    secret: fd.get('secret') || '',
                    retry: fd.get('retry') || 60
                };
                const data = await safeFetchJson("{{ route('admin.system.actions.maintenance') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                notifySuccess(data.message + (data.bypass_url ? ' (' + data.bypass_url + ')' : ''));
                logToTerminal('down --secret=***', data.message, false);
                setTimeout(() => location.reload(), 1000);
            } catch (err) {
                notifyError(err.message);
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    const btnDisableMaint = document.getElementById('btn-disable-maintenance');
    if (btnDisableMaint) {
        btnDisableMaint.addEventListener('click', async function () {
            btnDisableMaint.disabled = true;
            try {
                const data = await safeFetchJson("{{ route('admin.system.actions.maintenance') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ status: 'up' })
                });
                notifySuccess(data.message);
                logToTerminal('up', data.message, false);
                setTimeout(() => location.reload(), 900);
            } catch (err) {
                notifyError(err.message);
                btnDisableMaint.disabled = false;
            }
        });
    }

    // 4. Live Error Logs Filter & Wipe
    function renderLogsList(logs) {
        const container = document.getElementById('logs-container');
        if (!container) return;

        if (!Array.isArray(logs) || logs.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="fa-regular fa-file-code fs-1 mb-2 d-block text-success"></i>
                    <strong class="d-block">{{ __('Log file is clean and empty.') }}</strong>
                </div>
            `;
            return;
        }

        container.innerHTML = logs.map(log => `
            <div class="log-item-v2 level-${escapeHtml(log.level || 'INFO')}">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge ${escapeHtml(log.badge || 'bg-danger')} px-2 py-1">${escapeHtml(log.level || 'ERROR')}</span>
                        <small class="text-muted"><i class="fa-regular fa-clock me-1"></i>${escapeHtml(log.timestamp || '')}</small>
                    </div>
                </div>
                <div class="font-bold text-main mt-1 small text-break">${escapeHtml(log.message || '')}</div>
            </div>
        `).join('');
    }

    const logLevelFilter = document.getElementById('log-level-filter');
    if (logLevelFilter) {
        logLevelFilter.addEventListener('change', async function () {
            const level = this.value || '';
            const url = "{{ route('admin.system.logs') }}" + (level ? ('?level=' + encodeURIComponent(level)) : '');
            try {
                const data = await safeFetchJson(url);
                renderLogsList(data.logs || []);
            } catch (err) {
                notifyError(err.message);
            }
        });
    }

    const btnClearLogs = document.getElementById('btn-clear-logs');
    if (btnClearLogs) {
        btnClearLogs.addEventListener('click', async function () {
            const ok = await confirmAction(
                '{{ __("Wipe Log File?") }}',
                '{{ __("This will permanently erase all entries in laravel.log.") }}',
                '{{ __("Wipe Logs") }}'
            );
            if (!ok) return;

            btnClearLogs.disabled = true;
            try {
                const data = await safeFetchJson("{{ route('admin.system.logs.clear') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({})
                });
                notifySuccess(data.message);
                renderLogsList([]);
                const logErrEl = document.getElementById('metric-log-errors');
                if (logErrEl) {
                    logErrEl.className = 'badge bg-success rounded-pill';
                    logErrEl.textContent = '0 {{ __("Log Errors") }}';
                }
                const logSizeEl = document.getElementById('metric-log-size');
                if (logSizeEl) logSizeEl.textContent = '0 KB';
                const logsFileSize = document.getElementById('logs-file-size');
                if (logsFileSize) logsFileSize.textContent = '0 KB';
                const tabBadge = document.getElementById('tab-logs-error-badge');
                if (tabBadge) {
                    tabBadge.textContent = '0';
                    tabBadge.classList.add('d-none');
                }
            } catch (err) {
                notifyError(err.message);
            } finally {
                btnClearLogs.disabled = false;
            }
        });
    }

    // 5. Failed Jobs Buttons (Overview Tab)
    const btnRetryJobs = document.getElementById('btn-retry-failed-jobs');
    if (btnRetryJobs) {
        btnRetryJobs.addEventListener('click', async function () {
            btnRetryJobs.disabled = true;
            try {
                const data = await safeFetchJson("{{ route('admin.system.jobs.retry') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({})
                });
                notifySuccess(data.message);
                setTimeout(() => location.reload(), 900);
            } catch (err) {
                notifyError(err.message);
                btnRetryJobs.disabled = false;
            }
        });
    }

    const btnFlushJobs = document.getElementById('btn-flush-failed-jobs');
    if (btnFlushJobs) {
        btnFlushJobs.addEventListener('click', async function () {
            const ok = await confirmAction(
                '{{ __("Flush All Failed Jobs?") }}',
                '{{ __("All failed job records will be permanently deleted.") }}',
                '{{ __("Flush") }}'
            );
            if (!ok) return;

            btnFlushJobs.disabled = true;
            try {
                const data = await safeFetchJson("{{ route('admin.system.jobs.flush') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({})
                });
                notifySuccess(data.message);
                setTimeout(() => location.reload(), 900);
            } catch (err) {
                notifyError(err.message);
                btnFlushJobs.disabled = false;
            }
        });
    }

    // 6. Backups Hub (DB + Storage ZIP + Delete)
    async function triggerBackupCreate(type, btn, iconId) {
        if (!btn) return;
        const icon = document.getElementById(iconId);
        btn.disabled = true;
        if (icon) icon.classList.add('fa-spin');

        try {
            const data = await safeFetchJson("{{ route('admin.system.backups.create') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ type: type })
            });
            notifySuccess(data.message);
            setTimeout(() => location.reload(), 900);
        } catch (err) {
            notifyError(err.message);
            btn.disabled = false;
            if (icon) icon.classList.remove('fa-spin');
        }
    }

    const btnCreateDb = document.getElementById('btn-create-db-backup');
    if (btnCreateDb) {
        btnCreateDb.addEventListener('click', () => triggerBackupCreate('database', btnCreateDb, 'icon-db-backup'));
    }

    const btnCreateStorage = document.getElementById('btn-create-storage-backup');
    if (btnCreateStorage) {
        btnCreateStorage.addEventListener('click', () => triggerBackupCreate('storage', btnCreateStorage, 'icon-storage-backup'));
    }

    const backupsTab = document.getElementById('tab-backups');
    if (backupsTab) {
        backupsTab.addEventListener('click', async function (e) {
            const delBtn = e.target.closest('.btn-delete-backup');
            if (!delBtn) return;

            const filename = delBtn.getAttribute('data-filename');
            const rowId = delBtn.getAttribute('data-row');
            if (!filename) return;

            const ok = await confirmAction(
                '{{ __("Delete Backup?") }}',
                '{{ __("This backup file will be permanently removed from disk.") }}',
                '{{ __("Delete") }}'
            );
            if (!ok) return;

            delBtn.disabled = true;
            const deleteUrl = "{{ route('admin.system.backups.delete', ':filename') }}".replace(':filename', encodeURIComponent(filename));
            try {
                const data = await safeFetchJson(deleteUrl, { method: 'DELETE' });
                notifySuccess(data.message);
                const row = rowId ? document.getElementById(rowId) : null;
                if (row) row.remove();
            } catch (err) {
                notifyError(err.message);
                delBtn.disabled = false;
            }
        });
    }

    // 7. Benchmark Run (All 7 Services)
    function updateBenchmarkCard(prefix, item) {
        if (!item) return;
        const badgeEl = document.getElementById('badge-' + prefix);
        if (badgeEl && item.badge) {
            badgeEl.className = 'badge rounded-pill px-3 py-1 font-bold ' + (item.badge.class || 'bg-secondary-subtle text-secondary');
            badgeEl.textContent = item.badge.label || '';
        }
        const latEl = document.getElementById('latency-' + prefix);
        if (latEl) {
            latEl.innerHTML = escapeHtml(item.latency_ms ?? 0) + ' <span class="fs-6 text-muted">ms</span>';
        }
        const httpEl = document.getElementById('http-' + prefix);
        if (httpEl) {
            httpEl.textContent = item.http_code ? String(item.http_code) : 'N/A';
        }
        const msgEl = document.getElementById('msg-' + prefix);
        if (msgEl) {
            msgEl.textContent = item.message || '';
        }
    }

    const btnBench = document.getElementById('btn-run-benchmark');
    if (btnBench) {
        btnBench.addEventListener('click', async function () {
            const icon = document.getElementById('icon-run-benchmark');
            btnBench.disabled = true;
            if (icon) icon.classList.add('fa-spin');

            try {
                const res = await safeFetchJson("{{ route('admin.system.benchmark.run') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({})
                });
                notifySuccess(res.message);
                const b = res.benchmarks || {};

                updateBenchmarkCard('flights', b.flights);
                updateBenchmarkCard('hotels', b.hotels);
                updateBenchmarkCard('insurance', b.insurance);
                updateBenchmarkCard('messaging', b.messaging);

                if (b.payments) {
                    Object.keys(b.payments).forEach(pKey => {
                        updateBenchmarkCard('payment-' + pKey, b.payments[pKey]);
                    });
                }

                const lastProbed = document.getElementById('benchmark-last-probed');
                if (lastProbed && b.summary && b.summary.last_probed_at) {
                    lastProbed.textContent = b.summary.last_probed_at;
                }
            } catch (err) {
                notifyError(err.message);
            } finally {
                btnBench.disabled = false;
                if (icon) icon.classList.remove('fa-spin');
            }
        });
    }
});
</script>
@endpush
