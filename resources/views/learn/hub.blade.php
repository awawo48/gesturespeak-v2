@extends('layouts.app', ['title' => 'Laluan Belajar Utama - Sign Cilik'])

@section('content')
@php
    $tExercise = $teacherExercise ?? null;
    $assignedCat = ($student->assignedCategory && $student->assignedCategory->is_active)
        ? $student->assignedCategory
        : null;
    $firstCat = $categories->first();

    $assignedCatStats = $assignedCat
        ? $categories->firstWhere('id', $assignedCat->id)
        : null;

    if ($tExercise) {
        $taskUrl = route('quiz.exercise', $tExercise);
        $taskTeacher = $tExercise->teacher->name ?? 'Cikgu';
        $exerciseItemCount = count($tExercise->items ?? []);
        $taskCardTitle = 'Latihan: ' . $tExercise->title;
        $taskFraction = $exerciseItemCount > 0 ? '0/' . $exerciseItemCount : 'Aktif';
        $taskCardPct = 10;
        $taskCtaLabel = 'SAMBUNG';
        $kikoSpeech = 'Cikgu sediakan latihan "' . $tExercise->title . '". Jom cuba sekarang bersama Kiko!';
    } elseif ($assignedCat) {
        $taskUrl = route('learn.category', $assignedCat);
        $taskTeacher = $student->teacherReviewer->name ?? 'Cikgu';
        $assignedDone = (int) ($assignedCatStats->done ?? 0);
        $assignedTotal = (int) ($assignedCatStats->signs_count ?? $assignedCat->signs()->count());
        $assignedLeft = max(0, $assignedTotal - $assignedDone);
        $taskCardTitle = 'Modul ' . $assignedCat->name;
        $taskFraction = $assignedDone . '/' . $assignedTotal;
        $taskCardPct = $assignedTotal > 0 ? (int) round(($assignedDone / $assignedTotal) * 100) : 0;
        $taskCtaLabel = 'SAMBUNG';
        $kikoSpeech = $assignedLeft > 0
            ? 'Tinggal ' . $assignedLeft . ' isyarat lagi untuk siapkan Modul ' . $assignedCat->name . '!'
            : 'Tahniah! Modul ' . $assignedCat->name . ' sudah selesai!';
    } else {
        $taskUrl = $firstCat ? route('learn.category', $firstCat) : route('quiz.index');
        $taskTeacher = $student->teacherReviewer->name ?? 'Cikgu';
        $firstDone = (int) ($firstCat->done ?? 0);
        $firstTotal = (int) ($firstCat->signs_count ?? 0);
        $taskCardTitle = $firstCat ? 'Modul ' . $firstCat->name : 'Latihan BIM';
        $taskFraction = $firstTotal > 0 ? ($firstDone . '/' . $firstTotal) : '0/0';
        $taskCardPct = $firstTotal > 0 ? (int) round(($firstDone / $firstTotal) * 100) : 0;
        $taskCtaLabel = 'SAMBUNG';
        $kikoSpeech = 'Jom sambung latihan hari ini dan kumpul XP bersama Kiko!';
    }

    $totalDone = (int) $categories->sum('done');

    // Use preloaded signs & student progress passed from LearningController::hub()
    $signsByCategory = $signsByCategory ?? collect();
    $progressBySign = $progressBySign ?? collect();

    // Identify the single global active sign (first unmastered sign along the path)
    $activeGlobalSign = null;
    $activeGlobalCategory = null;
    foreach ($categories as $catLoop) {
        foreach ($signsByCategory->get($catLoop->id, collect()) as $sLoop) {
            $pLoop = $progressBySign->get($sLoop->id);
            $sDone = $pLoop && ($pLoop->mastered || (! $sLoop->is_static && $pLoop->viewed_at));
            if (! $sDone) {
                $activeGlobalSign = $sLoop;
                $activeGlobalCategory = $catLoop;
                break 2;
            }
        }
    }
    $activeGlobalSignId = $activeGlobalSign?->id;

    // Winding horizontal S-curve offsets matching Figma 212:361 rhythm
    $stoneOffsets = [0, -48, -76, -24, 34, 0];
    $kikoPlacedOnPath = false;

    // Daily mission metrics (2 clean rows matching Figma 212:361)
    $xpTarget = 30;
    $xpNow = min($xpTarget, (int) ($student->stars ?? 0));
    $xpMissionPct = (int) round(($xpNow / $xpTarget) * 100);

    $signTarget = 2;
    $signNow = min($signTarget, $progressBySign->where('mastered', true)->count());
    $signMissionPct = (int) round(($signNow / $signTarget) * 100);

    $streakDays = $streakDays ?? 0;
    $leagueRows = $leagueRows ?? collect([$student]);
