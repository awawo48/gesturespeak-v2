@extends('layouts.app', ['title' => 'Penembak Buih Bintang - Sign Cilik'])

@push('styles')
<style>
    .game-lobby-nav {
        margin-bottom: var(--space-4);
    }

    .game-lobby-back {
        min-block-size: var(--touch-min);
    }

    /* Warm sunlit sky-meadow 8-bit storybook hero */
    .game-lobby-hero {
        position: relative;
        overflow: hidden;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: var(--space-5);
        flex-wrap: wrap;
        background: linear-gradient(180deg, #e8f7fe 0%, #f0f9ff 72%, #e6f6e9 72%, #d8f0dc 100%);
        color: #16324f;
        border-radius: 10px;
        padding: var(--space-6);
        margin-bottom: var(--space-6);
        border: 3px solid #16324f;
        box-shadow: 0 5px 0 #16324f;
    }

    .game-cabinet-tick {
        position: absolute;
        width: 12px;
        height: 12px;
        pointer-events: none;
        border-color: rgba(22, 50, 79, 0.28);
        border-style: solid;
        border-width: 0;
    }

    .game-cabinet-tick--tl {
        top: 12px;
        left: 12px;
        border-top-width: 2px;
        border-left-width: 2px;
    }

    .game-cabinet-tick--tr {
        top: 12px;
        right: 12px;
        border-top-width: 2px;
        border-right-width: 2px;
    }

    .game-cabinet-tick--bl {
        bottom: 12px;
        left: 12px;
        border-bottom-width: 2px;
        border-left-width: 2px;
    }

    .game-cabinet-tick--br {
        bottom: 12px;
        right: 12px;
        border-bottom-width: 2px;
        border-right-width: 2px;
    }

    .game-lobby-hero-main {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: var(--space-5);
        flex: 1 1 320px;
        min-width: 0;
    }

    .game-lobby-pedestal {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
        padding: 12px 14px 10px;
        background: #fffcf7;
        border: 2px solid #16324f;
        border-radius: 16px;
        box-shadow: 0 4px 0 rgba(22, 50, 79, 0.16);
    }

    .game-lobby-pedestal-stage {
        position: relative;
        display: flex;
        align-items: flex-end;
        justify-content: center;
        width: 82px;
        height: 94px;
        padding-bottom: 4px;
        border-radius: 10px;
        background: linear-gradient(180deg, #e8f7fe 0%, #f4fbff 74%, #c9eccb 74%, #b3e2b7 100%);
        border: 1.5px solid rgba(22, 50, 79, 0.16);
    }

    .game-lobby-mascot {
        display: block;
        flex-shrink: 0;
        width: 66px;
        height: 88px;
        object-fit: contain;
        image-rendering: pixelated;
    }

    .game-lobby-rotate-btn {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: 0.78rem;
        line-height: 1.1;
        padding: 6px 12px;
        min-block-size: 44px;
        border-radius: 999px;
        border: 2px solid #16324f;
        background: #ffe942;
        color: #16324f;
        box-shadow: 0 2px 0 #16324f;
        cursor: pointer;
        transition: transform 120ms var(--ease-out), background-color 120ms var(--ease-out);
    }

    @media (hover: hover) and (pointer: fine) {
        .game-lobby-rotate-btn:hover {
            background: #fff176;
            transform: translateY(-1px);
        }
    }

    .game-lobby-rotate-btn:active {
        transform: translateY(1px);
        box-shadow: 0 1px 0 #16324f;
    }

    .game-lobby-copy {
        min-width: 0;
    }

    .game-lobby-kicker {
        display: inline-block;
        font-family: var(--font-pixel);
        font-weight: 400;
        font-size: 0.9rem;
        line-height: 1.2;
        color: #0369a1;
        background: #e0f2fe;
        border: 2px solid #7dd3fc;
        border-radius: 6px;
        padding: 4px 12px;
        margin-bottom: var(--space-2);
    }

    .game-lobby-title {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: clamp(1.75rem, 1.35rem + 1.4vw, 2.5rem);
        color: #16324f;
        line-height: 1.15;
        margin: 0 0 var(--space-2);
    }

    .game-lobby-lead {
        font-family: var(--font-main);
        font-weight: 400;
        font-size: 0.975rem;
        line-height: 1.55;
        color: #2f4b66;
        max-width: 54ch;
        margin: 0;
    }

    .game-lobby-stars {
        position: relative;
        z-index: 1;
        display: inline-flex;
        align-items: center;
        gap: var(--space-3);
        min-block-size: var(--touch-kid);
        padding: var(--space-3) var(--space-4);
        background: #fffcf7;
        border: 2px solid #16324f;
        border-radius: 14px;
        box-shadow: 0 3px 0 #16324f;
        flex-shrink: 0;
    }

    .game-lobby-stars-icon {
        width: 26px;
        height: 26px;
        flex-shrink: 0;
        image-rendering: pixelated;
    }

    .game-lobby-stars-meta {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }

    .game-lobby-stars-label {
        font-family: var(--font-main);
        font-weight: 600;
        font-size: 0.78rem;
        line-height: 1.2;
        color: #486581;
    }

    .game-lobby-stars-count {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: 1.25rem;
        line-height: 1.15;
        color: #16324f;
        font-variant-numeric: tabular-nums;
    }

    /* Section header */
    .game-stage-header {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        flex-wrap: wrap;
        gap: var(--space-2) var(--space-4);
        margin-bottom: var(--space-4);
    }

    .game-stage-section-title {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: clamp(1.35rem, 1.15rem + 0.75vw, 1.75rem);
        color: var(--primary);
        line-height: 1.2;
        margin: 0;
    }

    .game-stage-section-meta {
        font-family: var(--font-main);
        font-weight: 600;
        font-size: 0.875rem;
        color: var(--text-muted);
        font-variant-numeric: tabular-nums;
    }

    /* 3-stage storybook cartridge grid */
    .game-stage-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: var(--space-5);
    }

    .game-stage-card {
        min-width: 0;
        display: flex;
        flex-direction: column;
        background: #ffffff;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        padding: var(--space-5);
        box-shadow: 0 4px 0 #e2e8f0;
        transition: border-color 160ms var(--ease-out), transform 160ms var(--ease-out), box-shadow 160ms var(--ease-out);
    }

    @media (hover: hover) and (pointer: fine) {
        .game-stage-card:hover {
            border-color: #0369a1;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 rgba(3, 105, 161, 0.22);
        }
    }

    .game-stage-card-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: var(--space-4);
        margin-bottom: var(--space-4);
    }

    .game-stage-emblem {
        width: 72px;
        height: 72px;
        padding: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #e8f7fe;
        border: 2px solid rgba(22, 50, 79, 0.18);
        border-radius: 14px;
        flex-shrink: 0;
    }

    .game-stage-emblem-img {
        width: 64px;
        height: 64px;
        display: block;
        object-fit: contain;
        image-rendering: pixelated;
    }

    .game-stage-record {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: var(--space-1);
        min-width: 0;
        text-align: right;
    }

    .game-stage-index {
        font-family: var(--font-pixel);
        font-weight: 400;
        font-size: 0.9rem;
        line-height: 1.2;
        color: #0369a1;
        font-variant-numeric: tabular-nums;
    }

    .game-star-row {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .game-star-icon {
        width: 20px;
        height: 20px;
        display: block;
        image-rendering: pixelated;
    }

    .game-stage-score {
        font-family: var(--font-main);
        font-weight: 400;
        font-size: 0.825rem;
        line-height: 1.3;
        color: var(--text-muted);
        font-variant-numeric: tabular-nums;
    }

    .game-stage-score-val {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: 0.92rem;
        color: #92400e;
        font-variant-numeric: tabular-nums;
    }

    .game-stage-heading {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: clamp(1.3rem, 1.15rem + 0.5vw, 1.5rem);
        color: var(--primary);
        line-height: 1.2;
        margin: 0 0 var(--space-2);
    }

    .game-stage-desc {
        font-family: var(--font-main);
        font-weight: 400;
        font-size: 0.94rem;
        line-height: 1.55;
        color: var(--text-muted);
        max-width: 50ch;
        margin: 0 0 var(--space-4);
    }

    .game-stage-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: var(--space-2);
        padding-top: var(--space-3);
        margin-top: auto;
        margin-bottom: var(--space-4);
        border-top: 1px dashed rgba(22, 50, 79, 0.16);
        font-family: var(--font-main);
        font-weight: 600;
        font-size: 0.84rem;
        color: var(--text-muted);
        font-variant-numeric: tabular-nums;
    }

    .game-cta-btn {
        font-family: var(--font-pixel);
        font-weight: 500;
        min-block-size: var(--touch-kid);
        font-size: 1.05rem;
        border-radius: 12px;
        background: #15803d;
        color: #ffffff;
        border: 2px solid #14532d;
        box-shadow: 0 4px 0 #14532d;
    }

    @media (hover: hover) and (pointer: fine) {
        .game-cta-btn:hover {
            background: #166534;
            color: #ffffff;
        }
    }

    @media (max-width: 860px) {
        .game-stage-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 560px) {
        .game-lobby-hero {
            padding: var(--space-5);
        }

        .game-lobby-hero-main {
            flex-direction: column;
            align-items: flex-start;
        }

        .game-lobby-stars {
            width: 100%;
            justify-content: flex-start;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .game-lobby-rotate-btn,
        .game-stage-card {
            transition: none;
        }
    }
</style>
@endpush

@section('content')
@php
    $stageEmblems = [
        'huruf' => 'media/game/stage-huruf.svg',
        'nombor' => 'media/game/stage-nombor.svg',
        'campuran' => 'media/game/stage-campuran.svg',
    ];
@endphp

{{-- Consistent Portal Murid Navigation --}}
<nav class="student-portal-nav" aria-label="Navigasi Portal Murid">
    <a href="{{ route('learn.hub') }}" class="student-portal-nav__link">
        <x-sc-icon name="abjad-nombor" :size="18" />
        <span>Belajar</span>
    </a>
    <a href="{{ route('quiz.index') }}" class="student-portal-nav__link">
        <x-sc-icon name="bintang-kuiz" :size="18" />
        <span>Kuiz</span>
    </a>
    <a href="{{ route('game.index') }}" class="student-portal-nav__link is-active" aria-current="page">
        <x-sc-icon name="permainan" :size="18" />
        <span>Permainan</span>
    </a>
    <a href="{{ route('learn.hub') }}#profil-murid" class="student-portal-nav__link">
        <x-sc-icon name="pelajar" :size="18" />
        <span>Profil</span>
    </a>
</nav>

<div class="game-lobby-nav">
    <a href="{{ route('learn.hub') }}" class="btn btn-outline game-lobby-back">
        <span>&larr; Kembali ke Pusat Pembelajaran</span>
    </a>
</div>

<section class="game-lobby-hero">
    <span class="game-cabinet-tick game-cabinet-tick--tl" aria-hidden="true"></span>
    <span class="game-cabinet-tick game-cabinet-tick--tr" aria-hidden="true"></span>
    <span class="game-cabinet-tick game-cabinet-tick--bl" aria-hidden="true"></span>
    <span class="game-cabinet-tick game-cabinet-tick--br" aria-hidden="true"></span>

    <div class="game-lobby-hero-main">
        <div class="game-lobby-pedestal">
            <div class="game-lobby-pedestal-stage">
                <img
                    id="lobby-avatar-preview"
                    src="{{ asset($avatars[$selectedAvatar]['idle']) }}"
                    data-avatar-idle="{{ asset($avatars[$selectedAvatar]['idle']) }}"
                    data-avatar-side="{{ asset($avatars[$selectedAvatar]['side']) }}"
                    data-avatar-back="{{ asset($avatars[$selectedAvatar]['back']) }}"
                    alt="{{ $avatars[$selectedAvatar]['name'] }}"
                    width="66"
                    height="88"
                    decoding="async"
                    class="game-lobby-mascot"
                >
            </div>
            <button
                type="button"
                id="btn-avatar-rotate"
                class="game-lobby-rotate-btn"
                aria-label="Pusing avatar 360 darjah"
            >
                360&deg; Depan
            </button>
        </div>
        <div class="game-lobby-copy">
            <div class="game-lobby-kicker">Arked Kamera AI &middot; Sign Cilik</div>
            <h1 class="game-lobby-title">Penembak Buih Bintang</h1>
            <p class="game-lobby-lead">
                Tunjukkan isyarat tangan BIM di hadapan kamera untuk meletupkan 10 buih di langit. Anda ada 3 nyawa hati, jangan biar buih jatuh ke rumput.
            </p>
        </div>
    </div>

    <div class="game-lobby-stars">
        <img
            src="{{ asset('media/icons/star-gold-pixel.svg') }}"
            alt=""
            width="24"
            height="24"
            decoding="async"
            class="game-lobby-stars-icon"
        >
        <div class="game-lobby-stars-meta">
            <span class="game-lobby-stars-label">Bintang terkumpul</span>
            <span class="game-lobby-stars-count">{{ $student->stars }} Bintang</span>
        </div>
    </div>
</section>

<section aria-labelledby="pilih-tahap-title">
    <div class="game-stage-header">
        <h2 id="pilih-tahap-title" class="game-stage-section-title">Pilih Tahap Permainan</h2>
        <span class="game-stage-section-meta">Kamera AI &middot; 10 buih sepusingan</span>
    </div>

    <div class="game-stage-grid">
        @foreach($stages as $st)
            <article class="game-stage-card">
                <div class="game-stage-card-top">
                    <div class="game-stage-emblem" aria-hidden="true">
                        <img
                            src="{{ asset($stageEmblems[$st['key']] ?? 'media/game/stage-huruf.svg') }}"
                            alt=""
                            width="64"
                            height="64"
                            decoding="async"
                            class="game-stage-emblem-img"
                        >
                    </div>

                    <div class="game-stage-record">
                        <span class="game-stage-index">{{ sprintf('Tahap %02d', $loop->iteration) }}</span>
                        <div class="game-star-row" aria-label="Rekod terbaik {{ $st['best_stars'] }} daripada 3 bintang">
                            @for($i = 1; $i <= 3; $i++)
                                <img
                                    src="{{ asset($i <= $st['best_stars'] ? 'media/icons/star-gold-pixel.svg' : 'media/icons/star-empty-pixel.svg') }}"
                                    alt=""
                                    width="20"
                                    height="20"
                                    decoding="async"
                                    class="game-star-icon"
                                >
                            @endfor
                        </div>
                        <div class="game-stage-score">
                            @if($st['attempt_count'] > 0)
                                Skor terbaik <span class="game-stage-score-val"><x-sc-icon name="xp-kilat" :size="14" />{{ $st['best_score'] }} XP</span>
                            @else
                                Belum dicuba
                            @endif
                        </div>
                    </div>
                </div>

                <h3 class="game-stage-heading">{{ $st['title'] }}</h3>
                <p class="game-stage-desc">{{ $st['subtitle'] }}</p>

                <div class="game-stage-meta">
                    <span>{{ $st['pool_count'] }} isyarat AI aktif</span>
                    <span>10 buih</span>
                </div>

                <a
                    href="{{ route('game.play', $st['key']) }}"
                    class="btn btn-accent btn-block game-cta-btn"
                >
                    <x-sc-icon name="kamera-ai" :size="20" />
                    <span>Main {{ $st['title'] }}</span>
                </a>
            </article>
        @endforeach
    </div>
</section>

@push('scripts')
<script>
    (() => {
        const preview = document.getElementById('lobby-avatar-preview');
        const rotateBtn = document.getElementById('btn-avatar-rotate');
        if (!preview || !rotateBtn) return;

        const angles = [
            { key: 'avatarIdle', label: '360° Depan', flip: false },
            { key: 'avatarSide', label: '360° Kanan', flip: false },
            { key: 'avatarBack', label: '360° Belakang', flip: false },
            { key: 'avatarSide', label: '360° Kiri', flip: true },
        ];
        let angleIdx = 0;

        rotateBtn.addEventListener('click', () => {
            angleIdx = (angleIdx + 1) % angles.length;
            const view = angles[angleIdx];
            preview.src = preview.dataset[view.key] || preview.dataset.avatarIdle;
            preview.style.transform = view.flip ? 'scaleX(-1)' : '';
            rotateBtn.textContent = view.label;
        });
    })();
</script>
@endpush
@endsection
