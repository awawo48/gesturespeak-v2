@extends('layouts.app', ['title' => 'Sign Cilik - Pembelajaran Bahasa Isyarat Interaktif'])

@section('content')
@php
    $previewAvatars = [
        ['key' => 'adam', 'name' => 'Adam', 'bg' => '#e0f2fe', 'src' => 'media/avatars/avatar-adam-normal.svg'],
        ['key' => 'aisyah', 'name' => 'Aisyah', 'bg' => '#fce7f3', 'src' => 'media/avatars/avatar-aisyah-normal.svg'],
        ['key' => 'mei', 'name' => 'Mei', 'bg' => '#fee2e2', 'src' => 'media/avatars/avatar-mei-normal.svg'],
        ['key' => 'kavya', 'name' => 'Kavya', 'bg' => '#fef3c7', 'src' => 'media/avatars/avatar-kavya-normal.svg'],
        ['key' => 'elvin', 'name' => 'Elvin', 'bg' => '#dcfce7', 'src' => 'media/avatars/avatar-elvin.svg'],
        ['key' => 'elena', 'name' => 'Elena', 'bg' => '#f3e8ff', 'src' => 'media/avatars/avatar-elena.svg'],
    ];
    $quizTargetUrl = Auth::guard('student')->check() ? route('quiz.index') : route('student.login');
@endphp

{{-- 1. SPACE SPLASH BANNER (FIGMA 1:4522 — VECTORCRAFT BACKDROP + 3D PIXEL TYPE + KIKO PIXEL) --}}
<section class="space-hero-banner" aria-label="Selamat Datang ke Sign Cilik">
    <img
        src="{{ asset('media/brand/space-hero-backdrop.svg') }}?v={{ filemtime(public_path('media/brand/space-hero-backdrop.svg')) }}"
        alt=""
        aria-hidden="true"
        width="1440"
        height="456"
        fetchpriority="high"
        class="space-hero-backdrop-img"
    >
    <div class="space-hero-inner">
        <p class="space-hero-eyebrow" aria-hidden="true">Selamat Datang ke</p>
        <div class="space-hero-brand" aria-hidden="true">
            @foreach(['S','I','G','N',' ','C','I','L','I','K'] as $i => $ch)
                @if($ch === ' ')
                    <span class="space-hero-space">&nbsp;</span>
                @else
                    <span class="space-hero-char" style="--char-i: {{ $i }};">{{ $ch }}</span>
                @endif
            @endforeach
        </div>
        <div class="space-hero-mascot-wrap">
            <img
                src="{{ asset('media/brand/mascot/kiko-pixel-celebrate.svg') }}"
                alt="Maskot Kiko Pixel Sign Cilik"
                width="142"
                height="126"
                decoding="async"
                class="space-hero-mascot"
            >
        </div>
    </div>
</section>

