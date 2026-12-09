@extends('layouts.app', ['title' => 'Modul: '.$category->name.' - Sign Cilik'])

@section('content')
@php
    $totalCount = $signs->count();
    $remainingCount = max(0, $totalCount - $doneCount);
    $allDone = $totalCount > 0 && $remainingCount === 0;

    // Identify the active step (first unmastered sign, or first sign if all mastered)
    $currentIdx = $signs->search(fn ($s) => ! $s->is_done);
    if ($currentIdx === false) {
        $currentIdx = 0;
    }
    $activeSign = $signs->get($currentIdx);
    $activeStepNum = $currentIdx + 1;

    // Gentle winding S-curve offsets (px) matching Figma 1:3575 rhythm
    $curveOffsets = [0, 88, 0, -88, 0, 88];
    $unitNumber = $category->sort_order ?: 1;
    $teacherName = $student->teacherReviewer->name ?? 'Cikgu';
@endphp

<div class="cat-path-shell">
    {{-- Consistent Portal Murid Navigation --}}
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

    {{-- Top Back Link (Figma 1:3580) --}}
    <div class="cat-back-row">
        <a href="{{ route('learn.hub') }}" class="cat-back-link">
            &larr; Kembali ke Pusat Belajar
        </a>
    </div>

    <div class="cat-split-layout">
        {{-- LEFT COLUMN: Hero Banner + Winding GBA Overworld Path --}}
        <div class="cat-main-col">
            {{-- 1. CATEGORY HERO BANNER (Figma 1:3587) --}}
            <section class="category-hero-banner" aria-label="Ringkasan modul {{ $category->name }}">
                <span class="cat-rivet cat-rivet--tl" aria-hidden="true"></span>
                <span class="cat-rivet cat-rivet--tr" aria-hidden="true"></span>
                <span class="cat-rivet cat-rivet--bl" aria-hidden="true"></span>
                <span class="cat-rivet cat-rivet--br" aria-hidden="true"></span>

                <div class="category-hero-row">
                    <span class="category-hero-icon" aria-hidden="true">
                        <x-sc-category-icon :category="$category" :size="52" />
                    </span>

                    <div class="category-hero-copy">
                        <p class="category-hero-eyebrow">
                            Unit {{ $unitNumber }} &middot; {{ $totalCount }} isyarat {{ mb_strtolower($category->name) }}
                        </p>
                        <h1 class="category-hero-title">{{ $category->name }}</h1>
                        <p class="category-hero-sub">
                            {{ $doneCount }} daripada {{ $totalCount }} isyarat dikuasai ({{ $percent }}%) &middot; Laluan langkah demi langkah
                        </p>

                        <div
                            class="category-hero-track"
                            role="progressbar"
                            aria-valuenow="{{ $percent }}"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-label="Kemajuan modul {{ $category->name }}"
                        >
                            <div class="category-hero-fill" style="width: {{ max(0, min(100, (int) $percent)) }}%;"></div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 2. WINDING GBA OVERWORLD STEP-BY-STEP PATH (Figma 1:3599..1:3731) --}}
            <section class="cat-overworld-stage" aria-label="Laluan isyarat dalam modul {{ $category->name }}">
                {{-- VectorCraft GBA Scenery Accents --}}
                <img
                    src="{{ asset('media/brand/path-pixel-cloud.svg') }}"
                    alt=""
                    aria-hidden="true"
                    width="96"
                    height="44"
                    class="cat-scenery cat-scenery--cloud-l"
                >
                <img
                    src="{{ asset('media/brand/path-pixel-cloud.svg') }}"
                    alt=""
                    aria-hidden="true"
                    width="76"
                    height="36"
                    class="cat-scenery cat-scenery--cloud-r"
                >
                <img
                    src="{{ asset('media/brand/overworld-bush.svg') }}"
                    alt=""
                    aria-hidden="true"
                    width="64"
                    height="32"
                    class="cat-scenery cat-scenery--bush-tl"
                >
                <img
                    src="{{ asset('media/brand/overworld-bush.svg') }}"
                    alt=""
                    aria-hidden="true"
                    width="64"
                    height="32"
                    class="cat-scenery cat-scenery--bush-rm"
                >

                <ol class="cat-path-list">
                    @foreach($signs as $idx => $sign)
                        @php
                            $stepNum = $idx + 1;
                            $isDone = (bool) $sign->is_done;
                            $isCurrent = ! $allDone && $idx === $currentIdx;
                            $isLocked = ! $isDone && ! $isCurrent;
                            $offsetPx = $curveOffsets[$idx % count($curveOffsets)];
                            $nextOffsetPx = $curveOffsets[($idx + 1) % count($curveOffsets)];
                            $dotTone = $isDone ? 'done' : ($isCurrent ? 'active' : 'locked');
                            $bestRaw = $sign->user_progress->best_confidence ?? null;
                            $bestPct = ($bestRaw && (float) $bestRaw > 0)
                                ? (int) round($bestRaw > 1 ? $bestRaw : $bestRaw * 100)
                                : null;
                            $signUrl = route('learn.sign', [$category, $sign]);
                            $modeLabel = $sign->is_static ? 'Mod Statik (Kamera AI)' : 'Mod Dinamik (Video & AI)';
                            $tipText = $sign->instructions ?: 'Perhatikan bentuk jari dalam video demo, kemudian cuba di depan Kamera AI dengan senyuman.';
                        @endphp

                        <li
                            class="cat-path-item {{ $isCurrent ? 'is-current' : ($isDone ? 'is-done' : 'is-locked') }}"
                            style="--node-x: {{ $offsetPx }}px;"
                        >
                            {{-- Animated Kiko Pixel Mascot + Speech Bubble beside the active step (Figma 1:3638-1:3640) --}}
                            @if($isCurrent)
                                <div class="cat-path-kiko">
                                    <div class="cat-kiko-bubble" id="hub-kiko-quote" aria-live="polite">
                                        Jom cuba {{ $sign->word }}
                                    </div>
                                    <button
                                        type="button"
                                        id="hub-kiko-btn"
                                        onclick="window.Kiko?.say('Jom cuba isyarat {{ addslashes($sign->word) }} bersama Kiko!', 'happy', { autoSpeak: true, openBubble: false })"
                                        class="cat-kiko-btn"
                                        aria-label="Tekan Kiko untuk dengar panduan"
                                        title="Tekan Kiko"
                                    >
                                        <img
                                            id="hub-kiko-sprite"
                                            src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}"
                                            alt="Kiko Pixel"
                                            width="112"
                                            height="104"
                                            class="cat-kiko-sprite"
                                        >
                                    </button>
                                </div>
                            @endif

                            {{-- Node Medallion Cluster --}}
                            <div class="cat-node-anchor">
                                {{-- Start Flag beside Node 1 (Figma 1:3710) --}}
                                @if($idx === 0)
                                    <img
                                        src="{{ asset('media/brand/path-pixel-flag-start.svg') }}"
                                        alt=""
                                        aria-hidden="true"
                                        width="32"
                                        height="42"
                                        class="cat-start-flag"
                                    >
                                @endif

                                {{-- Floating "Mula" Badge + Pixel Sparkles above Current Node (Figma 1:3634, 1:3730-1:3731) --}}
                                @if($isCurrent)
                                    <div class="cat-mula-wrap" aria-hidden="true">
                                        <img src="{{ asset('media/brand/path-pixel-sparkle.svg') }}" alt="" width="22" height="22" class="cat-sparkle">
                                        <span class="cat-mula-badge">Mula</span>
                                        <img src="{{ asset('media/brand/path-pixel-sparkle.svg') }}" alt="" width="18" height="18" class="cat-sparkle">
                                    </div>
                                @endif

                                <a
                                    href="{{ $signUrl }}"
                                    class="cat-node-circle {{ $isCurrent ? 'cat-node-circle--current' : ($isDone ? 'cat-node-circle--done' : 'cat-node-circle--locked') }}"
                                    data-step-card
                                    data-step-num="{{ $stepNum }}"
                                    data-step-total="{{ $totalCount }}"
                                    data-word="{{ $sign->word }}"
                                    data-meaning="{{ $sign->meaning_en ?? $sign->word }}"
                                    data-mode="{{ $modeLabel }}"
                                    data-tip="{{ $tipText }}"
                                    data-has-video="{{ $sign->video ? '1' : '0' }}"
                                    data-url="{{ $signUrl }}"
                                    data-state="{{ $isDone ? 'done' : ($isCurrent ? 'current' : 'upcoming') }}"
                                    aria-label="Langkah {{ $stepNum }}: {{ $sign->word }}"
                                >
                                    @if($isDone)
                                        <span class="cat-shine cat-shine--a" aria-hidden="true"></span>
                                        <span class="cat-shine cat-shine--b" aria-hidden="true"></span>
                                        <span class="cat-node-check" aria-hidden="true">&#10003;</span>
                                    @elseif($isCurrent)
                                        <span class="cat-shine cat-shine--a cat-shine--gold" aria-hidden="true"></span>
                                        <span class="cat-shine cat-shine--b cat-shine--gold" aria-hidden="true"></span>
                                        <x-sc-icon name="bintang-kuiz" :size="44" />
                                    @else
                                        <img
                                            src="{{ asset('media/brand/path-pixel-lock.svg') }}"
                                            alt=""
                                            aria-hidden="true"
                                            width="32"
                                            height="36"
                                            class="cat-node-lock-img"
                                        >
                                    @endif
                                </a>

                                {{-- Right-side Step Title & Status Copy --}}
                                <div class="cat-node-meta">
                                    <a
                                        href="{{ $signUrl }}"
                                        class="cat-node-title {{ $isCurrent ? 'cat-node-title--current' : ($isLocked ? 'cat-node-title--locked' : '') }}"
                                    >
                                        {{ $stepNum }}. {{ $sign->word }}
                                    </a>
                                    <p class="cat-node-status {{ $isCurrent ? 'cat-node-status--current' : ($isDone ? 'cat-node-status--done' : 'cat-node-status--locked') }}">
                                        @if($isDone)
                                            &#10003; Dikuasai @if($bestPct !== null)&middot; {{ $bestPct }}% @endif&middot; Tekan untuk ulang kaji
                                        @elseif($isCurrent)
                                            Langkah semasa &middot; +10 XP menanti
                                        @else
                                            Terkunci &middot; Siapkan langkah {{ $activeStepNum }} dahulu
                                        @endif
                                    </p>
                                </div>
                            </div>

                            {{-- 3 Pixel Stepping-Stone Connector Dots to Next Node --}}
                            @php
                                $mid1 = round($offsetPx + ($nextOffsetPx - $offsetPx) * 0.25);
                                $mid2 = round($offsetPx + ($nextOffsetPx - $offsetPx) * 0.5);
                                $mid3 = round($offsetPx + ($nextOffsetPx - $offsetPx) * 0.75);
                                // Dot color leading into current step is sky-blue; after done is green; else slate
                                $connectorTone = ($idx + 1 === $currentIdx && ! $allDone)
                                    ? 'sky'
                                    : ($isDone ? 'green' : 'slate');
                            @endphp
                            <div class="cat-step-dots cat-step-dots--{{ $connectorTone }}" aria-hidden="true">
                                <span style="--dot-x: {{ $mid1 }}px;"></span>
                                <span style="--dot-x: {{ $mid2 }}px;"></span>
                                <span style="--dot-x: {{ $mid3 }}px;"></span>
                            </div>
                        </li>
                    @endforeach

                    {{-- Final Node: Piala Kuiz Modul (Figma 1:3656-1:3659) --}}
                    @php
                        $trophyOffset = $curveOffsets[$totalCount % count($curveOffsets)];
                    @endphp
                    <li class="cat-path-item cat-path-item--trophy" style="--node-x: {{ $trophyOffset }}px;">
                        <div class="cat-node-anchor">
                            <img
                                src="{{ asset('media/brand/path-pixel-flag-finish.svg') }}"
                                alt=""
                                aria-hidden="true"
                                width="32"
                                height="36"
                                class="cat-finish-flag"
                            >

                            <a
                                href="{{ route('quiz.play', $category) }}"
                                class="cat-trophy-pedestal {{ $allDone ? 'is-unlocked' : '' }}"
                                aria-label="Piala Kuiz Modul {{ $category->name }}"
                            >
                                <x-sc-icon name="trofi" :size="48" class="cat-trophy-icon" />
                            </a>

                            <div class="cat-node-meta">
                                <a href="{{ route('quiz.play', $category) }}" class="cat-node-title cat-node-title--trophy {{ $allDone ? 'is-unlocked' : '' }}">
                                    Piala Kuiz Modul
                                </a>
                                <p class="cat-node-status {{ $allDone ? 'cat-node-status--done' : 'cat-node-status--locked' }}">
                                    @if($allDone)
                                        Kuiz dibuka! Rebut +50 XP &amp; lencana bintang emas
                                    @else
                                        Siapkan semua {{ $totalCount }} isyarat untuk buka &middot; +50 XP
                                    @endif
                                </p>
                            </div>
                        </div>
                    </li>
                </ol>
            </section>
        </div>

        {{-- RIGHT STICKY SIDEBAR (Figma 1:3660, 1:3674, 1:3683 — 432px wide) --}}
        <aside class="cat-sidebar" aria-label="Maklumat langkah aktif dan ganjaran modul">
            {{-- Card 1: Active Sign Focus Card --}}
            @if($activeSign)
                <section class="cat-side-card cat-side-card--active" id="cat-active-card">
                    <p class="cat-side-eyebrow" id="side-step-eyebrow">
                        LANGKAH {{ $activeStepNum }} DARIPADA {{ $totalCount }}
                    </p>
                    <h2 class="cat-side-word" id="side-step-word">{{ $activeSign->word }}</h2>
                    <p class="cat-side-sub" id="side-step-sub">
                        {{ $activeSign->meaning_en ?? $activeSign->word }} &middot; {{ $activeSign->is_static ? 'Mod Statik (Kamera AI)' : 'Mod Dinamik (Video & AI)' }}
                    </p>

                    <div class="cat-side-pills">
                        <span class="cat-pill cat-pill--xp">
                            <x-sc-icon name="xp-kilat" :size="16" />
                            <span>+10 XP</span>
                        </span>
                        <span class="cat-pill cat-pill--cam">Kamera AI</span>
                        <span
                            class="cat-pill cat-pill--video"
                            id="side-pill-video"
                            @if(!$activeSign->video) style="display: none;" @endif
                        >Video</span>
                    </div>

                    <div class="cat-tip-box">
                        <p class="cat-tip-box__label">Tip Kiko:</p>
                        <p class="cat-tip-box__text" id="side-step-tip">
                            {{ $activeSign->instructions ?: 'Perhatikan bentuk jari dalam video demo, kemudian cuba di depan Kamera AI dengan senyuman.' }}
                        </p>
                    </div>

                    <a href="{{ route('learn.sign', [$category, $activeSign]) }}" class="cat-side-cta" id="side-step-cta">
                        <span id="side-step-cta-label">{{ $allDone ? 'Ulang kaji sekarang' : 'Berlatih sekarang' }} &rarr;</span>
                    </a>
                </section>
            @endif

            {{-- Card 2: Peti Ganjaran Modul --}}
            <section class="cat-side-card cat-side-card--reward">
                <div class="cat-reward-head">
                    <x-sc-icon name="trofi" :size="36" />
                    <div>
                        <h2 class="cat-reward-title">Peti Ganjaran Modul</h2>
                        <p class="cat-reward-sub">{{ $doneCount }} daripada {{ $totalCount }} langkah selesai</p>
                    </div>
                </div>

                <div class="cat-reward-track" aria-hidden="true">
                    <div class="cat-reward-fill" style="width: {{ max(0, min(100, (int) $percent)) }}%;"></div>
                </div>

                <p class="cat-reward-copy">
                    @if($remainingCount > 0)
                        Lagi {{ $remainingCount }} isyarat untuk buka Kuiz Modul dan rebut +50 XP serta lencana bintang emas
                    @else
                        Tahniah! Semua {{ $totalCount }} isyarat telah dikuasai. Rebut +50 XP dan lencana bintang emas sekarang.
                    @endif
                </p>

                @if($allDone)
                    <a href="{{ route('quiz.play', $category) }}" class="cat-reward-btn cat-reward-btn--open">
                        Mula Kuiz Modul &rarr;
                    </a>
                @else
                    <a href="{{ route('quiz.play', $category) }}" class="cat-reward-btn cat-reward-btn--locked">
                        Kuiz Modul (Terkunci &middot; {{ $doneCount }}/{{ $totalCount }})
                    </a>
                @endif
            </section>

            {{-- Card 3: Nota Cikgu --}}
            <section class="cat-side-card cat-side-card--note">
                @if($student->teacher_note)
                    <p class="cat-note-kicker">Nota {{ $teacherName }}</p>
                    <p class="cat-note-quote">&ldquo;{{ $student->teacher_note }}&rdquo;</p>
                    <p class="cat-note-footer">Guru Disahkan &middot; Sign Cilik BIM</p>
                @else
                    <p class="cat-note-kicker">Nota Pembelajaran {{ $category->name }}</p>
                    <p class="cat-note-quote">&ldquo;Ikut laluan langkah demi langkah dan tunjukkan isyarat di depan Kamera AI dengan jelas untuk kumpul +10 XP setiap isyarat.&rdquo;</p>
                    <p class="cat-note-footer">Sign Cilik &middot; Laluan BIM Mesra Murid</p>
                @endif
            </section>
        </aside>
    </div>
