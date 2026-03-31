@extends('layouts.app')

@section('content')
    <section class="hero reveal">
        <div>
            <p class="kicker">منصة خرائط الفعاليات الداخلية</p>
            <h1>جولة ذكية داخل أي فعالية في ثواني</h1>
            <div class="hero-actions">
                <a href="{{ route('login') }}" class="btn btn-primary">دخول لوحة الإدارة</a>
                <a href="#published-maps" class="btn btn-ghost">استعراض الخرائط المنشورة</a>
            </div>
        </div>
        <div class="hero-stats">
            <article>
                <strong>{{ $publishedMaps->count() }}</strong>
                <span>خريطة منشورة</span>
            </article>
            <article>
                <strong>{{ $publishedMaps->sum('zones_count') }}</strong>
                <span>منطقة معرفة</span>
            </article>
        </div>
    </section>

    <section class="panel reveal" id="published-maps">
        <div class="panel-header">
            <h2>الخرائط المنشورة</h2>
            <span class="badge">{{ $publishedMaps->count() }} خريطة</span>
        </div>

        @if ($publishedMaps->isEmpty())
            <p class="muted">لا توجد خرائط منشورة حالياً.</p>
        @else
            <div class="cards-grid">
                @foreach ($publishedMaps as $map)
                    <article class="card map-card">
                        <a href="{{ route('public.map.show', $map->slug) }}" class="map-thumb-wrap">
                            <img
                                src="{{ asset('storage/'.$map->image_path) }}"
                                alt="{{ $map->title }}"
                                class="map-thumb"
                                loading="lazy"
                            >
                        </a>
                        <div class="map-card-body">
                            <h3>{{ $map->title }}</h3>
                            <p class="muted">{{ $map->zones_count }} منطقة</p>
                            <a href="{{ route('public.map.show', $map->slug) }}" class="btn btn-secondary">فتح الخريطة</a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
