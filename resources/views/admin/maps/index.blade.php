@extends('layouts.admin')

@section('page-title', 'لوحة التحكم')

@section('content')

    {{-- ===== HERO / STATS ===== --}}
    <section class="dashboard-hero reveal" id="dashboard">
        <div>
            <p class="kicker">لوحة التحكم</p>
            <h1>إدارة خرائط الفعاليات</h1>
            <p class="muted" style="margin-top:.45rem">
                كل أدواتك في مكان واحد — ارفع خريطة، عدّل المناطق، وشارك الرابط مباشرة مع المستخدمين.
            </p>
        </div>
        <div class="dashboard-metrics">
            <article>
                <strong>{{ $maps->count() }}</strong>
                <span>خريطة في حسابك</span>
            </article>
            <article>
                <strong>{{ $maps->where('is_published', true)->count() }}</strong>
                <span>خريطة منشورة</span>
            </article>
            <article>
                <strong>{{ $maps->sum('zones_count') }}</strong>
                <span>إجمالي المناطق</span>
            </article>
        </div>
    </section>

    {{-- ===== UPLOAD NEW MAP ===== --}}
    <section class="panel reveal" id="create-map">
        <div class="panel-header">
            <div>
                <h2><i class="fa-solid fa-cloud-arrow-up" style="color:var(--brand-2);margin-left:.45rem"></i>رفع خريطة جديدة</h2>
                <p class="muted">أضف صورة الخريطة ثم انتقل لمحرر المناطق لإضافة التفاصيل والمناطق التفاعلية.</p>
            </div>
        </div>

        <div class="upload-section" style="margin-top:1.1rem">
            <form action="{{ route('admin.maps.store') }}" method="POST" enctype="multipart/form-data" class="stack card">
                @csrf
                <div class="form-group">
                    <label for="title">عنوان الخريطة</label>
                    <input id="title" name="title" value="{{ old('title') }}" placeholder="مثال: قاعة جناح 2026" required>
                </div>
                <div class="form-group">
                    <label for="image">صورة الخريطة <span class="muted">(jpg / png / webp)</span></label>
                    <input id="image" name="image" type="file" accept="image/png,image/jpeg,image/webp" required>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top:.25rem">
                    <i class="fa-solid fa-plus"></i>
                    إنشاء الخريطة
                </button>
            </form>
            <div class="card" style="background:rgba(69,150,207,0.06);border-color:rgba(69,150,207,0.2)">
                <p class="kicker" style="font-size:.8rem">💡 كيفية الاستخدام</p>
                <ol style="margin:.6rem 0 0;padding-right:1.2rem;display:grid;gap:.5rem;color:var(--ink-soft);font-size:.92rem;line-height:1.55">
                    <li>ارفع صورة الخريطة بالنموذج الجانبي.</li>
                    <li>افتح <strong>محرر المناطق</strong> ورسم حدود كل منطقة.</li>
                    <li>انشر الخريطة واضغط <strong>نسخ الرابط</strong> لمشاركتها.</li>
                </ol>
            </div>
        </div>
    </section>

    {{-- ===== MAPS LIST ===== --}}
    <section id="maps-list" class="reveal">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1rem">
            <div>
                <h2 style="font-size:1.15rem"><i class="fa-solid fa-map" style="color:var(--brand-2);margin-left:.4rem"></i>الخرائط الموجودة</h2>
                <p class="muted" style="font-size:.88rem">{{ $maps->count() }} خريطة &mdash; اضغط على أي بطاقة لإدارتها</p>
            </div>
            <span class="badge">{{ $maps->count() }}</span>
        </div>

        @if ($maps->isEmpty())
            <div class="card" style="text-align:center;padding:2rem">
                <i class="fa-solid fa-map" style="font-size:2.5rem;color:var(--line);margin-bottom:.75rem;display:block"></i>
                <h3>لا توجد خرائط بعد</h3>
                <p class="muted" style="margin-top:.4rem">ابدأ برفع خريطتك الأولى من القسم بالأعلى.</p>
                <a href="#create-map" class="btn btn-primary" style="margin-top:1rem;display:inline-flex">رفع خريطة الآن</a>
            </div>
        @else
            <div class="cards-grid cards-grid-admin">
                @foreach ($maps as $map)
                    <article class="card map-admin-card">

                        {{-- Image with status badge --}}
                        <div class="map-card-img">
                            <img src="{{ asset('storage/'.$map->image_path) }}" alt="{{ $map->title }}" loading="lazy">
                            <div class="map-card-img-overlay">
                                <span class="status-badge {{ $map->is_published ? 'status-published' : 'status-draft' }}">
                                    {{ $map->is_published ? '✓ منشورة' : '⏸ مسودة' }}
                                </span>
                            </div>
                        </div>

                        <div class="map-card-body">
                            {{-- Title & Meta --}}
                            <div>
                                <h3 class="map-card-title">{{ $map->title }}</h3>
                                <div class="map-card-meta" style="margin-top:.3rem">
                                    <span class="muted" style="font-size:.82rem">
                                        <i class="fa-solid fa-layer-group" style="font-size:.75rem"></i>
                                        {{ $map->zones_count }} منطقة
                                    </span>
                                    <span class="muted" style="font-size:.82rem">|</span>
                                    <span class="muted" style="font-size:.82rem">{{ $map->slug }}</span>
                                </div>
                            </div>

                            {{-- Primary Actions --}}
                            <div class="row-actions">
                                <a href="{{ route('admin.maps.edit', $map) }}" class="btn btn-primary" style="flex:1;justify-content:center">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                    محرر المناطق
                                </a>
                                <a href="{{ route('admin.maps.preview', $map) }}" class="btn btn-ghost" target="_blank" rel="noreferrer" title="معاينة الخريطة">
                                    <i class="fa-solid fa-eye"></i>
                                    معاينة
                                </a>
                                <button type="button" class="btn btn-ghost" data-copy-text="{{ route('public.map.show', $map->slug) }}" title="نسخ رابط الخريطة">
                                    <i class="fa-solid fa-link"></i>
                                    نسخ الرابط
                                </button>
                            </div>

                            {{-- Edit Title Form --}}
                            <div class="map-card-edit-form">
                                <form action="{{ route('admin.maps.update', $map) }}" method="POST" class="stack">
                                    @csrf
                                    @method('PATCH')
                                    <label for="title-{{ $map->id }}">تعديل العنوان</label>
                                    <div style="display:flex;gap:.45rem">
                                        <input id="title-{{ $map->id }}" name="title" value="{{ $map->title }}" required style="flex:1">
                                        <button type="submit" class="btn btn-secondary btn-sm" style="white-space:nowrap">حفظ</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        {{-- Footer Actions --}}
                        <div class="map-card-footer">
                            <form action="{{ route('admin.maps.publish', $map) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $map->is_published ? 'btn-ghost' : 'btn-secondary' }}">
                                    <i class="fa-solid {{ $map->is_published ? 'fa-eye-slash' : 'fa-globe' }}"></i>
                                    {{ $map->is_published ? 'إلغاء النشر' : 'نشر الخريطة' }}
                                </button>
                            </form>
                            <form action="{{ route('admin.maps.destroy', $map) }}" method="POST"
                                  onsubmit="return confirm('هل أنت متأكد من حذف الخريطة؟ لا يمكن التراجع.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="fa-solid fa-trash"></i>
                                    حذف
                                </button>
                            </form>
                        </div>

                    </article>
                @endforeach
            </div>
        @endif
    </section>

@endsection
