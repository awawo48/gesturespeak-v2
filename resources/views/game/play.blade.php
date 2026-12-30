@extends('layouts.app', ['title' => $stageMeta['title'].' - Penembak Buih Bintang - Sign Cilik'])

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/quiz-game-duo.css') }}?v={{ filemtime(public_path('css/quiz-game-duo.css')) }}">
@endpush

@section('content')
<div class="qgd-arcade-shell">
    {{-- Full-Focus Duolingo Arcade HUD (3 Nyawa Preserved) --}}
    <header class="qgd-arcade-hud" aria-label="Kawalan permainan arked">
        <div class="qgd-arcade-hud__left">
            <a href="{{ route('game.index') }}" class="qgd-close-btn" aria-label="Kembali ke lobi permainan" title="Kembali ke Lobi">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </a>
            <h1 class="qgd-arcade-hud__title">{{ $stageMeta['title'] }}</h1>
        </div>

        <div class="qgd-arcade-progress" aria-label="Kemajuan buih">
            <span id="hud-popped-count" class="qgd-arcade-count">0 / 10</span>
            <div id="hud-segments" class="qgd-arcade-segs" aria-hidden="true">
                @for($i = 0; $i < 10; $i++)
                    <span class="game-seg {{ $i === 0 ? 'is-now' : '' }}"></span>
                @endfor
            </div>
        </div>

        <div class="qgd-arcade-hud__right">
            <div id="hud-lives" class="qgd-arcade-lives" aria-label="Nyawa: 3 daripada 3">
                @for($h = 1; $h <= 3; $h++)
                    <img
                        src="{{ asset('media/game/heart-full.svg') }}"
                        alt=""
                        width="20"
                        height="20"
                        decoding="async"
                        class="qgd-arcade-heart"
                    >
                @endfor
            </div>

            <span id="hud-combo" class="qgd-arcade-readout">0x Kombo</span>

            <span class="qgd-arcade-readout qgd-arcade-readout--xp">
                <x-sc-icon name="xp-kilat" :size="18" />
                <span id="hud-score">+0 XP</span>
            </span>

            <button type="button" id="btn-pause-toggle" class="qgd-arcade-hud-btn" aria-pressed="false" hidden>
                Jeda
            </button>
            <button type="button" id="btn-sound-toggle" class="qgd-arcade-hud-btn" data-sc-sound-toggle aria-pressed="false" style="display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-volume-high" id="btn-sound-icon" data-sc-sound-icon aria-hidden="true"></i>
                <span id="btn-sound-label" data-sc-sound-label>Bunyi: Hidup</span>
            </button>
        </div>
    </header>

    {{-- Main Arcade Stage + Docked Camera Rail --}}
    <div class="arcade-stage-box">
        <canvas id="bubble-stage-canvas" aria-label="Pentas arked 8-bit Penembak Buih Bintang"></canvas>

        {{-- Mandatory Camera AI Start Overlay --}}
        <div id="game-start-overlay" class="qgd-arcade-overlay">
            <div class="qgd-arcade-start-card">
                <div class="qgd-arcade-mascot-box">
                    <img
                        src="{{ asset($avatarMeta['idle']) }}"
                        alt="{{ $avatarMeta['name'] }}"
                        width="68"
                        height="88"
                        decoding="async"
                    >
                </div>
                <h2 class="qgd-card-title" style="font-size: 1.55rem; margin-bottom: 8px;">
                    Sedia menembak bersama {{ $avatarMeta['name'] }}
                </h2>
                <p class="qgd-card-desc" style="margin-bottom: 16px;">
                    Permainan ini dikawal sepenuhnya menggunakan isyarat tangan anda di hadapan kamera. Video diproses 100% di dalam pelayar anda.
                </p>

                <p id="game-loading-note" style="font-weight: 800; color: #0369a1; margin: 0 0 12px;" hidden></p>
                <p id="game-cam-error" role="alert" style="font-weight: 800; color: #b91c1c; margin: 0 0 12px;" hidden></p>

                <button type="button" id="btn-start-game" class="qgd-btn qgd-btn--emerald qgd-btn--block qgd-btn--pixel">
                    <x-sc-icon name="kamera-ai" :size="20" />
                    <span>Buka Kamera &amp; Mula Main</span>
                </button>
            </div>
        </div>

        {{-- Centered 5-Second Reference Video Popup --}}
        <div id="pip-hint-card" class="qgd-pip-hint-modal" aria-labelledby="hint-word" hidden>
            <div class="qgd-pip-hint-box">
                <div class="qgd-pip-hint-head">
                    <strong id="hint-word" class="qgd-card-title" style="margin: 0; font-size: 1.25rem;">Sasaran</strong>
                    <div style="display: inline-flex; align-items: center; gap: 8px;">
                        <span id="hint-countdown" class="qgd-pill qgd-pill--xp" style="min-block-size: 34px; padding: 4px 10px;" aria-live="polite">5s</span>
                        <button type="button" id="btn-close-hint" class="qgd-close-btn" aria-label="Tutup pembayang">&times;</button>
                    </div>
                </div>

                <video id="hint-video" class="qgd-pip-hint-video" muted loop playsinline hidden></video>
                <img id="hint-img" src="{{ asset('media/icons/icon-kamera-ai.svg') }}" class="qgd-pip-hint-img" alt="" hidden>

                <p id="hint-instructions" class="qgd-card-desc" style="margin: 0; text-align: center;">Tiru gaya ini</p>

                <div class="qgd-hint-ctrls">
                    <button type="button" id="btn-hint-slow" class="qgd-btn qgd-btn--white" aria-pressed="false" style="min-block-size: 44px; padding: 6px 12px; font-size: 0.84rem;">
                        <i class="fa-solid fa-gauge" aria-hidden="true"></i>
                        <span>Perlahan 0.5x</span>
                    </button>
                    <button type="button" id="btn-hint-extend" class="qgd-btn qgd-btn--sky-outline" style="min-block-size: 44px; padding: 6px 12px; font-size: 0.84rem;">
                        <i class="fa-solid fa-clock" aria-hidden="true"></i>
                        <span>+5s Masa</span>
                    </button>
                </div>

                <button type="button" id="btn-swap-bubble" hidden class="qgd-btn qgd-btn--sky-outline qgd-btn--block">
                    Tukar Buih Ini
                </button>
            </div>
        </div>

        {{-- Docked Right-Side Dark Navy Camera Rail --}}
        <aside id="pip-container" class="qgd-pip-rail" aria-label="Pemidang tilik Kamera AI">
            <div class="qgd-pip-dock">
                <div class="qgd-pip-top">
                    <span class="qgd-pip-status">
                        <span class="qgd-pip-dot" aria-hidden="true"></span>
                        <span id="pip-ai-status" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Kamera Sedia</span>
                    </span>
                    <button type="button" id="btn-pip-size" class="qgd-btn qgd-btn--white" style="min-block-size: 44px; padding: 6px 12px; font-size: 0.82rem;">
                        Besarkan
                    </button>
                </div>

                <div class="qgd-pip-frame">
                    <video id="pip-webcam" autoplay muted playsinline aria-hidden="true"></video>
                    <canvas id="pip-canvas"></canvas>
                </div>

                <div class="qgd-pip-hold" aria-hidden="true">
                    <div id="pip-hold-fill"></div>
                </div>

                <div id="pip-detected-label" class="qgd-pip-detected">
                    Menunggu kamera...
                </div>

                <button type="button" id="btn-pip-hint" class="qgd-btn qgd-btn--gold qgd-btn--block qgd-btn--pixel">
                    <i class="fa-solid fa-lightbulb" aria-hidden="true"></i>
                    <span>Pembayang</span>
                </button>
            </div>
        </aside>
    </div>
