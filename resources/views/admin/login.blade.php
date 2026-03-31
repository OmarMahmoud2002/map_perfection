<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول | Perfection Maps</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-body">
    <div class="bg-orb orb-1" aria-hidden="true"></div>
    <div class="bg-orb orb-2" aria-hidden="true"></div>
    <div class="bg-grid" aria-hidden="true"></div>

    <div class="login-wrap">

        <a class="login-brand-area" href="{{ route('home') }}">
            <span class="brand-mark brand-mark-lg"></span>
            <div>
                <strong>Perfection Maps</strong>
                <small>نظام إدارة خرائط الفعاليات</small>
            </div>
        </a>

        <div class="login-card">
            <div class="login-card-header">
                <h1>مرحباً بك 👋</h1>
                <p class="muted">أدخل بياناتك للوصول إلى لوحة الإدارة</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-error">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.login.store') }}" method="POST" class="login-form">
                @csrf

                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}"
                           required autocomplete="email" placeholder="admin@example.com">
                </div>

                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <input id="password" name="password" type="password" required
                           autocomplete="current-password" placeholder="••••••••">
                </div>

                <label class="inline-check">
                    <input type="checkbox" name="remember" value="1">
                    <span>تذكرني على هذا الجهاز</span>
                </label>

                <button type="submit" class="btn btn-primary btn-block btn-login">
                    تسجيل الدخول
                </button>
            </form>
        </div>

        <p class="login-footer">
            Perfection Maps &copy; {{ date('Y') }} &mdash; جميع الحقوق محفوظة
        </p>
    </div>
</body>
</html>
