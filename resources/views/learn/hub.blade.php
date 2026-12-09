@extends('layouts.app', ['title' => 'Pusat Pembelajaran - Sign Cilik'])

@section('content')
@php
    $tExercise = $teacherExercise ?? $student->teacherExercises()->first();
    $assignedCat = $student->assignedCategory;
    $firstCat = $categories->first();

    $assignedCatStats = $assignedCat
        ? $categories->firstWhere('id', $assignedCat->id)
        : null;

    if ($tExercise) {
        $taskUrl = route('quiz.exercise', $tExercise);
        $taskTeacher = $tExercise->teacher->name ?? 'Cikgu';
        $exerciseItemCount = count($tExercise->items ?? []);
        $taskPillText = 'Tugasan ' . $taskTeacher . ': Latihan: ' . $tExercise->title
            . ($exerciseItemCount > 0 ? ' — ' . $exerciseItemCount . ' soalan latihan' : '');
        $kikoSpeech = 'Cikgu sediakan latihan "' . $tExercise->title . '". Jom cuba sekarang bersama Kiko di Kamera AI!';
    } elseif ($assignedCat) {
        $taskUrl = route('learn.category', $assignedCat);
        $taskTeacher = $student->teacherReviewer->name ?? 'Cikgu';
        $assignedDone = (int) ($assignedCatStats->done ?? 0);
        $assignedTotal = (int) ($assignedCatStats->signs_count ?? $assignedCat->signs()->count());
        $assignedLeft = max(0, $assignedTotal - $assignedDone);
        $taskPillText = 'Tugasan ' . $taskTeacher . ': Modul ' . $assignedCat->name
            . ' — ' . $assignedDone . ' daripada ' . $assignedTotal . ' isyarat selesai';
        $kikoSpeech = $assignedLeft > 0
            ? 'Tinggal ' . $assignedLeft . ' isyarat lagi untuk siapkan Modul ' . $assignedCat->name . '. Jom sambung latihan dengan Kamera AI'
            : 'Tahniah! Modul ' . $assignedCat->name . ' sudah selesai. Jom ulang kaji atau cuba modul lain dengan Kamera AI';
    } else {
        $taskUrl = $firstCat ? route('learn.category', $firstCat) : route('learn.hub');
        $taskTeacher = $student->teacherReviewer->name ?? 'Cikgu';
        $firstDone = (int) ($firstCat->done ?? 0);
        $firstTotal = (int) ($firstCat->signs_count ?? 0);
        $taskPillText = $firstCat
            ? 'Tugasan ' . $taskTeacher . ': Modul ' . $firstCat->name . ' — ' . $firstDone . ' daripada ' . $firstTotal . ' isyarat selesai'
            : 'Terokai modul Bahasa Isyarat Malaysia bersama Kiko';
        $kikoSpeech = 'Jom sambung latihan hari ini dan kumpul bintang baharu bersama Kiko di Kamera AI';
    }

    $overallPct = (int) ($summary['overall'] ?? 0);
    $totalDone = (int) $categories->sum('done');
    $totalSigns = (int) $categories->sum('signs_count');
    $cameraPracticeUrl = $assignedCat
        ? route('learn.category', $assignedCat)
        : ($firstCat ? route('learn.category', $firstCat) : route('learn.hub'));
@endphp