</div>

{{-- Native 3-Stat Duolingo Celebration Dialog --}}
<dialog id="game-victory-dialog" class="qgd-victory-dialog" aria-labelledby="victory-title">
    <img
        src="{{ asset($avatarMeta['fire']) }}"
        alt="{{ $avatarMeta['name'] }}"
        width="74"
        height="94"
        decoding="async"
        class="qgd-victory-mascot"
    >
    <h2 id="victory-title" class="qgd-results-title" style="margin-bottom: 0;">
        Syabas, Pusingan Selesai
    </h2>
    <div id="victory-stars-row" class="qgd-results-stars" style="margin-bottom: 0;"></div>
    <p id="victory-message" class="qgd-results-sub" style="margin-bottom: 4px;"></p>

    {{-- 3-Stat Celebration Cards (SKOR AKHIR, NYAWA KEKAL, GANJARAN XP) --}}
    <div class="qgd-stat-trio" style="width: 100%; margin-bottom: 4px;">
        <div class="qgd-stat-box qgd-stat-box--sky">
            <div class="qgd-stat-box__head">SKOR AKHIR</div>
            <div class="qgd-stat-box__val">
                <span id="victory-combo">0x</span>
            </div>
        </div>
        <div class="qgd-stat-box qgd-stat-box--red">
            <div class="qgd-stat-box__head">NYAWA KEKAL</div>
            <div class="qgd-stat-box__val">
                <img src="{{ asset('media/game/heart-full.svg') }}" alt="" width="20" height="20" style="image-rendering: pixelated;">
                <span id="victory-lives">3 / 3</span>
            </div>
        </div>
        <div class="qgd-stat-box qgd-stat-box--gold">
            <div class="qgd-stat-box__head">GANJARAN XP</div>
            <div class="qgd-stat-box__val">
                <x-sc-icon name="xp-kilat" :size="20" />
                <span id="victory-score">+0 XP</span>
            </div>
        </div>
    </div>

    <div class="qgd-victory-actions">
        <a href="{{ route('game.index', ['avatar' => $selectedAvatar]) }}" class="qgd-btn qgd-btn--white qgd-btn--block qgd-btn--pixel">
            Pilih Tahap Lain
        </a>
        <a href="{{ route('game.play', ['stage' => $stage, 'avatar' => $selectedAvatar]) }}" autofocus class="qgd-btn qgd-btn--emerald qgd-btn--block qgd-btn--pixel">
            Main Lagi
        </a>
    </div>
