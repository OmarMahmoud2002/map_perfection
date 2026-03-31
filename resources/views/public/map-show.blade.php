<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $map->title }} | Perfection Maps</title>
    <meta name="description" content="خريطة {{ $map->title }} التفاعلية — {{ $zones->count() }} منطقة">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="pv-body">

    {{-- Preview-mode floating badge (admins only) --}}
    @if (!empty($isPreview))
        <div class="pv-preview-badge">
            <i class="fa-solid fa-eye"></i>
            وضع المعاينة
            <a href="{{ route('admin.maps.edit', $map) }}" class="pv-preview-back">
                <i class="fa-solid fa-arrow-right-to-bracket"></i>
                العودة للمحرر
            </a>
        </div>
    @endif

    {{-- ===== FULL-SCREEN LAYOUT ===== --}}
    <div class="pv-layout" data-public-map>

        {{-- ── SIDE PANEL ── --}}
        <aside class="pv-panel">
            {{-- Panel Header --}}
            <div class="pv-panel-header">
                <div class="pv-brand-dot"></div>
                <div>
                    <p class="pv-map-label">خريطة تفاعلية</p>
                    <h1 class="pv-map-title">{{ $map->title }}</h1>
                </div>
                <span class="pv-zone-count">
                    <i class="fa-solid fa-layer-group"></i>
                    {{ $zones->count() }}
                </span>
            </div>

            {{-- Search --}}
            <div class="pv-search-wrap">
                <i class="fa-solid fa-magnifying-glass pv-search-icon"></i>
                <input id="public-zone-search" class="pv-search-input" placeholder="ابحث عن منطقة...">
            </div>

            {{-- Zone List --}}
            <div class="pv-list-section">
                <p class="pv-section-label">المناطق</p>
                <ul id="public-zone-list" class="pv-zone-list"></ul>
            </div>

            {{-- Detail Card --}}
            <div class="pv-detail-card" id="public-zone-detail">
                <div class="pv-detail-empty">
                    <div class="pv-detail-empty-icon">
                        <i class="fa-solid fa-map-pin"></i>
                    </div>
                    <p class="pv-detail-empty-text">اضغط على أي منطقة لعرض تفاصيلها</p>
                </div>
            </div>

            {{-- Footer hint --}}
            <p class="pv-hint">
                <i class="fa-solid fa-hand-pointer"></i>
                مرر المؤشر للمعاينة · اضغط للتفاصيل
            </p>
        </aside>

        {{-- ── MAP STAGE ── --}}
        <main class="pv-map-area">
            <div class="pv-status-bar" id="public-map-status">
                <i class="fa-solid fa-circle-dot" style="color:var(--brand-2)"></i>
                لا توجد منطقة محددة
            </div>
            <div class="pv-stage-wrap">
                <div class="pv-img-frame">
                    <img src="{{ asset('storage/'.$map->image_path) }}"
                         alt="{{ $map->title }}"
                         id="public-map-image"
                         class="pv-map-img">
                    <svg id="public-overlay" viewBox="0 0 100 100" preserveAspectRatio="none" class="pv-svg-overlay"></svg>
                </div>
            </div>
        </main>

    </div>

    <script>
        window.publicMapData = {
            zones: @json($zonesPayload),
        };
    </script>
</body>
</html>
