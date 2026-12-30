@extends('layouts.app', ['title' => 'Laluan Belajar Utama - Sign Cilik'])

@section('content')
@php
    $tExercise = $teacherExercise ?? $student->teacherExercises()->first();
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

    // Load all signs & student progress in 2 lightweight queries for the winding Duolingo path
    $categoryIds = $categories->pluck('id');
    $signsByCategory = $categoryIds->isNotEmpty()
        ? \App\Models\Sign::whereIn('category_id', $categoryIds)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('category_id')
        : collect();

    $progressBySign = $student->progress()->get()->keyBy('sign_id');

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
    $signNow = min($signTarget, $totalDone);
    $signMissionPct = (int) round(($signNow / $signTarget) * 100);

    $streakDays = $streakDays ?? 0;
    $leagueRows = $leagueRows ?? collect([$student]);
@endphp

<div class="duo-learn-page">
    <div class="duo-learn-layout">
        {{-- CENTER COLUMN: Starts IMMEDIATELY with Emerald Unit 1 Banner + Winding Path (Figma 212:361) --}}
        <div class="duo-learn-main">
            <h1 class="visually-hidden">Laluan Belajar Utama Sign Cilik</h1>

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

                                            <li class="duo-winding-node" style="--stone-x: {{ $sOffset }}px;">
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
                                                                <i class="fa-solid fa-check duo-stone__icon" aria-hidden="true"></i>
                                                            @elseif($sCurrent)
                                                                <x-sc-icon name="bintang-kuiz" :size="30" />
                                                            @else
                                                                <i class="fa-solid fa-lock duo-stone__icon duo-stone__icon--muted" aria-hidden="true"></i>
                                                            @endif
                                                        </a>
                                                    </div>

                                                    <a href="{{ route('learn.sign', [$cat, $sign]) }}" class="duo-stone-label {{ $sCurrent ? 'is-current' : ($sDone ? 'is-done' : '') }}">
                                                        {{ $sign->word }}
                                                    </a>

                                                    @if($showKikoHere)
                                                        <div class="duo-path-kiko {{ $kikoSideClass }}">
                                                            <button
                                                                type="button"
                                                                id="hub-kiko-btn"
                                                                onclick="window.Kiko?.randomCheer(true)"
                                                                class="duo-path-kiko__btn"
                                                                aria-label="Dengar Suara Kiko"
                                                                title="Tekan Kiko untuk kata semangat"
                                                            >
                                                                <img
                                                                    id="hub-kiko-sprite"
                                                                    src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}"
                                                                    alt="Kiko Pixel"
                                                                    width="112"
                                                                    height="104"
                                                                    fetchpriority="high"
                                                                    class="duo-path-kiko__img"
                                                                >
                                                            </button>
                                                            <span id="hub-kiko-quote" class="visually-hidden" aria-live="polite">
                                                                {{ $sCurrent ? 'Jom cuba ' . $sign->word . '!' : $kikoSpeech }}
                                                            </span>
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

                {{-- Mobile Sticky Continue CTA matching Figma Mobile 02 (311:69) --}}
                @if($activeGlobalSign && $activeGlobalCategory)
                    <div class="duo-mobile-continue-wrap">
                        <a href="{{ route('learn.sign', [$activeGlobalCategory, $activeGlobalSign]) }}" class="duo-btn-emerald duo-btn-block">
                            <span>SAMBUNG: {{ mb_strtoupper($activeGlobalSign->word) }} (+10 XP)</span>
                        </a>
                    </div>
                @endif
            </section>
        </div>

        {{-- RIGHT STICKY RAIL (326px, Exact 3 Cards matching Figma 212:361 — NO 4th card clutter!) --}}
        <aside class="duo-learn-rail" aria-label="Status, Misi Harian, Tugasan Cikgu dan Liga Minggu Ini">
            {{-- Top-Right Bare Status Counters: Pixel Flame Streak + Yellow Lightning XP (NO hearts!) --}}
            <div class="duo-bare-stats" aria-label="Rekod semasa">
                <div class="duo-bare-stat duo-bare-stat--streak" title="Hari berturut berlatih">
                    <svg class="duo-pixel-flame" width="22" height="24" viewBox="0 0 16 18" fill="none" aria-hidden="true">
                        <rect x="7" y="1" width="2" height="2" fill="#facc15"/>
                        <rect x="6" y="3" width="4" height="2" fill="#f97316"/>
                        <rect x="4" y="5" width="8" height="3" fill="#ea580c"/>
                        <rect x="3" y="8" width="10" height="5" fill="#ea580c"/>
                        <rect x="5" y="7" width="6" height="6" fill="#f97316"/>
                        <rect x="6" y="10" width="4" height="4" fill="#fde047"/>
                        <rect x="4" y="13" width="8" height="2" fill="#c2410c"/>
                        <rect x="6" y="15" width="4" height="2" fill="#9a3412"/>
                    </svg>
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
@endsection