</div>

<script>
    (function () {
        const cards = document.querySelectorAll('[data-step-card]');
        const eyebrow = document.getElementById('side-step-eyebrow');
        const wordEl = document.getElementById('side-step-word');
        const subEl = document.getElementById('side-step-sub');
        const tipEl = document.getElementById('side-step-tip');
        const videoPill = document.getElementById('side-pill-video');
        const ctaEl = document.getElementById('side-step-cta');
        const ctaLabel = document.getElementById('side-step-cta-label');

        if (!cards.length || !wordEl || !ctaEl) return;

        function previewNode(el) {
            eyebrow.textContent = `LANGKAH ${el.dataset.stepNum} DARIPADA ${el.dataset.stepTotal}`;
            wordEl.textContent = el.dataset.word || '';
            subEl.textContent = `${el.dataset.meaning || ''} · ${el.dataset.mode || ''}`;
            tipEl.textContent = el.dataset.tip || '';
            if (videoPill) {
                videoPill.style.display = el.dataset.hasVideo === '1' ? 'inline-flex' : 'none';
            }
            ctaEl.setAttribute('href', el.dataset.url || '#');
            if (ctaLabel) {
                ctaLabel.textContent = el.dataset.state === 'done'
                    ? 'Ulang kaji sekarang →'
                    : 'Berlatih sekarang →';
            }
        }

        cards.forEach(node => {
            node.addEventListener('mouseenter', () => previewNode(node));
            node.addEventListener('focus', () => previewNode(node));
        });
    })();
</script>
@endsection
