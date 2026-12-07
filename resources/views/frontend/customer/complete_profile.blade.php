@extends('frontend.layouts.app')

@section('title', __('Complete Profile'))

@push('styles')
<style>
    .cp-page {
        padding: 120px 16px 70px;
        min-height: calc(100vh - 160px);
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--fe-bg-page, #f4f7fa);
    }
    .cp-card {
        width: 100%;
        max-width: 600px;
        background: var(--fe-bg-card, #ffffff);
        border: 1px solid var(--fe-border, #e2e8f0);
        border-radius: 20px;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.08);
        overflow: hidden;
    }
    .cp-header {
        text-align: center;
        padding: 32px 28px 16px;
        border-bottom: 1px solid var(--fe-border-light, #f1f5f9);
    }
    .cp-header h3 {
        margin: 0 0 8px;
        color: #0f4c81;
        font-weight: 800;
        font-size: 1.45rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    .cp-header p {
        margin: 0;
        color: var(--fe-text-muted, #64748b);
        font-size: 0.92rem;
    }
    .cp-body {
        padding: 28px;
    }
    .cp-alert-danger {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
        border-radius: 12px;
        padding: 14px 18px;
        margin-bottom: 20px;
        font-size: 0.9rem;
    }
    .cp-alert-danger ul {
        margin: 0;
        padding-inline-start: 18px;
    }
    .cp-grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }
    .cp-field {
        margin-bottom: 18px;
    }
    .cp-label {
        display: block;
        margin-bottom: 8px;
        font-size: 0.88rem;
        font-weight: 700;
        color: var(--fe-text-secondary, #475569);
    }
    .cp-required {
        color: #ef4444;
    }
    .cp-input,
    .cp-select {
        width: 100%;
        padding: 12px 14px;
        border-radius: 12px;
        border: 1.5px solid var(--fe-border, #e2e8f0);
        background: var(--fe-bg-input, #f8fafc);
        color: var(--fe-text-main, #0f172a);
        font-size: 0.95rem;
        font-family: inherit;
        box-sizing: border-box;
        transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    }
    .cp-input:focus,
    .cp-select:focus {
        outline: none;
        border-color: #0f4c81;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(15, 76, 129, 0.12);
    }
    .cp-submit {
        width: 100%;
        height: 50px;
        border: none;
        border-radius: 12px;
        background: linear-gradient(135deg, #0f4c81 0%, #1d4ed8 100%);
        color: #ffffff;
        font-size: 1rem;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin-top: 6px;
        transition: transform 0.2s, box-shadow 0.2s;
        box-shadow: 0 8px 20px rgba(15, 76, 129, 0.22);
    }
    .cp-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px rgba(15, 76, 129, 0.3);
    }
    [data-theme="dark"] .cp-page {
        background: #0f172a;
    }
    [data-theme="dark"] .cp-card {
        background: #1e293b;
        border-color: #334155;
    }
    [data-theme="dark"] .cp-header {
        border-bottom-color: #334155;
    }
    [data-theme="dark"] .cp-header h3 {
        color: #93c5fd;
    }
    [data-theme="dark"] .cp-label {
        color: #cbd5e1;
    }
    [data-theme="dark"] .cp-input,
    [data-theme="dark"] .cp-select {
        background: #0f172a;
        border-color: #334155;
        color: #f8fafc;
    }
    [data-theme="dark"] .cp-input:focus,
    [data-theme="dark"] .cp-select:focus {
        background: #0f172a;
        border-color: #3b82f6;
    }

    @media (max-width: 640px) {
        .cp-page {
            padding: 96px 12px 48px;
        }
        .cp-header {
            padding: 24px 18px 14px;
        }
        .cp-header h3 {
            font-size: 1.25rem;
        }
        .cp-body {
            padding: 20px 18px;
        }
        .cp-grid-2 {
            grid-template-columns: 1fr;
            gap: 0;
        }
    }
</style>
@endpush

@section('content')
<div class="cp-page">
    <div class="cp-card">
        <div class="cp-header">
            <h3><i class="fa fa-user-check"></i> {{ __('Complete Your Profile') }}</h3>
            <p>{{ __('Please provide the missing details to proceed.') }}</p>
        </div>

        <div class="cp-body">
            @if ($errors->any())
                <div class="cp-alert-danger">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('profile.complete.submit') }}" method="POST">
                @csrf

                <div class="cp-grid-2">
                    <div class="cp-field">
                        <label class="cp-label">{{ __('First Name') }} <span class="cp-required">*</span></label>
                        <input type="text" name="first_name" class="cp-input" value="{{ old('first_name', $user->first_name) }}" required>
                    </div>
                    <div class="cp-field">
                        <label class="cp-label">{{ __('Last Name') }} <span class="cp-required">*</span></label>
                        <input type="text" name="last_name" class="cp-input" value="{{ old('last_name', $user->last_name) }}" required>
                    </div>
                </div>

                <div class="cp-field">
                    <label class="cp-label">{{ __('Email Address') }} <span class="cp-required">*</span></label>
                    <input type="email" name="email" class="cp-input" value="{{ old('email', $user->email) }}" required>
                </div>

                <div class="cp-grid-2">
                    <div class="cp-field">
                        <label class="cp-label">{{ __('Gender') }}</label>
                        <select name="gender" class="cp-select">
                            <option value="">{{ __('Select Gender') }}</option>
                            <option value="male" {{ old('gender', $user->gender) == 'male' ? 'selected' : '' }}>{{ __('Male') }}</option>
                            <option value="female" {{ old('gender', $user->gender) == 'female' ? 'selected' : '' }}>{{ __('Female') }}</option>
                        </select>
                    </div>
                    <div class="cp-field">
                        <label class="cp-label">{{ __('Date of Birth') }}</label>
                        <input type="date" name="date_of_birth" class="cp-input" value="{{ old('date_of_birth', $user->date_of_birth) }}">
                    </div>
                </div>

                <button type="submit" class="cp-submit">
                    <span>{{ __('Save & Continue') }}</span>
                    <i class="fa fa-arrow-right"></i>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
