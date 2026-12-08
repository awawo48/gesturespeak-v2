@extends('layouts.app', ['title' => 'Modul: '.$category->name])

@section('content')
<div style="margin-bottom: var(--space-4);">
    <a href="{{ route('learn.hub') }}" class="btn btn-outline">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Pusat Pembelajaran
    </a>
</div>

{{-- CATEGORY HEADER BANNER --}}
<section class="card category-hero-banner">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: var(--space-4); margin-bottom: var(--space-4);">
        <div style="display: flex; align-items: center; gap: var(--space-4);">
            <span class="category-hero-icon" aria-hidden="true">
                <x-sc-category-icon :category="$category" :size="56" />
            </span>
            <div>
                <h1 class="category-hero-title">Modul {{ $category->name }}</h1>
                <p style="color: #e2e8f0; margin: var(--space-1) 0 0; font-size: 0.98rem;">
                    {{ $category->description ?? 'Pelajari isyarat tangan BIM untuk modul ini.' }}
                </p>
            </div>
        </div>

        <div class="category-hero-stat">
            <div style="font-size: 0.8rem; font-weight: 700; color: #7dd3fc;">Kemajuan Modul</div>
            <div class="pixel-stat-num" style="font-size: 2rem; font-weight: 500; line-height: 1.15; color: #ffe942;">
                {{ $percent }}%
            </div>
            <div style="font-size: 0.84rem; color: #e2e8f0;">{{ $doneCount }} / {{ $signs->count() }} selesai</div>
        </div>
    </div>

    {{-- Visual Progress Bar (Immediate Feedback) --}}
    <div class="progress-track" style="height: 14px; background-color: rgba(14, 34, 56, 0.65); border-color: rgba(88, 202, 243, 0.45); border-radius: 4px;">
        <div class="progress-fill" style="width: {{ $percent }}%; background: {{ $percent >= 100 ? 'var(--pixel-green, #28c76f)' : 'var(--secondary-light, #58caf3)' }}; border-radius: 2px;"></div>
    </div>
</section>

{{-- SIGNS GRID --}}
<section class="sign-grid" aria-label="Senarai isyarat dalam modul {{ $category->name }}">
    @foreach($signs as $sign)
        <a href="{{ route('learn.sign', [$category, $sign]) }}" class="card card-hover sign-card {{ $sign->is_done ? 'sign-card--done' : '' }}">
            <div style="width: 100%; display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-2);">
                <span class="status-pill {{ $sign->is_static ? 'status-pill--ai' : 'status-pill--video' }}">
                    <x-sc-icon :name="$sign->is_static ? 'kamera-ai' : 'robot-ai'" :size="14" />
                    <span>{{ $sign->is_static ? 'Statik' : 'Dinamik' }}</span>
                </span>

                @if($sign->is_done)
                    <span class="status-pill status-pill--done">
                        <i class="fa-solid fa-check" aria-hidden="true"></i> Selesai
                    </span>
                @endif
            </div>

            <div>
                <div class="sign-card-word">
                    {{ $sign->word }}
                </div>

                <div style="font-size: 0.88rem; color: var(--text-muted); margin-bottom: var(--space-3); font-weight: 700;">
                    {{ $sign->meaning_en ?? $sign->word }}
                </div>
            </div>

            <div style="display: flex; justify-content: center; gap: 0.4rem; flex-wrap: wrap;">
                @if($sign->video)
                    <span class="status-pill status-pill--video">
                        <i class="fa-solid fa-play" aria-hidden="true"></i> Video
                    </span>
                @endif
                <span class="status-pill status-pill--ai">
                    <i class="fa-solid fa-camera" aria-hidden="true"></i> Kamera AI
                </span>
            </div>
        </a>
    @endforeach
</section>
@endsection
