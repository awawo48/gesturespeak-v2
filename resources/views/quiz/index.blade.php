@extends('layouts.app', ['title' => 'Pusat Kuiz BIM - Sign Cilik'])

@section('content')
{{-- Consistent Portal Murid Navigation --}}
<nav class="student-portal-nav" aria-label="Navigasi Portal Murid">
    <a href="{{ route('learn.hub') }}" class="student-portal-nav__link">
        <x-sc-icon name="abjad-nombor" :size="18" />
        <span>Belajar</span>
    </a>
    <a href="{{ route('quiz.index') }}" class="student-portal-nav__link is-active" aria-current="page">
        <x-sc-icon name="bintang-kuiz" :size="18" />
        <span>Kuiz</span>
    </a>
    <a href="{{ route('game.index') }}" class="student-portal-nav__link">
        <x-sc-icon name="permainan" :size="18" />
        <span>Permainan</span>
    </a>
    <a href="{{ route('learn.hub') }}#profil-murid" class="student-portal-nav__link">
        <x-sc-icon name="pelajar" :size="18" />
        <span>Profil</span>
    </a>
</nav>

<div style="margin-bottom: var(--space-4);">
    <a href="{{ route('learn.hub') }}" class="btn btn-outline quiz-back-btn">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Pusat Pembelajaran
    </a>
</div>

{{-- HERO BANNER --}}
<section class="card quiz-banner" style="margin-bottom: var(--space-6);">
    <div style="display: flex; align-items: center; gap: var(--space-4);">
        <x-sc-icon name="trofi" :size="58" />
        <div>
            <h1>Cabaran Kuiz, Ejaan &amp; Padan Pasangan BIM</h1>
            <p class="quiz-banner__sub">
                Jawab soalan dengan betul untuk kumpul sehingga 3 bintang setiap kuiz.
            </p>
        </div>
    </div>

    <div class="star-pill quiz-xp-pill" style="font-size: 1.05rem; padding: 0.6rem 1.25rem;">
        <x-sc-icon name="xp-kilat" :size="20" />
        <span>{{ $student->stars }} XP</span>
    </div>
</section>

{{-- QUIZ GRID --}}
<section aria-label="Senarai Kuiz Kategori">
    <div class="module-grid">
        @foreach($categories as $cat)
            <article class="card card-hover module-card quiz-module-card">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: var(--space-4);">
                    <div class="module-icon-box module-icon-box--sky" aria-hidden="true">
                        <x-sc-category-icon :category="$cat" :size="50" />
                    </div>

                    {{-- VISUAL 3-STAR PROGRESS SLOTS --}}
                    <div style="text-align: right;">
                        <div class="quiz-star-row" aria-label="Pencapaian {{ $cat->best_stars }} daripada 3 bintang">
                            @for($i = 1; $i <= 3; $i++)
                                <img
                                    src="{{ asset($i <= $cat->best_stars ? 'media/icons/star-gold-pixel.svg' : 'media/icons/star-empty-pixel.svg') }}"
                                    alt=""
                                    width="20"
                                    height="20"
                                    decoding="async"
                                    class="quiz-star-icon"
                                >
                            @endfor
                        </div>
                        @if($cat->attempt_count > 0)
                            <div style="font-size: 0.8rem; color: var(--text-muted); font-weight: 700; margin-top: 2px;">
                                Skor Terbaik: {{ $cat->best_score }}
                            </div>
                        @else
                            <div style="font-size: 0.8rem; color: var(--text-muted); font-weight: 700; margin-top: 2px;">
                                Belum Cuba
                            </div>
                        @endif
                    </div>
                </div>

                <h3 class="module-card-title" style="margin-bottom: var(--space-1);">Kuiz {{ $cat->name }}</h3>
                <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: var(--space-4);">
                    Uji ingatan isyarat {{ $cat->name }} melalui Pilihan, Kamera AI, Ejaan atau Padan Pasangan.
                </p>
                @if(($cat->camera_ready_count ?? 0) > 0)
                    <div style="margin-bottom: var(--space-4);">
                        <span class="quiz-camera-badge">
                            <x-sc-icon name="kamera-ai" :size="16" />
                            <span>Termasuk cabaran kamera AI</span>
                        </span>
                    </div>
                @endif

                <div class="quiz-card-actions">
                    <a href="{{ route('quiz.play', $cat) }}" class="btn btn-quiz-primary btn-block">
                        <i class="fa-solid fa-play" aria-hidden="true"></i> Kuiz Pilihan &amp; Kamera <span class="visually-hidden">{{ $cat->name }}</span>
                    </a>
                    <div class="quiz-mode-row {{ $cat->can_spell ? '' : 'quiz-mode-row--single' }}">
                        @if($cat->can_spell)
                            <a href="{{ route('quiz.play', ['category' => $cat, 'mode' => 'spelling']) }}" class="btn btn-outline quiz-mode-btn">
                                <i class="fa-solid fa-spell-check" aria-hidden="true"></i>
                                <span>Cabaran Mengeja</span>
                                <span class="visually-hidden"> {{ $cat->name }}</span>
                            </a>
                        @endif
                        <a href="{{ route('quiz.play', ['category' => $cat, 'mode' => 'match']) }}" class="btn btn-outline quiz-mode-btn quiz-mode-btn--match">
                            <i class="fa-solid fa-table-columns" aria-hidden="true"></i>
                            <span>Padan Pasangan</span>
                            <span class="visually-hidden"> {{ $cat->name }}</span>
                        </a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>

{{-- TEACHER EXERCISES --}}
@if($exercises->isNotEmpty())
    <section aria-label="Latihan daripada Cikgu" style="margin-top: var(--space-8);">
        <h2 class="quiz-section-heading">
            <x-sc-icon name="guru" :size="30" />
            <span>Latihan daripada Cikgu</span>
        </h2>
        <div class="module-grid">
            @foreach($exercises as $ex)
                @php
                    $best = $exerciseBest->get($ex->id);
                    $bestStars = $best ? (int) $best->best_stars : 0;
                @endphp
                <article class="card card-hover module-card quiz-module-card is-assigned">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: var(--space-3);">
                        <span class="role-badge teacher">{{ $ex->typeLabel() }}</span>
                        <div class="quiz-star-row" aria-label="Pencapaian {{ $bestStars }} daripada 3 bintang">
                            @for($i = 1; $i <= 3; $i++)
                                <img
                                    src="{{ asset($i <= $bestStars ? 'media/icons/star-gold-pixel.svg' : 'media/icons/star-empty-pixel.svg') }}"
                                    alt=""
                                    width="20"
                                    height="20"
                                    decoding="async"
                                    class="quiz-star-icon"
                                >
                            @endfor
                        </div>
                    </div>
                    <h3 class="module-card-title" style="margin-bottom: var(--space-1);">{{ $ex->title }}</h3>
                    <p style="font-size: 0.88rem; color: var(--text-muted); margin-bottom: var(--space-5); font-weight: 700;">
                        Oleh {{ $ex->teacher->name ?? 'Cikgu' }} &bull; {{ count($ex->items ?? []) }} soalan
                        @if($ex->cameraCount() > 0)
                            &bull; {{ $ex->cameraCount() }} kamera AI
                        @endif
                    </p>
                    <a href="{{ route('quiz.exercise', $ex) }}" class="btn btn-quiz-primary btn-block" style="margin-top: auto;">
                        <i class="fa-solid fa-play" aria-hidden="true"></i> Mula Latihan <span class="visually-hidden">{{ $ex->title }}</span>
                    </a>
                </article>
            @endforeach
        </div>
    </section>
@endif
@endsection
