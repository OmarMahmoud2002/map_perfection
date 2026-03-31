@extends('layouts.admin')

@section('page-title', 'محرر المناطق — ' . $map->title)

@section('content')
    <section class="panel">
        <div class="panel-header">
            <div>
                <a href="{{ route('admin.maps.index') }}" class="text-link">العودة للخرائط</a>
                <h1>تعديل مناطق الخريطة</h1>
                <p class="muted">{{ $map->title }} ({{ $map->image_width }}x{{ $map->image_height }})</p>
            </div>
            <div class="stack editor-meta">
                <span class="badge">{{ $zones->count() }} منطقة</span>
                <a href="{{ route('admin.maps.preview', $map) }}" class="btn btn-ghost" target="_blank" rel="noreferrer">معاينة</a>
                <button type="button" class="btn btn-ghost" data-copy-text="{{ route('public.map.show', $map->slug) }}">نسخ رابط الخريطة</button>
            </div>
        </div>
    </section>

    <section class="editor-grid" data-map-editor>
        <article class="card editor-stage-card">
            <div class="editor-toolbar">
                <p class="muted">1) اختر وضع منطقة جديدة 2) أضف 3 نقاط فأكثر 3) أدخل البيانات ثم احفظ.</p>
                <div class="editor-status" id="editor-status">وضع الرسم مفعل</div>
            </div>
            <div class="editor-stage-wrap" id="editor-stage-wrap">
                <img src="{{ asset('storage/'.$map->image_path) }}" alt="{{ $map->title }}" id="editor-map-image">
                <svg id="editor-overlay" viewBox="0 0 100 100" preserveAspectRatio="none"></svg>
            </div>
            <div class="editor-footer-hints">
                <span id="draft-points-count">النقاط الحالية: 0</span>
                <span>نصيحة: اضغط على أي منطقة مرسومة لتعديلها مباشرة.</span>
            </div>
        </article>

        <aside class="card editor-sidebar">
            <h2 id="zone-form-title">منطقة جديدة</h2>
            <form id="zone-form" class="stack" method="POST" action="{{ route('admin.zones.store', $map) }}">
                @csrf
                <input type="hidden" id="zone-form-method" name="_method" value="POST">
                <input type="hidden" id="zone-form-polygon" name="polygon_json" value="[]">

                <label for="zone-name">اسم المنطقة</label>
                <input id="zone-name" name="name" required>

                {{-- نوع المنطقة - معلّق مؤقتاً (يمكن إعادته لاحقاً)
                <label for="zone-type">نوع المنطقة</label>
                <select id="zone-type" name="type">
                    @foreach ($zoneTypes as $type)
                        <option value="{{ $type }}">{{ $type }}</option>
                    @endforeach
                </select>
                --}}
                <input type="hidden" id="zone-type" name="type" value="other">

                <label for="zone-description">الوصف</label>
                <textarea id="zone-description" name="description" rows="3"></textarea>

                <label for="zone-color" style="display:flex;align-items:center;gap:.4rem">
                    لون المنطقة
                    <small class="muted" style="font-weight:400;font-size:.8rem">(سيظهر على الخريطة)</small>
                </label>
                <div style="display:flex;align-items:center;gap:.6rem">
                    <input id="zone-color" name="color" type="color" value="#4d9b97"
                           style="width:3rem;height:2.2rem;padding:.15rem;border-radius:var(--radius);cursor:pointer;border:1px solid var(--line)">
                    <button type="button" id="btn-reset-color" class="btn btn-ghost" style="font-size:.8rem;padding:.3rem .7rem">
                        إعادة تعيين
                    </button>
                </div>

                <label for="zone-sort-order">الترتيب</label>
                <input id="zone-sort-order" name="sort_order" type="number" min="0" value="0">

                <div class="row-actions">
                    <button class="btn btn-secondary" id="btn-undo-point" type="button">تراجع نقطة</button>
                    <button class="btn btn-ghost" id="btn-clear-points" type="button">مسح النقاط</button>
                </div>

                <button class="btn btn-primary" id="zone-submit" type="submit">حفظ المنطقة</button>
            </form>

            <form id="zone-delete-form" method="POST" class="stack" style="display:none;" onsubmit="return confirm('حذف المنطقة؟');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">حذف المنطقة</button>
                <button type="button" class="btn btn-ghost" id="btn-new-mode">وضع منطقة جديدة</button>
            </form>

            <h3>المناطق المحفوظة ({{ $zones->count() }})</h3>
            <ul id="zone-list" class="zone-list"></ul>
        </aside>
    </section>

    <script>
        window.mapEditorData = {
            mapId: {{ $map->id }},
            createAction: @json(route('admin.zones.store', $map)),
            zones: @json($zonesPayload),
        };
    </script>
@endsection