{{-- 2. HERO SPLIT SECTION (FIGMA 1:4536 + 1:4642..1:4665) --}}
<section class="home-hero-split" aria-labelledby="home-hero-heading">
    <div class="home-hero-left">
        <div class="home-hero-pill">BIM &middot; Mesra Kanak-Kanak</div>

        <h1 id="home-hero-heading" class="home-hero-title">
            <span class="home-hero-title-main">Belajar Bahasa Isyarat sambil bermain bersama</span>
            <span class="home-hero-title-kiko">
                <span class="home-hero-kiko-word">Kiko</span>
                <img
                    src="{{ asset('media/brand/signcilik-icon.svg') }}"
                    alt=""
                    aria-hidden="true"
                    width="51"
                    height="51"
                    decoding="async"
                    class="home-hero-kiko-badge"
                >
            </span>
        </h1>

        <div class="hero-cta-row">
            @if(Auth::guard('student')->check())
                <a href="{{ route('learn.hub') }}" class="btn-duo-emerald">
                    Teruskan Belajar ({{ Auth::guard('student')->user()->name }})
                </a>
                <a href="{{ route('quiz.index') }}" class="btn-figma-white">
                    Buka Kuiz Bintang
                </a>
            @elseif($adultUser = Auth::guard('web')->user())
                <a href="{{ route($adultUser->homeRoute()) }}" class="btn-duo-emerald">
                    Buka Dashboard ({{ $adultUser->name }})
                </a>
                <a href="{{ route('student.login') }}" class="btn-figma-white">
                    Masuk Kod + PIN
                </a>
            @else
                <a href="{{ route('student.login') }}" class="btn-duo-emerald">
                    Mula Belajar Percuma
                </a>
                <a href="#modul" class="btn-figma-white">
                    Cuba Kamera AI
                </a>
            @endif
        </div>

        {{-- Pilih Avatar Comel (6 Pastel 58x58 Pixel Tiles) --}}
        <div class="home-avatar-picker" x-data="{ chosen: 'adam' }">
            <div class="home-avatar-picker__label">Pilih avatar comel</div>
            <div class="home-avatar-grid" role="group" aria-label="Pilih avatar comel">
                @foreach($previewAvatars as $av)
                    <button
                        type="button"
                        class="home-avatar-tile"
                        style="--avatar-bg: {{ $av['bg'] }};"
                        :class="{ 'is-selected': chosen === '{{ $av['key'] }}' }"
                        @click="chosen = '{{ $av['key'] }}'"
                        :aria-pressed="chosen === '{{ $av['key'] }}' ? 'true' : 'false'"
                        aria-label="Pilih avatar {{ $av['name'] }}"
                        title="{{ $av['name'] }}"
                    >
                        <img
                            src="{{ asset($av['src']) }}"
                            alt=""
                            aria-hidden="true"
                            width="44"
                            height="48"
                            decoding="async"
                        >
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Right: Dark Navy GBA AI Camera Console (Figma 1:4536) --}}
    <div class="home-ai-console" aria-label="Pratonton Sign Cilik AI Kamera BIM">
        <div class="home-ai-console__bar">
            <div class="home-ai-console__bar-left">
                <span class="home-ai-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                <span class="home-ai-console__title">Sign Cilik AI &middot; Kamera BIM</span>
            </div>
            <span class="home-ai-console__badge">Kamera Lancar</span>
        </div>

        <div class="home-ai-console__viewport">
            <div class="home-ai-console__hud-row">
                <span class="home-ai-target-pill">Sasaran: &ldquo;TERIMA KASIH&rdquo;</span>
                <span class="home-ai-xp-pill">
                    <img
                        src="{{ asset('media/icons/star-gold-pixel.svg') }}"
                        alt=""
                        aria-hidden="true"
                        width="20"
                        height="20"
                        class="sc-icon"
                    >
                    <span>Syabas +10 XP</span>
                </span>
            </div>

            <div class="home-ai-scan-box" aria-hidden="true">
                <img
                    src="{{ asset('media/icons/icon-kamera-ai.svg') }}"
                    alt=""
                    width="110"
                    height="110"
                    decoding="async"
                    class="home-ai-cam-icon"
                >
            </div>

            <p class="home-ai-privacy-note">
                Kamera kekal di peranti anda &middot; Video tidak dirakam atau dihantar
            </p>
        </div>

        <div class="home-ai-console__feedback">
            <img
                src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}"
                alt=""
                aria-hidden="true"
                width="74"
                height="68"
                decoding="async"
                class="home-ai-kiko-img"
            >
            <div class="home-ai-feedback-body">
                <div class="home-ai-feedback-top">
                    <span class="home-ai-feedback-msg">Tepat sekali Isyarat &ldquo;Terima Kasih&rdquo; dikesan</span>
                    <div class="home-ai-feedback-right">
                        <button type="button" id="btn-hero-speak" class="home-ai-speak-btn" aria-label="Dengar sebutan Bahasa Melayu Terima Kasih" title="Dengar sebutan BM">
                            <x-sc-icon name="suara-bm" :size="16" />
                        </button>
                        <span class="home-ai-pct">96%</span>
                    </div>
                </div>
                <div class="home-ai-confidence-track" role="progressbar" aria-valuenow="96" aria-valuemin="0" aria-valuemax="100" aria-label="Ketepatan pengecaman isyarat 96 peratus">
                    <div class="home-ai-confidence-fill" style="width: 96%;"></div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 3. PETA DUNIA BIM — OVERWORLD MAP CARD (FIGMA 1:4557) --}}
<section id="modul" class="overworld-map-card" aria-labelledby="overworld-heading">
    <div class="overworld-map-head">
        <div>
            <h2 id="overworld-heading" class="overworld-map-title">Teroka Dunia Isyarat Malaysia</h2>
            <p class="overworld-map-sub">
                {{ $categories->count() }} modul BIM disusun langkah demi langkah &mdash; belajar isyarat, main Penembak Buih Bintang &amp; uji diri melalui kuiz kamera AI.
            </p>
        </div>
        <span class="overworld-map-pill">{{ $categories->count() }} Modul &middot; {{ $signCount }} Isyarat</span>
    </div>

    {{-- Pixel Clouds & Bushes (VectorCraft Assets) --}}
    <img src="{{ asset('media/game/pixel-cloud.svg') }}" alt="" aria-hidden="true" width="76" height="24" loading="lazy" class="overworld-decor overworld-decor--cloud-l">
    <img src="{{ asset('media/game/pixel-cloud.svg') }}" alt="" aria-hidden="true" width="84" height="26" loading="lazy" class="overworld-decor overworld-decor--cloud-r">
    <img src="{{ asset('media/brand/overworld-bush.svg') }}?v={{ filemtime(public_path('media/brand/overworld-bush.svg')) }}" alt="" aria-hidden="true" width="56" height="28" loading="lazy" class="overworld-decor overworld-decor--bush-l">
    <img src="{{ asset('media/brand/overworld-bush.svg') }}?v={{ filemtime(public_path('media/brand/overworld-bush.svg')) }}" alt="" aria-hidden="true" width="56" height="28" loading="lazy" class="overworld-decor overworld-decor--bush-r">

    <div class="overworld-path">
        @foreach($categories as $category)
            @php
                $idx = $loop->iteration;
                $targetUrl = Auth::guard('student')->check()
                    ? route('learn.category', $category)
                    : route('student.login');
                $stateClass = $idx <= 2
                    ? 'overworld-node--done'
                    : ($idx === 3 ? 'overworld-node--active' : 'overworld-node--next');
                $waveClass = $idx % 2 === 1 ? 'overworld-node--low' : 'overworld-node--high';
            @endphp
            <a href="{{ $targetUrl }}" class="overworld-node {{ $stateClass }} {{ $waveClass }}">
                @if($idx === 3)
                    <span class="overworld-node__pill">Sambung</span>
                @endif
                <span class="overworld-node__circle">
                    <x-sc-category-icon :category="$category" :size="40" />
                </span>
                <span class="overworld-node__name">{{ $idx }}. {{ $category->name }}</span>
                <span class="overworld-node__meta">
                    {{ $category->signs_count }} isyarat{{ $idx === 3 ? ' · Aktif' : '' }}
                </span>
            </a>
        @endforeach

        <a href="{{ $quizTargetUrl }}" class="overworld-node overworld-node--trophy overworld-node--high">
            <span class="overworld-node__circle overworld-node__circle--trophy">
                <x-sc-icon name="trofi" :size="40" />
            </span>
            <span class="overworld-node__name">Piala Kuiz</span>
            <span class="overworld-node__meta">Cabaran Akhir</span>
        </a>
    </div>
