@extends('layouts.app', ['title' => 'Penembak Buih Bintang - Sign Cilik'])

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/quiz-game-duo.css') }}?v={{ filemtime(public_path('css/quiz-game-duo.css')) }}">
@endpush

@section('content')
@php
    $stageEmblems = [
        'huruf' => 'media/game/stage-huruf.svg',
        'nombor' => 'media/game/stage-nombor.svg',
        'campuran' => 'media/game/stage-campuran.svg',
    ];
    $stageCtaClasses = [
        'huruf' => 'qgd-btn--emerald',
        'nombor' => 'qgd-btn--sky',
        'campuran' => 'qgd-btn--gold',
    ];
    $stageEmblemMods = [
        'huruf' => 'qgd-stage-emblem--emerald',
        'nombor' => '',
        'campuran' => 'qgd-stage-emblem--gold',
    ];
    $stageCardMods = [
        'huruf' => 'qgd-stage-card--emerald',
        'nombor' => 'qgd-stage-card--sky',
        'campuran' => 'qgd-stage-card--gold',
    ];
    $arcadeEarnedStars = (int) collect($stages)->sum('best_stars');
    $arcadeMaxStars = max(1, count($stages) * 3);
@endphp

<div class="qgd-page">
    {{-- Top Row: Permainan BIM Header + Bintang Arked, XP & 3 Nyawa Pills --}}
    <div class="qgd-topbar">
        <h1 class="qgd-page-heading">Permainan BIM</h1>

        <div class="qgd-stat-pills" aria-label="Status arked murid">
            <span class="qgd-pill qgd-pill--stars" title="Bintang arked yang telah dikumpul">
                <img
                    src="{{ asset('media/icons/star-gold-pixel.svg') }}"
                    alt=""
                    width="18"
                    height="18"
                    decoding="async"
                    class="qgd-star-img"
                >
                <span>{{ $arcadeEarnedStars }}/{{ $arcadeMaxStars }} Bintang</span>
            </span>

            <span class="qgd-pill qgd-pill--xp" title="Jumlah XP terkumpul">
                <x-sc-icon name="xp-kilat" :size="18" />
                <span>{{ $student->stars }} XP</span>
            </span>

            <span class="qgd-pill qgd-pill--lives" title="3 nyawa hati setiap pusingan arked">
                <span class="qgd-pill-hearts" aria-hidden="true">
                    @for($h = 1; $h <= 3; $h++)
                        <img
                            src="{{ asset('media/game/heart-full.svg') }}"
                            alt=""
                            width="16"
                            height="16"
                            decoding="async"
                            style="image-rendering: pixelated; display: block;"
                        >
                    @endfor
                </span>
                <span>3 Nyawa</span>
            </span>
        </div>
    </div>

    {{-- Dark Navy Penembak Buih Bintang Hero Card --}}
    <section class="qgd-arcade-hero" aria-label="Penembak Buih Bintang">
        <div class="qgd-arcade-hero__left">
            <div class="qgd-avatar-pedestal">
                <div class="qgd-avatar-stage">
                    <img
                        id="lobby-avatar-preview"
                        src="{{ asset($avatars[$selectedAvatar]['idle']) }}"
                        data-avatar-idle="{{ asset($avatars[$selectedAvatar]['idle']) }}"
                        data-avatar-side="{{ asset($avatars[$selectedAvatar]['side']) }}"
                        data-avatar-back="{{ asset($avatars[$selectedAvatar]['back']) }}"
                        alt="{{ $avatars[$selectedAvatar]['name'] }}"
                        width="62"
                        height="82"
                        decoding="async"
                        class="qgd-avatar-sprite"
                    >
                </div>
                <button
                    type="button"
                    id="btn-avatar-rotate"
                    class="qgd-rotate-btn"
                    aria-label="Pusing avatar 360 darjah"
                >
                    360&deg; Depan
                </button>
            </div>

            <div class="qgd-hero-copy">
                <h2 class="qgd-hero-title">Penembak Buih Bintang</h2>
                <p class="qgd-hero-sub">
                    Tunjuk isyarat BIM di kamera untuk letupkan 10 buih!
                </p>
            </div>
        </div>

        <div class="qgd-arcade-bubbles">
            <div class="qgd-bubble-cluster" aria-hidden="true">
                <span class="qgd-bubble-chip">A</span>
                <span class="qgd-bubble-chip qgd-bubble-chip--gold">5</span>
                <span class="qgd-bubble-chip qgd-bubble-chip--green">B</span>
            </div>

            <img
                src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}"
                alt="Kiko Pixel"
                width="84"
                height="84"
                decoding="async"
                class="qgd-hero-kiko"
            >
        </div>
    </section>

    {{-- 3 Chunky 3D Stage Cards --}}
    <section aria-labelledby="pilih-tahap-title">
        <div class="qgd-section-head">
            <h2 id="pilih-tahap-title" class="qgd-section-title">
                <x-sc-icon name="trofi" :size="28" />
                <span>Pilih Tahap</span>
            </h2>
        </div>

        <div class="qgd-stage-grid">
            @foreach($stages as $st)
                @php
                    $ctaClass = $stageCtaClasses[$st['key']] ?? 'qgd-btn--emerald';
                    $emblemMod = $stageEmblemMods[$st['key']] ?? '';
                    $cardMod = $stageCardMods[$st['key']] ?? '';
                @endphp
                <article class="qgd-stage-card {{ $cardMod }}">
                    <div class="qgd-quiz-card__top">
                        <div class="qgd-stage-emblem {{ $emblemMod }}" aria-hidden="true">
                            <img
                                src="{{ asset($stageEmblems[$st['key']] ?? 'media/game/stage-huruf.svg') }}"
                                alt=""
                                width="56"
                                height="56"
                                decoding="async"
                            >
                        </div>

                        <div class="qgd-stars-block">
                            <span class="qgd-stage-num">{{ sprintf('Tahap %02d', $loop->iteration) }}</span>
                            <div class="qgd-stars-row" aria-label="Rekod terbaik {{ $st['best_stars'] }} daripada 3 bintang">
                                @for($i = 1; $i <= 3; $i++)
                                    <img
                                        src="{{ asset($i <= $st['best_stars'] ? 'media/icons/star-gold-pixel.svg' : 'media/icons/star-empty-pixel.svg') }}"
                                        alt=""
                                        width="22"
                                        height="22"
                                        decoding="async"
                                        class="qgd-star-img"
                                    >
                                @endfor
                            </div>
                            <span class="qgd-best-score">
                                @if($st['attempt_count'] > 0)
                                    Terbaik: {{ $st['best_score'] }} XP
                                @else
                                    Belum dicuba
                                @endif
                            </span>
                        </div>
                    </div>

                    <h3 class="qgd-card-title">{{ $st['title'] }}</h3>
                    <p class="qgd-card-desc">{{ $st['subtitle'] }}</p>

                    <div class="qgd-stage-meta">
                        <span>{{ $st['pool_count'] }} isyarat</span>
                        <span>10 buih</span>
                    </div>

                    <a
                        href="{{ route('game.play', $st['key']) }}"
                        class="qgd-btn {{ $ctaClass }} qgd-btn--block qgd-btn--pixel qgd-stage-cta"
                    >
                        <x-sc-icon name="kamera-ai" :size="20" />
                        <span>Mula Main</span>
                    </a>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Cabaran Arked Mingguan Bar (Figma Game 01 · 234:3) --}}
    @php
        $weeklyBubblesDone = min(30, (int) collect($stages)->sum('attempt_count') * 10);
        $weeklyBubblesPct = (int) round(($weeklyBubblesDone / 30) * 100);
    @endphp
    <section class="qgd-weekly-arcade" aria-label="Cabaran Arked Mingguan">
        <div class="qgd-weekly-arcade__left">
            <span class="qgd-weekly-arcade__icon" aria-hidden="true">
                <x-sc-icon name="trofi" :size="28" />
            </span>
            <div>
                <h2 class="qgd-weekly-arcade__title">Cabaran Mingguan &middot; 30 Buih</h2>
                <p class="qgd-weekly-arcade__sub">
                    {{ $weeklyBubblesDone }} / 30 buih &middot; Bonus +50 XP
                </p>
            </div>
        </div>
        <div class="qgd-weekly-arcade__right">
            <div class="duo-progress-track duo-progress-track--sm" style="width: 140px;">
                <div class="duo-progress-fill duo-progress-fill--amber" style="width: {{ max(8, $weeklyBubblesPct) }}%;"></div>
            </div>
            <span class="duo-xp-chip duo-xp-chip--lg">
                <x-sc-icon name="xp-kilat" :size="15" />
                <span>+50 XP</span>
            </span>
        </div>
    </section>
</div>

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
