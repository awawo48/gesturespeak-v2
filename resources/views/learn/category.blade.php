@extends('layouts.app', ['title' => 'Buku Panduan Unit: '.$category->name.' - Sign Cilik'])

@section('content')
@php
    $totalCount = $signs->count();
    $remainingCount = max(0, $totalCount - $doneCount);
    $allDone = $totalCount > 0 && $remainingCount === 0;

    $currentIdx = $signs->search(fn ($s) => ! $s->is_done);
    if ($currentIdx === false) {
        $currentIdx = 0;
    }
    $activeSign = $signs->get($currentIdx);
    $activeStepNum = $currentIdx + 1;

    $unitNumber = $category->sort_order ?: 1;
    $teacherName = $student->teacherReviewer->name ?? 'Cikgu';
    $unitXpReward = max(35, $totalCount * 10);
    $streakDays = (int) ($streakDays ?? 0);
@endphp

<div class="duo-guide-page">
    <div class="duo-guide-layout">
        {{-- MAIN LEFT COLUMN: Topbar + Emerald Unit Banner + Senarai Isyarat Utama + Tip Kiko (Figma 214:2) --}}
        <div class="duo-guide-main">
            <div class="duo-guide-topbar">
                <a href="{{ route('learn.hub') }}" class="duo-guide-back">
                    <span aria-hidden="true">&lsaquo;</span>
                    <span>Kembali ke Laluan Belajar</span>
                </a>
                <span class="duo-guide-level-pill">TAHAP ASAS &middot; BIM</span>
            </div>

            {{-- Emerald Unit Banner with Crisp White Icon Tile on Right (Figma 214:2) --}}
            <section class="duo-guide-banner" aria-label="Buku Panduan Unit {{ $category->name }}">
                <div class="duo-guide-banner__row">
                    <div class="duo-guide-banner__copy">
                        <p class="duo-guide-banner__eyebrow">BUKU PANDUAN UNIT</p>
                        <h1 class="duo-guide-banner__title">Unit {{ $unitNumber }} &middot; {{ $category->name }}</h1>
                        <p class="duo-guide-banner__sub">
                            {{ $totalCount }} Isyarat &middot; {{ $category->description ?: $category->name_en }}
                        </p>
                    </div>

                    <span class="duo-guide-banner__icon" aria-hidden="true">
                        <x-sc-category-icon :category="$category" :size="44" />
                    </span>
                </div>
            </section>

            {{-- Vertical Stack of Sign Guidebook Cards --}}
            <section class="duo-guide-list-section" aria-label="Senarai Isyarat Utama">
                <div class="duo-guide-list-head">
                    <h2 class="duo-guide-list-head__title">Senarai Isyarat Utama</h2>
                    <span class="duo-guide-done-badge">
                        &#10003; {{ $doneCount }} / {{ $totalCount }} Dikuasai
                    </span>
                </div>

                <ol class="duo-guide-sign-list">
                    @foreach($signs as $idx => $sign)
                        @php
                            $isDone = (bool) $sign->is_done;
                            $isCurrent = ! $allDone && $idx === $currentIdx;
                            $practiceCount = (int) ($sign->user_progress->practice_count ?? 0);
                            $signUrl = route('learn.sign', [$category, $sign]);
                            $tipText = $sign->instructions ?: 'Perhatikan bentuk jari dalam video panduan, kemudian cuba di depan Kamera AI.';
                            $thumbImg = ($sign->image && file_exists(public_path($sign->image))) ? asset($sign->image) : null;
                            $thumbVid = (! $thumbImg && $sign->video && file_exists(public_path($sign->video))) ? asset($sign->video) : null;
                        @endphp

                        <li class="duo-guide-sign-card {{ $isCurrent ? 'is-current' : ($isDone ? 'is-done' : '') }}">
                            <a href="{{ $signUrl }}" class="duo-guide-sign-thumb" aria-label="Lihat isyarat {{ $sign->word }}" title="Buka panduan isyarat {{ $sign->word }}">
                                @if($thumbImg)
                                    <img src="{{ $thumbImg }}" alt="Isyarat {{ $sign->word }}" class="duo-guide-sign-thumb__img" loading="lazy">
                                @elseif($thumbVid)
                                    <video src="{{ $thumbVid }}#t=0.5" muted playsinline preload="metadata" class="duo-guide-sign-thumb__video" aria-hidden="true"></video>
                                    <span class="duo-guide-sign-thumb__play" aria-hidden="true"><i class="fa-solid fa-play"></i></span>
                                @else
                                    <x-sc-category-icon :category="$category" :size="30" />
                                @endif
                            </a>

                            <div class="duo-guide-sign-body">
                                <a href="{{ $signUrl }}" class="duo-guide-sign-word">{{ $sign->word }}</a>
                                <p class="duo-guide-sign-tip">
                                    {{ $sign->meaning_en ?? $sign->word }} &middot; {{ $tipText }}
                                </p>
                            </div>

                            <div class="duo-guide-sign-action">
                                <button
                                    type="button"
                                    class="duo-guide-audio-btn"
                                    onclick="speakGuideWord('{{ addslashes($sign->word) }}', true)"
                                    aria-label="Dengar sebutan {{ $sign->word }}"
                                    title="Pilihan audio: Dengar sebutan Bahasa Melayu"
                                >
                                    <x-sc-icon name="suara-bm" :size="20" />
                                </button>
                                @if($isDone)
                                    <a href="{{ $signUrl }}" class="duo-guide-pill duo-guide-pill--done">
                                        <span>&#10003; Dikuasai</span>
                                    </a>
                                @else
                                    <a href="{{ $signUrl }}" class="duo-guide-pill duo-guide-pill--progress">
                                        <span>&bull; {{ $practiceCount > 0 ? min(2, $practiceCount) . ' / 3 Latihan' : 'Mula Latihan' }}</span>
                                    </a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>

                {{-- Tip Kiko Warm Yellow Bar (Figma 214:2) --}}
                <div class="duo-guide-kiko-tip" role="note">
                    <img
                        src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}"
                        alt="Kiko Pixel"
                        width="32"
                        height="30"
                        class="duo-guide-kiko-tip__img"
                    >
                    <p class="duo-guide-kiko-tip__text">
                        <strong>Tip Kiko:</strong> Lihat bentuk jari pada gambar atau video isyarat, kemudian cuba di Kamera AI!
                    </p>
                </div>
            </section>
        </div>

        {{-- RIGHT STICKY RAIL (320px): Bare Stats + Mula Latihan Unit + Nota Pantas BIM (Figma 214:2) --}}
        <aside class="duo-guide-rail" aria-label="Mula latihan unit dan nota pantas">
            {{-- Top-Right Bare Status Counters: Flame Streak + Yellow Lightning XP (NO hearts!) --}}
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

            {{-- Card 1: Mula Latihan Unit (Figma 214:2) --}}
            @if($activeSign)
                <section class="duo-rail-card duo-guide-start-card" aria-labelledby="mula-latihan-heading">
                    <div class="duo-guide-kiko-row">
                        <button
                            type="button"
                            onclick="const q = document.getElementById('hub-kiko-quote'); if (q) { q.hidden = false; q.classList.remove('is-popping'); void q.offsetWidth; q.classList.add('is-popping'); } window.Kiko?.say('Jom mula latihan isyarat {{ addslashes($activeSign->word) }} bersama Kiko!', 'happy', { autoSpeak: true, openBubble: false })"
                            class="duo-guide-kiko-tile"
                            aria-label="Tekan Kiko untuk kata semangat"
                        >
                            <img
                                src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}"
                                alt="Kiko Pixel"
                                width="50"
                                height="46"
                                class="duo-guide-kiko-img"
                            >
                        </button>
                        <div class="duo-guide-kiko-meta">
                            <h2 id="mula-latihan-heading" class="duo-guide-start-title">Mula Latihan Unit</h2>
                            <p class="duo-guide-start-word">Unit {{ $unitNumber }} &middot; {{ $category->name }}</p>
                        </div>
                    </div>
                    <p id="hub-kiko-quote" class="duo-guide-kiko-bubble" role="status" aria-live="polite" hidden>
                        Jom mula latihan isyarat {{ $activeSign->word }} bersama Kiko!
                    </p>

                    <div class="duo-guide-mastery-box">
                        <div class="duo-guide-mastery-row">
                            <span>Penguasaan Unit</span>
                            <strong class="duo-guide-mastery-pct">{{ $percent }}% ({{ $doneCount }}/{{ $totalCount }})</strong>
                        </div>
                        <div class="duo-progress-track duo-progress-track--sm">
                            <div class="duo-progress-fill duo-progress-fill--emerald" style="width: {{ max(4, min(100, (int) $percent)) }}%;"></div>
                        </div>
                    </div>

                    <div class="duo-guide-reward-strip">
                        <span class="duo-guide-reward-item">
                            <x-sc-icon name="xp-kilat" :size="16" />
                            <span>+{{ $unitXpReward }} XP</span>
                        </span>
                        <span class="duo-guide-reward-item duo-guide-reward-item--star">
                            <x-sc-icon name="bintang-kuiz" :size="16" />
                            <span>1 Bintang Emas</span>
                        </span>
                    </div>

                    <a href="{{ route('learn.sign', [$category, $activeSign]) }}" class="duo-btn-emerald duo-btn-block">
                        <span>MULA LATIHAN UNIT</span>
                    </a>

                    <a href="{{ route('quiz.play', $category) }}" class="duo-btn-white duo-btn-block">
                        <x-sc-icon name="kamera-ai" :size="18" />
                        <span>Uji dengan Kamera AI</span>
                    </a>
                </section>
            @endif

            {{-- Card 2: Nota Pantas BIM / Nota Cikgu (Figma 214:2) --}}
            <section class="duo-rail-card duo-guide-note-card" aria-labelledby="nota-pantas-heading">
                <h2 id="nota-pantas-heading" class="duo-rail-card__title">
                    @if($student->teacher_note)
                        Nota {{ $teacherName }}
                    @else
                        Nota Pantas BIM
                    @endif
                </h2>

                @if($student->teacher_note)
                    <p class="duo-guide-note-quote">&ldquo;{{ $student->teacher_note }}&rdquo;</p>
                @endif

                <ol class="duo-guide-numbered-tips">
                    <li>
                        <span class="duo-tip-num" aria-hidden="true">1</span>
                        <span>Ekspresi muka dan senyuman menjadikan isyarat lebih mudah difahami.</span>
                    </li>
                    <li>
                        <span class="duo-tip-num" aria-hidden="true">2</span>
                        <span>Lakukan gerakan pada kelajuan sederhana di hadapan dada supaya kamera mengecam tepat.</span>
                    </li>
                </ol>
            </section>
        </aside>
    </div>
</div>

@push('scripts')
<script>
    function speakGuideWord(text, manual = false) {
        if (!manual && window.SignCilikAudio?.isMuted()) return;
        if (window.Kiko && typeof window.Kiko.speak === 'function') {
            window.Kiko.speak(text, { manual });
            return;
        }
        if (!('speechSynthesis' in window)) return;
        window.speechSynthesis.cancel();
        const utter = new SpeechSynthesisUtterance(text);
        utter.lang = 'ms-MY';
        utter.rate = 0.92;
        utter.pitch = 1.0;
        window.speechSynthesis.speak(utter);
    }
</script>
@endpush
@endsection