</section>

{{-- 4. ASYMMETRIC 2-COLUMN ROLE CARDS (FIGMA 1:4627, 1:4634, 1:4638) --}}
<section id="peranan" class="home-roles-section" aria-label="Pilih peranan pengguna Sign Cilik">
    <div class="home-roles-asymmetric">
        {{-- Left: Large Dark Navy Student Card --}}
        <article class="role-card-student">
            <div class="role-card-student__content">
                <div class="role-card-student__kicker">Untuk Murid (5&ndash;12 Tahun)</div>
                <h2 class="role-card-student__heading">
                    <span class="visually-hidden">Saya Murid &mdash; </span>Main, tiru isyarat &amp; kumpul bintang
                </h2>
                <p class="role-card-student__lead">
                    Tersilap pun tidak mengapa &mdash; main Penembak Buih Bintang dengan kamera AI, kumpul bintang XP &amp; cabar 4 mod kuiz bersama Kiko.
                </p>
                <a href="{{ route('student.login') }}" class="role-card-student__cta">
                    Log Masuk Murid &rarr;
                </a>
            </div>
            <img
                src="{{ asset('media/brand/mascot/kiko-pixel-celebrate.svg') }}"
                alt=""
                aria-hidden="true"
                width="164"
                height="150"
                loading="lazy"
                class="role-card-student__mascot"
            >
        </article>

        {{-- Right: 2 Stacked Crisp White Adult Cards (Single-destination links) --}}
        <div class="role-stack-right">
            <span class="visually-hidden">Portal Ibu Bapa &amp; Guru</span>
            <span class="visually-hidden">Ibu Bapa & Guru</span>

            <a href="{{ route('login') }}" class="role-card-adult-link">
                <article class="role-card-adult">
                    <x-sc-icon name="ibu-bapa" :size="52" class="role-card-adult__icon" />
                    <div class="role-card-adult__text">
                        <h2>Ibu Bapa</h2>
                        <p>Daftar anak (dipautkan guru secara automatik), pantau kemajuan BIM &amp; permainan arked, serta semak pesanan guru.</p>
                    </div>
                </article>
            </a>

            <a href="{{ route('register') }}" class="role-card-adult-link">
                <article class="role-card-adult">
                    <x-sc-icon name="guru" :size="52" class="role-card-adult__icon" />
                    <div class="role-card-adult__text">
                        <h2>Guru</h2>
                        <p>Terima agihan murid seimbang automatik, bina latihan khas pilihan &amp; kamera AI, dan semak laporan prestasi kelas.</p>
                    </div>
                </article>
            </a>
        </div>
    </div>
</section>

@push('scripts')
<script>
    (() => {
        const speakBtn = document.getElementById('btn-hero-speak');
        if (!speakBtn) return;

        const ttsUrl = @json(route('tts.speak', ['text' => 'Terima kasih']));
        const heroAudio = new Audio();
        heroAudio.preload = 'none';

        function fallbackSpeak() {
            if (!('speechSynthesis' in window)) return;
            window.speechSynthesis.cancel();
            const utter = new SpeechSynthesisUtterance('Terima kasih');
            utter.lang = 'ms-MY';
            utter.rate = 0.92;
            window.speechSynthesis.speak(utter);
        }

        speakBtn.addEventListener('click', () => {
            try { heroAudio.pause(); } catch {}
            heroAudio.onerror = fallbackSpeak;
            heroAudio.src = ttsUrl;
            const playPromise = heroAudio.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(err => {
                    if (err && err.name === 'AbortError') return;
                    fallbackSpeak();
                });
            }
        });
    })();
</script>
@endpush
@endsection