@endphp

<div class="duo-learn-page">
    <div class="duo-learn-layout">
        {{-- CENTER COLUMN: Starts IMMEDIATELY with Emerald Unit 1 Banner + Winding Path (Figma 212:361) --}}
        <div class="duo-learn-main">
            <h1 class="visually-hidden">Laluan Belajar Utama Sign Cilik</h1>

            @if($activeGlobalSign && $activeGlobalCategory)
                <section class="duo-jump-card" aria-label="Pintasan laluan semasa">
                    <div class="duo-jump-card__info">
                        <span class="duo-jump-card__icon" aria-hidden="true">
                            <x-sc-icon name="bintang-kuiz" :size="24" />
                        </span>
                        <div class="duo-jump-card__text">
                            <span class="duo-jump-card__label">Sedang Belajar &middot; {{ $activeGlobalCategory->name }}</span>
                            <strong class="duo-jump-card__word">{{ $activeGlobalSign->word }}</strong>
                        </div>
                    </div>
                    <div class="duo-jump-card__actions">
                        <a href="{{ route('learn.sign', [$activeGlobalCategory, $activeGlobalSign]) }}" class="duo-btn-emerald duo-jump-card__btn">
                            <span>Mula</span>
                        </a>
                        <button type="button" id="btn-jump-active-path" class="duo-btn-sky-soft duo-jump-card__btn">
                            <i class="fa-solid fa-location-arrow" aria-hidden="true"></i>
                            <span>Ke Laluan</span>
                        </button>
                    </div>
                </section>
            @endif

            <section id="modul-pembelajaran" class="duo-path-section" aria-label="Laluan Unit Pembelajaran BIM">
                <div class="module-grid duo-path-units">
                    @forelse($categories as $unitIdx => $cat)
                        @php
                            $unitNum = $unitIdx + 1;
                            $isAssigned = (int) $student->assigned_category_id === (int) $cat->id;
                            $isDone = (int) $cat->percent >= 100 && (int) $cat->signs_count > 0;
                            $unitSigns = $signsByCategory->get($cat->id, collect());
                            $containsActive = $activeGlobalSignId !== null && $unitSigns->contains('id', $activeGlobalSignId);

                            // Figma 212:361 Palette: Unit 1 / active emerald (#15803d), Unit 2 deep sky (#0369a1), Unit 3 amber, 4+ slate
                            if ($unitNum === 1 || $isAssigned || $containsActive) {
                                $bannerTone = 'emerald';
                            } elseif ($unitNum === 2) {
                                $bannerTone = 'sky';
                            } elseif ($unitNum === 3) {
                                $bannerTone = 'amber';
                            } else {
                                $bannerTone = 'slate';
                            }

                            $chestAfterIdx = $unitSigns->count() >= 4 ? 2 : -1;
                        @endphp

                        <section class="duo-unit-block" aria-label="Unit {{ $unitNum }}: {{ $cat->name }}">
                            {{-- Chunky Duolingo Unit Banner (Figma 212:361) --}}
                            <header class="duo-unit-banner duo-unit-banner--{{ $bannerTone }}">
                                <div class="duo-unit-banner__left">
                                    <div class="duo-unit-banner__kicker-row">
                                        <span class="duo-unit-banner__unit">UNIT {{ $unitNum }}</span>
                                        @if($isAssigned)
                                            <span class="duo-unit-banner__tag">Tugasan cikgu</span>
                                        @elseif($isDone)
                                            <span class="duo-unit-banner__tag">Selesai</span>
                                        @endif
                                    </div>
                                    <h2 class="duo-unit-banner__title">
                                        {{ $unitNum === 1 ? $cat->name : 'Unit ' . $unitNum . ' · ' . $cat->name }}
                                    </h2>
                                </div>

                                <div class="duo-unit-banner__right">
                                    @if($unitNum === 1 || $bannerTone === 'emerald')
                                        <a href="{{ route('learn.category', $cat) }}" class="duo-unit-guide-btn">
                                            <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                                            <span>{{ $isDone ? 'PANDUAN · ULANG KAJI' : 'PANDUAN' }}</span>
                                        </a>
                                    @else
                                        <a
                                            href="{{ route('learn.category', $cat) }}"
                                            class="duo-unit-icon-btn"
                                            aria-label="Buka Buku Panduan {{ $cat->name }}"
                                            title="Buku Panduan {{ $cat->name }}"
                                        >
                                            <x-sc-category-icon :category="$cat" :size="28" />
                                        </a>
                                    @endif
                                </div>
                            </header>

                            {{-- Winding Vertical Stepping-Stone Path --}}
                            <div class="duo-winding-stage">
                                @if($unitSigns->isNotEmpty())
                                    <ol class="duo-winding-list">
                                        @foreach($unitSigns as $sIdx => $sign)
                                            @php
                                                $sProg = $progressBySign->get($sign->id);
                                                $sDone = $sProg && ($sProg->mastered || (! $sign->is_static && $sProg->viewed_at));
                                                $sCurrent = ($activeGlobalSignId !== null && (int) $sign->id === (int) $activeGlobalSignId);
                                                $sOffset = $stoneOffsets[$sIdx % count($stoneOffsets)];
                                                $showKikoHere = $sCurrent || (! $kikoPlacedOnPath && $activeGlobalSignId === null && $unitIdx === 0 && $sIdx === 0);
                                                if ($showKikoHere) {
                                                    $kikoPlacedOnPath = true;
                                                }
                                                $kikoSideClass = $sOffset <= 0 ? 'duo-path-kiko--right' : 'duo-path-kiko--left';
                                            @endphp

                                            <li @if($sCurrent) id="active-sign-node" @endif class="duo-winding-node" style="--stone-x: {{ $sOffset }}px;">
                                                <div class="duo-stone-anchor">
                                                    @if($sCurrent)
                                                        <span class="duo-stone-mula" aria-hidden="true">MULA</span>
                                                    @endif

                                                    <div class="duo-stone-ring {{ $sCurrent ? 'is-current-ring' : '' }}">
                                                        <a
                                                            href="{{ route('learn.sign', [$cat, $sign]) }}"
                                                            class="duo-stone {{ $sDone ? 'duo-stone--done' : ($sCurrent ? 'duo-stone--current' : 'duo-stone--upcoming') }}"
                                                            aria-label="Unit {{ $unitNum }} · {{ $sign->word }} ({{ $sDone ? 'Dikuasai' : ($sCurrent ? 'Langkah semasa' : 'Belum mula') }})"
                                                            title="{{ $sign->word }}"
                                                        >
                                                            @if($sDone)
                                                                <svg class="duo-stone__pixel-check" width="28" height="22" viewBox="0 0 14 11" fill="none" shape-rendering="crispEdges" aria-hidden="true">
                                                                    <rect x="11" y="0" width="3" height="3" fill="#ffffff"/>
                                                                    <rect x="9" y="2" width="3" height="3" fill="#ffffff"/>
                                                                    <rect x="7" y="4" width="3" height="3" fill="#ffffff"/>
                                                                    <rect x="5" y="6" width="3" height="3" fill="#ffffff"/>
                                                                    <rect x="4" y="8" width="3" height="3" fill="#ffffff"/>
                                                                    <rect x="2" y="6" width="3" height="3" fill="#ffffff"/>
                                                                    <rect x="0" y="4" width="3" height="3" fill="#ffffff"/>
                                                                </svg>
                                                            @elseif($sCurrent)
                                                                <x-sc-icon name="bintang-kuiz" :size="30" />
                                                            @else
                                                                <i class="fa-regular fa-star duo-stone__icon duo-stone__icon--muted" aria-hidden="true"></i>
                                                            @endif
                                                        </a>
                                                    </div>

                                                    <a href="{{ route('learn.sign', [$cat, $sign]) }}" class="duo-stone-label {{ $sCurrent ? 'is-current' : ($sDone ? 'is-done' : '') }}">
                                                        {{ $sign->word }}
                                                    </a>

                                                    @if($showKikoHere)
                                                        <div class="duo-path-kiko {{ $kikoSideClass }}">
                                                            @php
                                                                $kikoHasAlert = ($xpMissionPct < 100) || ($signMissionPct < 100) || ($taskCardPct < 100);
                                                            @endphp
                                                            <button
                                                                type="button"
                                                                id="hub-kiko-btn"
                                                                onclick="window.Kiko?.randomCheer(true); const s = document.getElementById('hub-kiko-sprite'); if (s) { s.classList.add('is-ping'); clearTimeout(s._pingT); s._pingT = setTimeout(() => s.classList.remove('is-ping'), 1800); }"
                                                                class="duo-path-kiko__btn"
                                                                aria-label="Tekan Kiko untuk kata semangat"
                                                                title="{{ $kikoHasAlert ? 'Ada misi atau tugasan menanti! Tekan Kiko' : 'Tekan Kiko untuk kata semangat' }}"
                                                            >
                                                                <x-kiko-animated
                                                                    id="hub-kiko-sprite"
                                                                    :alert="$kikoHasAlert"
                                                                    :width="116"
                                                                    :height="108"
                                                                    class="duo-path-kiko__img"
                                                                />
                                                            </button>
                                                            <div id="hub-kiko-bubble" class="duo-path-kiko__bubble" role="status" aria-live="polite">
                                                                <span class="duo-path-kiko__tag">Kiko</span>
                                                                <span id="hub-kiko-quote" class="duo-path-kiko__quote">
                                                                    {{ $sCurrent ? 'Jom cuba ' . $sign->word . '!' : $kikoSpeech }}
                                                                </span>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>

                                                <span class="duo-path-dot {{ $sDone ? 'is-done' : '' }}" aria-hidden="true"></span>
                                            </li>

                                            {{-- Golden Bonus Treasure Chest Stone along the bend (Figma 212:361) --}}
                                            @if($sIdx === $chestAfterIdx)
                                                <li class="duo-winding-node" style="--stone-x: -24px;">
                                                    <div class="duo-stone-anchor">
                                                        <a
                                                            href="{{ route('learn.missions') }}"
                                                            class="duo-stone duo-stone--chest"
                                                            aria-label="Peti Ganjaran Misi Harian"
                                                            title="Peti Ganjaran Misi"
                                                        >
                                                            <svg width="30" height="26" viewBox="0 0 18 16" fill="none" aria-hidden="true">
                                                                <rect x="1" y="2" width="16" height="12" rx="1" fill="#0f2942"/>
                                                                <rect x="2" y="3" width="14" height="4" fill="#f59e0b"/>
                                                                <rect x="2" y="8" width="14" height="5" fill="#d97706"/>
                                                                <rect x="2" y="7" width="14" height="1" fill="#0f2942"/>
                                                                <rect x="7" y="6" width="4" height="4" fill="#fde047"/>
                                                                <rect x="8" y="7" width="2" height="2" fill="#0f2942"/>
                                                            </svg>
                                                        </a>
                                                    </div>
                                                    <span class="duo-path-dot" aria-hidden="true"></span>
                                                </li>
                                            @endif
                                        @endforeach

                                        {{-- Unit Checkpoint Trophy Stone --}}
                                        @php
                                            $trophyOffset = $stoneOffsets[$unitSigns->count() % count($stoneOffsets)];
                                        @endphp
                                        <li class="duo-winding-node duo-winding-node--last" style="--stone-x: {{ $trophyOffset }}px;">
                                            <div class="duo-stone-anchor">
                                                <a
                                                    href="{{ route('quiz.play', $cat) }}"
                                                    class="duo-stone duo-stone--trophy {{ $isDone ? 'is-unlocked' : '' }}"
                                                    aria-label="Kuiz Unit {{ $cat->name }}"
                                                    title="Kuiz Unit {{ $cat->name }}"
                                                >
                                                    <x-sc-icon name="trofi" :size="28" />
                                                </a>
                                                <a href="{{ route('quiz.play', $cat) }}" class="duo-stone-label duo-stone-label--trophy">
                                                    Kuiz Unit
                                                </a>
                                            </div>
                                        </li>
                                    </ol>
                                @else
                                    <div class="duo-winding-empty">
                                        <p>Tiada isyarat dalam unit ini lagi.</p>
                                        <a href="{{ route('learn.category', $cat) }}" class="duo-btn-sky-soft">Buka Unit &rarr;</a>
                                    </div>
                                @endif
                            </div>
                        </section>
                    @empty
                        <div class="duo-winding-empty">
                            <p>Modul pembelajaran sedang disediakan oleh cikgu. Sila kembali sebentar lagi.</p>
                        </div>
                    @endforelse

                    @if(! $kikoPlacedOnPath)
                        <div class="duo-kiko-fallback-card">
                            <img
                                id="hub-kiko-sprite"
                                src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}"
                                alt="Kiko Pixel"
                                width="84"
                                height="78"
                                class="duo-path-kiko__img"
                            >
                            <p id="hub-kiko-quote" class="duo-kiko-fallback-card__text">{{ $kikoSpeech }}</p>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Mobile/Tablet Sticky Shortcut Button + Backdrop to open Misi, Tugasan & Liga without scrolling --}}
        @php
            $hasPendingRailTask = ($xpMissionPct < 100) || ($signMissionPct < 100) || ($taskCardPct < 100);
        @endphp
        <button
            type="button"
            id="btn-mobile-rail-open"
            class="duo-mobile-rail-fab"
            aria-controls="hub-rail-drawer"
            aria-expanded="false"
            aria-label="Buka panel Misi Harian, Tugasan Cikgu dan Liga"
        >
            <x-sc-icon name="trofi" :size="20" />
            <span>Misi &amp; Liga</span>
            @if($hasPendingRailTask)
                <span class="duo-mobile-rail-fab__dot" aria-hidden="true"></span>
            @endif
        </button>

        <div id="mobile-rail-backdrop" class="duo-mobile-rail-backdrop" hidden></div>

        {{-- RIGHT STICKY RAIL (Desktop: 326px sticky sidebar | Mobile <=1024px: Slide-up Bottom Sheet) --}}
        <aside id="hub-rail-drawer" class="duo-learn-rail" aria-label="Status, Misi Harian, Tugasan Cikgu dan Liga Minggu Ini">
            <div class="duo-mobile-sheet-head">
                <div class="duo-mobile-sheet-head__title">
                    <x-sc-icon name="trofi" :size="20" />
                    <span>Misi, Tugasan &amp; Liga</span>
                </div>
                <button
                    type="button"
                    id="btn-mobile-rail-close"
                    class="duo-mobile-sheet-close"
                    aria-label="Tutup panel Misi dan Liga"
                >
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            @if($activeGlobalSign && $activeGlobalCategory)
                <div class="duo-mobile-continue-wrap">
                    <a href="{{ route('learn.sign', [$activeGlobalCategory, $activeGlobalSign]) }}" class="duo-btn-emerald duo-btn-block">
                        <span>SAMBUNG: {{ mb_strtoupper($activeGlobalSign->word) }} (+10 XP)</span>
                    </a>
                </div>
            @endif
            {{-- Top-Right Bare Status Counters: Pixel Flame Streak + Yellow Lightning XP (NO hearts!) --}}
            <div class="duo-bare-stats" aria-label="Rekod semasa">
                <div class="duo-bare-stat duo-bare-stat--streak" title="Hari berturut berlatih">
                    <x-sc-icon name="streak" :size="22" />
                    <span class="duo-bare-stat__val">{{ $streakDays }}</span>
                </div>
                <div class="duo-bare-stat duo-bare-stat--xp" title="Jumlah XP dikumpul">
                    <x-sc-icon name="xp-kilat" :size="22" />
                    <span class="duo-bare-stat__val">{{ $student->stars }}</span>
                </div>
            </div>

            {{-- Card 1: Misi Harian (2 Crisp Rows matching Figma 212:361) --}}
            <section id="misi-harian" class="duo-rail-card" aria-labelledby="misi-harian-heading">
                <div class="duo-rail-card__head">
                    <h2 id="misi-harian-heading" class="duo-rail-card__title">Misi Harian</h2>
                    <a href="{{ route('learn.missions') }}" class="duo-rail-card__kicker duo-rail-card__kicker--link">HARI INI</a>
                </div>

                <ul class="duo-mission-list">
                    <li class="duo-mission-row">
                        <span class="duo-mission-tile duo-mission-tile--amber" aria-hidden="true">
                            <x-sc-icon name="xp-kilat" :size="20" />
                        </span>
                        <div class="duo-mission-row__body">
                            <div class="duo-mission-row__top">
                                <span class="duo-mission-item__name">Kumpul {{ $xpTarget }} XP</span>
                                <span class="duo-mission-item__count">{{ $xpNow }}/{{ $xpTarget }}</span>
                            </div>
                            <div class="duo-progress-track duo-progress-track--sm">
                                <div class="duo-progress-fill duo-progress-fill--amber" style="width: {{ max(6, $xpMissionPct) }}%;"></div>
                            </div>
                        </div>
                    </li>

                    <li class="duo-mission-row">
                        <span class="duo-mission-tile duo-mission-tile--sky" aria-hidden="true">
                            <x-sc-icon name="kamera-ai" :size="20" />
                        </span>
                        <div class="duo-mission-row__body">
                            <div class="duo-mission-row__top">
                                <span class="duo-mission-item__name">{{ $signTarget }} Isyarat Kamera AI</span>
                                <span class="duo-mission-item__count">{{ $signNow }}/{{ $signTarget }}</span>
                            </div>
                            <div class="duo-progress-track duo-progress-track--sm">
                                <div class="duo-progress-fill duo-progress-fill--sky" style="width: {{ max(6, $signMissionPct) }}%;"></div>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>

            {{-- Card 2: Tugasan Cikgu (Deep Sky SAMBUNG CTA matching Figma 212:361) --}}
            <section class="duo-rail-card duo-rail-card--task" aria-labelledby="tugasan-cikgu-heading">
                <div class="duo-rail-card__head">
                    <h2 id="tugasan-cikgu-heading" class="duo-rail-card__title">Tugasan {{ $taskTeacher }}</h2>
                    <x-sc-icon name="ucapan" :size="20" />
                </div>

                <div class="duo-task-progress-row">
                    <span class="duo-task-card__title">{{ $taskCardTitle }}</span>
                    <span class="duo-task-card__fraction">{{ $taskFraction }}</span>
                </div>

                <div class="duo-progress-track duo-progress-track--sm duo-progress-track--emerald-tint" aria-hidden="true">
                    <div class="duo-progress-fill duo-progress-fill--emerald" style="width: {{ max(8, min(100, $taskCardPct)) }}%;"></div>
                </div>

                <a href="{{ $taskUrl }}" class="duo-btn-sky duo-btn-block">
                    <span>{{ $taskCtaLabel }}</span>
                </a>
            </section>

            {{-- Card 3: Liga Minggu Ini (Top 3 Leaderboard matching Figma 212:361) --}}
            <section class="duo-rail-card duo-league-card" aria-labelledby="liga-minggu-heading">
                <div class="duo-rail-card__head">
                    <h2 id="liga-minggu-heading" class="duo-rail-card__title">Liga Minggu Ini</h2>
                    <a href="{{ route('learn.profile') }}" title="Lihat Liga Kelas penuh">
                        <x-sc-icon name="trofi" :size="20" />
                    </a>
                </div>

                <ol class="duo-league-list">
                    @foreach($leagueRows as $idx => $leagueStudent)
                        @php
                            $rank = $idx + 1;
                            $isMe = (int) $leagueStudent->id === (int) $student->id;
                        @endphp
                        <li class="duo-league-item {{ $isMe ? 'is-me' : '' }}">
                            <span class="duo-league-rank duo-league-rank--{{ $rank }}">{{ $rank }}</span>
                            @if($isMe)
                                <x-sc-avatar :student="$leagueStudent" :size="22" class="duo-league-avatar" />
                            @endif
                            <span class="duo-league-name">{{ $leagueStudent->name }}</span>
                            <span class="duo-league-xp">{{ $leagueStudent->stars }} XP</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const openBtn = document.getElementById('btn-mobile-rail-open');
        const closeBtn = document.getElementById('btn-mobile-rail-close');
        const drawer = document.getElementById('hub-rail-drawer');
        const backdrop = document.getElementById('mobile-rail-backdrop');
        if (!openBtn || !drawer || !backdrop) return;

        function setOpen(open) {
            drawer.classList.toggle('is-sheet-open', open);
            backdrop.hidden = !open;
            openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            document.body.style.overflow = open ? 'hidden' : '';
            if (open) {
                closeBtn?.focus();
            } else {
                openBtn.focus();
            }
        }

        openBtn.addEventListener('click', () => setOpen(!drawer.classList.contains('is-sheet-open')));
        closeBtn?.addEventListener('click', () => setOpen(false));
        backdrop.addEventListener('click', () => setOpen(false));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && drawer.classList.contains('is-sheet-open')) {
                setOpen(false);
            }
        });

        const jumpBtn = document.getElementById('btn-jump-active-path');
        if (jumpBtn) {
            jumpBtn.addEventListener('click', () => {
                const target = document.getElementById('active-sign-node');
                if (!target) return;
                const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                target.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' });
            });
        }
    })();
</script>
@endpush
@endsection