<div class="hub-page-shell">
    {{-- Consistent Portal Murid Navigation (Belajar · Kuiz · Permainan · Profil) --}}
    <nav class="student-portal-nav" aria-label="Navigasi Portal Murid">
        <a href="{{ route('learn.hub') }}" class="student-portal-nav__link is-active" aria-current="page">
            <x-sc-icon name="abjad-nombor" :size="18" />
            <span>Belajar</span>
        </a>
        <a href="{{ route('quiz.index') }}" class="student-portal-nav__link">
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

    {{-- 1. HERO QUEST HUD BANNER (FIGMA 1:1927 -> 1:1949) --}}
    <section id="profil-murid" class="hero-master-console" aria-label="Konsol Utama Pelajar">
        <div class="hub-hero-grid">
            {{-- Left: Quest Identity + Teacher Quest Pill + Overall BIM Progress --}}
            <div class="hub-hero-left">
                <p class="hub-hero-eyebrow">Misi minggu ini &middot; Pelajar BIM</p>
                <h1 class="hero-greeting">Hai, {{ $student->name }}</h1>

                <a href="{{ $taskUrl }}" class="hub-quest-pill">
                    <span class="hub-quest-pill__dot" aria-hidden="true"></span>
                    <span class="hub-quest-pill__text">{{ $taskPillText }}</span>
                </a>

                <div class="hub-overall-progress">
                    <div class="hub-overall-progress__row">
                        <span class="hub-overall-progress__label">Penguasaan BIM keseluruhan</span>
                        <span class="hub-overall-progress__pct">{{ $overallPct }}% ({{ $totalDone }}/{{ $totalSigns }} Isyarat)</span>
                    </div>
                    <div class="hub-overall-progress__track" role="progressbar" aria-valuenow="{{ $overallPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Penguasaan BIM keseluruhan">
                        <div class="hub-overall-progress__fill" style="width: {{ max(0, min(100, $overallPct)) }}%;"></div>
                    </div>
                </div>
            </div>

            {{-- Center-Right: White Kiko Pixel Speech Card --}}
            <div class="hub-kiko-card">
                <div>
                    <div class="hub-kiko-card__label">Kiko &middot; Rakan BIM</div>
                    <p id="hub-kiko-quote" class="hub-kiko-card__quote" aria-live="polite">{{ $kikoSpeech }}</p>
                </div>

                <div class="hub-kiko-card__bottom">
                    <button type="button" onclick="window.Kiko?.randomCheer(true)" class="btn btn-kiko-cheer">
                        <x-sc-icon name="suara-bm" :size="20" />
                        <span>Dengar Suara Kiko</span>
                    </button>
                </div>
            </div>

            {{-- Far-Right: Large Animated Kiko Pixel Mascot --}}
            <div class="hub-hero-mascot-wrap">
                <button
                    type="button"
                    id="hub-kiko-btn"
                    onclick="window.Kiko?.randomCheer(true)"
                    class="hub-kiko-card__sprite-btn"
                    aria-label="Tekan Kiko untuk kata semangat"
                    title="Tekan Kiko"
                >
                    <img
                        id="hub-kiko-sprite"
                        src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}"
                        alt="Kiko Pixel"
                        width="214"
                        height="196"
                        fetchpriority="high"
                        class="hub-kiko-card__sprite"
                    >
                </button>
            </div>
        </div>
    </section>

    {{-- 2. CREAM ARCADE BANNER (FIGMA 1:1927 -> 168:2) --}}
    <section class="hub-arcade-card" aria-label="Permainan Arked Penembak Buih Bintang">
        <div class="hero-arcade-strip__lead">
            <span class="hub-arcade-icon-tile" aria-hidden="true">
                <x-sc-icon name="permainan" :size="26" />
            </span>
            <div>
                <div class="hero-arcade-strip__title">Penembak Buih Bintang</div>
                <div class="hero-arcade-strip__sub">Permainan arked 8-bit Kamera AI &mdash; tembak buih isyarat BIM dengan avatar pilihan anda</div>
            </div>
        </div>
        <a href="{{ route('game.index') }}" class="hub-arcade-cta">
            <span>Main Permainan &rarr;</span>
        </a>
    </section>

    {{-- 3. 3-COLUMN MODULE CARDS GRID (FIGMA 1:1927 -> 1:1967..1:2042) --}}
    <section id="modul-pembelajaran" class="hub-modules-section" aria-labelledby="hub-modules-heading">
        <div class="hub-section-header">
            <h2 id="hub-modules-heading" class="hub-section-title">Pilih Dunia Modul BIM</h2>
            <span class="hub-section-meta">{{ $categories->count() }} modul aktif &middot; {{ $totalSigns }} isyarat</span>
        </div>

        <div class="module-grid">
            @foreach($categories as $cat)
                @php
                    $isAssigned = (int) $student->assigned_category_id === (int) $cat->id;
                    $isDone = $cat->percent >= 100;
                    $isNearDone = ! $isDone && $cat->percent >= 75;
                    $isNew = ! $isAssigned && ! $isDone && ! $isNearDone && (int) $cat->done === 0;

                    $catKey = strtolower(trim(($cat->slug ?? '') . ' ' . ($cat->name ?? '') . ' ' . ($cat->name_en ?? '')));
                    $tileTone = match (true) {
                        str_contains($catKey, 'abjad') || str_contains($catKey, 'huruf') || str_contains($catKey, 'alphabet') => 'mint',
                        str_contains($catKey, 'nombor') || str_contains($catKey, 'number') || str_contains($catKey, 'soalan') || str_contains($catKey, 'question') => 'yellow',
                        str_contains($catKey, 'perasaan') || str_contains($catKey, 'feeling') || str_contains($catKey, 'haiwan') || str_contains($catKey, 'animal') => 'pink',
                        default => 'sky',
                    };

                    if ($isDone) {
                        $ctaLabel = 'Ulang kaji';
                    } elseif ($isAssigned || $isNearDone) {
                        $ctaLabel = 'Sambung modul';
                    } else {
                        $ctaLabel = 'Mula modul';
                    }
                @endphp
                <article class="module-card {{ $isAssigned ? 'is-assigned' : '' }}">
                    {{-- Subgrid Row 1: Horizontal Icon Tile + Title/Sub + Semantic Badge --}}
                    <div class="module-card__head">
                        <div class="module-icon-box module-icon-box--{{ $tileTone }}" aria-hidden="true">
                            <x-sc-category-icon :category="$cat" :size="42" />
                        </div>

                        <div class="module-card__identity">
                            <div class="module-card__title-row">
                                <h3 class="module-card-title">{{ $cat->name }}</h3>

                                @if($isAssigned)
                                    <span class="module-badge module-badge--assigned">Tugasan cikgu</span>
                                @elseif($isDone)
                                    <span class="module-badge module-badge--done">Selesai 100%</span>
                                @elseif($isNearDone)
                                    <span class="module-badge module-badge--near">Hampir siap</span>
                                @elseif($isNew)
                                    <span class="module-badge module-badge--new">Baru</span>
                                @endif
                            </div>

                            <p class="module-card-sub">
                                {{ $cat->name_en }} &middot; {{ $cat->signs_count }} isyarat BIM
                            </p>
                        </div>
                    </div>

                    {{-- Subgrid Row 2: Progress Copy + Pixel % + Segmented Track --}}
                    <div class="module-card__progress">
                        <div class="module-card__progress-row">
                            <span class="module-card__done-text">{{ $cat->done }} daripada {{ $cat->signs_count }} selesai</span>
                            <span class="module-card-pct {{ $isDone ? 'is-done' : ($isAssigned ? 'is-assigned' : '') }}">
                                {{ $cat->percent }}%
                            </span>
                        </div>

                        <div class="module-progress-track">
                            <div class="module-progress-fill {{ $isDone ? 'is-done' : '' }}" style="width: {{ max(0, min(100, (int) $cat->percent)) }}%;"></div>
                        </div>
                    </div>

                    {{-- Subgrid Row 3: Full-Width CTA --}}
                    <a
                        href="{{ route('learn.category', $cat) }}"
                        class="btn btn-block btn-module-cta {{ $isAssigned ? 'btn-module-cta--assigned' : '' }}"
                    >
                        <span>{{ $ctaLabel }} &rarr;</span>
                        <span class="visually-hidden"> {{ $cat->name }}</span>
                    </a>
                </article>
            @endforeach
        </div>
    </section>

    {{-- 4. 2 BOTTOM QUICK-ACTION CARDS (FIGMA 1:1927 -> 1:2043 & 1:2050) --}}
    <section class="hub-quick-actions" aria-label="Aksi pantas pembelajaran">
        <article class="hub-quick-card hub-quick-card--sky">
            <div class="hub-quick-card__lead">
                <span class="hub-quick-card__icon" aria-hidden="true">
                    <x-sc-icon name="kamera-ai" :size="50" />
                </span>
                <div>
                    <h3 class="hub-quick-card__title">Latihan Kamera AI Langsung</h3>
                    <p class="hub-quick-card__sub">Tunjuk isyarat tangan depan kamera untuk semakan AI masa nyata</p>
                </div>
            </div>
            <a href="{{ $cameraPracticeUrl }}" class="hub-quick-cta hub-quick-cta--navy">
                Buka Kamera &rarr;
            </a>
        </article>

        <article class="hub-quick-card hub-quick-card--gold">
            <div class="hub-quick-card__lead">
                <span class="hub-quick-card__icon" aria-hidden="true">
                    <x-sc-icon name="trofi" :size="50" />
                </span>
                <div>
                    <h3 class="hub-quick-card__title">Cabaran Kuiz Bintang</h3>
                    <p class="hub-quick-card__sub">Uji ingatan isyarat &amp; kumpul bintang emas untuk naik tahap</p>
                </div>
            </div>
            <a href="{{ route('quiz.index') }}" class="hub-quick-cta hub-quick-cta--yellow">
                Main Kuiz &rarr;
            </a>
        </article>
    </section>

    {{-- 5. RECENT PRACTICE SHELF (shown when learner has practice history) --}}
    @if($recentProgress->isNotEmpty())
        <section class="recent-shelf-section" aria-label="Latihan Terkini Anda">
            <div class="recent-shelf-header">
                <h3 class="recent-shelf-title">
                    <x-sc-icon name="buku" :size="24" />
                    <span>Latihan Terkini Anda</span>
                </h3>
                <span class="recent-shelf-sub">Sambung latihan isyarat bersama Kiko</span>
            </div>

            <div class="recent-shelf-grid">
                @foreach($recentProgress as $p)
                    <a href="{{ route('learn.sign', [$p->sign->category, $p->sign]) }}" class="recent-shelf-card">
                        <div class="recent-shelf-card__icon" aria-hidden="true">
                            <x-sc-icon :name="$p->sign->is_static ? 'kamera-ai' : 'robot-ai'" :size="36" />
                        </div>
                        <div class="recent-shelf-word">{{ $p->sign->word }}</div>
                        <div class="recent-shelf-cat">{{ $p->sign->category->name }}</div>
                        <div class="recent-shelf-badges">
                            <span class="status-pill {{ $p->sign->is_static ? 'status-pill--ai' : 'status-pill--video' }}">
                                {{ $p->sign->is_static ? 'Statik' : 'Dinamik' }}
                            </span>
                            @if($p->best_confidence)
                                <span class="pixel-stat-chip">
                                    Padanan: {{ round($p->best_confidence > 1 ? $p->best_confidence : $p->best_confidence * 100) }}%
                                </span>
                            @endif
                            @if($p->mastered)
                                <span class="status-pill status-pill--done">Dikuasai</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
