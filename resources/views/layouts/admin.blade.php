<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Perfection Maps | Admin' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
    <div class="bg-orb orb-1" aria-hidden="true"></div>
    <div class="bg-orb orb-2" aria-hidden="true"></div>
    <div class="bg-grid" aria-hidden="true"></div>

    <div class="admin-shell">

        {{-- ===== SIDEBAR ===== --}}
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <a class="sidebar-brand" href="{{ route('admin.maps.index') }}">
                    <span class="brand-mark brand-mark-sm"></span>
                    <div>
                        <strong>Perfection</strong>
                        <small>Maps Admin</small>
                    </div>
                </a>
            </div>

            <nav class="sidebar-nav">
                <span class="sidebar-section-label">القائمة الرئيسية</span>

                <a href="{{ route('admin.maps.index') }}"
                   class="sidebar-link {{ request()->routeIs('admin.maps.index') && !request()->is('*/edit') ? 'is-active' : '' }}">
                    <i class="fa-solid fa-gauge-high sidebar-icon"></i>
                    <span>لوحة التحكم</span>
                </a>

                <a href="{{ route('admin.maps.index') }}#maps-list" class="sidebar-link">
                    <i class="fa-solid fa-map sidebar-icon"></i>
                    <span>عرض الخرائط</span>
                </a>

                <a href="{{ route('admin.maps.index') }}#create-map" class="sidebar-link">
                    <i class="fa-solid fa-cloud-arrow-up sidebar-icon"></i>
                    <span>رفع خريطة جديدة</span>
                </a>


            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <div class="sidebar-user-avatar">
                        {{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}
                    </div>
                    <div class="sidebar-user-info">
                        <strong>{{ auth()->user()->name ?? 'Admin' }}</strong>
                        <small>{{ auth()->user()->email ?? '' }}</small>
                    </div>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-block">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        تسجيل خروج
                    </button>
                </form>
            </div>
        </aside>

        {{-- ===== MAIN CONTENT ===== --}}
        <div class="admin-content">
            <header class="admin-topbar">
                <div class="admin-topbar-inner">
                    <div class="topbar-page-title">
                        <h2>@yield('page-title', 'لوحة التحكم')</h2>
                    </div>
                    <span class="topbar-greeting">
                        <i class="fa-solid fa-circle-user" style="color: var(--brand-2)"></i>
                        مرحباً، {{ auth()->user()->name ?? 'بك' }}
                    </span>
                </div>
            </header>

            <main class="container admin-page">
                <section class="flash-stack">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('status'))
                        <div class="alert alert-info">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-error">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
