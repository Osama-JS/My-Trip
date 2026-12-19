<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ app()->getLocale() === 'ar' ? 'النظام في وضع الصيانة' : 'System Under Maintenance' }} - {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">
    <link href="{{ asset('icons/font-awesome/css/all.min.css') }}" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Tajawal', system-ui, -apple-system, sans-serif;
            background: radial-gradient(circle at top right, #1e3a8a 0%, #0f172a 55%, #020617 100%);
            color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .lock-card {
            width: 100%;
            max-width: 540px;
            background: rgba(30, 41, 59, 0.82);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 24px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.45);
        }
        .lock-icon {
            width: 82px;
            height: 82px;
            margin: 0 auto 22px;
            border-radius: 22px;
            background: rgba(245, 158, 11, 0.14);
            border: 1px solid rgba(245, 158, 11, 0.35);
            color: #fbbf24;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }
        .lock-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(245, 158, 11, 0.14);
            color: #fcd34d;
            font-size: 0.82rem;
            font-weight: 700;
            margin-bottom: 14px;
        }
        h1 {
            margin: 0 0 12px;
            font-size: 1.65rem;
            font-weight: 900;
            color: #ffffff;
            line-height: 1.35;
        }
        p.lock-message {
            margin: 0 0 26px;
            font-size: 1rem;
            line-height: 1.75;
            color: #cbd5e1;
        }
        .lock-note {
            background: rgba(15, 23, 42, 0.55);
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 14px;
            padding: 12px 16px;
            font-size: 0.86rem;
            color: #94a3b8;
            margin-bottom: 26px;
            line-height: 1.6;
        }
        .lock-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-lock {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 22px;
            border-radius: 12px;
            font-size: 0.92rem;
            font-weight: 700;
            text-decoration: none;
            transition: transform 0.2s ease, opacity 0.2s ease;
        }
        .btn-lock:hover { transform: translateY(-2px); opacity: 0.95; }
        .btn-primary-lock {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff;
        }
        .btn-secondary-lock {
            background: rgba(148, 163, 184, 0.14);
            border: 1px solid rgba(148, 163, 184, 0.25);
            color: #e2e8f0;
        }
    </style>
</head>
<body>
    <main class="lock-card">
        <div class="lock-icon">
            <i class="fas fa-shield-alt"></i>
        </div>
        <div class="lock-badge">
            <i class="fas fa-tools"></i>
            <span>{{ app()->getLocale() === 'ar' ? 'وضع الصيانة المؤقتة' : 'Temporary Maintenance' }}</span>
        </div>
        <h1>{{ app()->getLocale() === 'ar' ? 'النظام في وضع الصيانة حالياً' : 'System Is Currently Under Maintenance' }}</h1>
        <p class="lock-message">{{ $message ?? \App\Http\Middleware\CheckBookingOperationsLock::getMessage() }}</p>
        <div class="lock-note">
            <i class="fas fa-info-circle" style="margin-inline-end: 6px; color: #60a5fa;"></i>
            {{ app()->getLocale() === 'ar'
                ? 'يمكنك متابعة تصفح الموقع والدخول إلى لوحة حسابك للاطلاع على حجوزاتك السابقة أو إدارتها بشكل طبيعي.'
                : 'You can continue browsing the site and accessing your dashboard to view or manage existing bookings as usual.' }}
        </div>
        <div class="lock-actions">
            <a href="{{ route('home') }}" class="btn-lock btn-primary-lock">
                <i class="fas fa-home"></i>
                <span>{{ app()->getLocale() === 'ar' ? 'العودة للرئيسية' : 'Back to Home' }}</span>
            </a>
            @auth
                <a href="{{ auth()->user()->dashboard_url }}" class="btn-lock btn-secondary-lock">
                    <i class="fas fa-th-large"></i>
                    <span>{{ app()->getLocale() === 'ar' ? 'لوحة التحكم' : 'Dashboard' }}</span>
                </a>
            @endauth
        </div>
    </main>
</body>
</html>