</dialog>
@endsection

@push('scripts')
<script type="module">
    import { initBubbleGame } from "{{ asset('js/bubble-game.js') }}";

    // Sync remaining lives readout into the 3-stat victory card whenever HUD lives update
    const hudLives = document.getElementById('hud-lives');
    const victoryLives = document.getElementById('victory-lives');
    if (hudLives && victoryLives) {
        const syncLivesStat = () => {
            const label = hudLives.getAttribute('aria-label') || '';
            const match = label.match(/(\d+)\s+daripada\s+(\d+)/i);
            if (match) {
                victoryLives.textContent = `${match[1]} / ${match[2]}`;
            }
        };
        const obs = new MutationObserver(syncLivesStat);
        obs.observe(hudLives, { attributes: true, attributeFilter: ['aria-label'] });
        syncLivesStat();
    }

    initBubbleGame({
        stage: @json($stage),
        stageTitle: @json($stageMeta['title']),
        avatarName: @json($avatarMeta['name']),
        pool: @json($pool),
        datasetUrl: @json(route('ai.public_dataset')),
        submitUrl: @json(route('game.submit', $stage)),
        lobbyUrl: @json(route('game.index', ['avatar' => $selectedAvatar])),
        replayUrl: @json(route('game.play', ['stage' => $stage, 'avatar' => $selectedAvatar])),
        csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        assets: {
            avatarIdle: @json(asset($avatarMeta['idle'])),
            avatarSide: @json(asset($avatarMeta['side'])),
            avatarMove: @json(asset($avatarMeta['move'])),
            avatarBack: @json(asset($avatarMeta['back'])),
            avatarFire: @json(asset($avatarMeta['fire'])),
            starGold: @json(asset('media/icons/star-gold-pixel.svg')),
            starEmpty: @json(asset('media/icons/star-empty-pixel.svg')),
            heartFull: @json(asset('media/game/heart-full.svg')),
            heartEmpty: @json(asset('media/game/heart-empty.svg')),
            bubbleStatic: @json(asset('media/game/bubble-static.svg')),
            bubbleLocked: @json(asset('media/game/bubble-locked.svg')),
            bubbleDynamic: @json(asset('media/game/bubble-dynamic.svg')),
            starWand: @json(asset('media/game/star-wand.svg')),
            pixelCloud: @json(asset('media/game/pixel-cloud.svg')),
            birdUp: @json(asset('media/game/bird-up.svg')),
            birdDown: @json(asset('media/game/bird-down.svg')),
        },
    });
</script>
@endpush
