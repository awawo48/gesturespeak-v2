@extends('layouts.app', ['title' => $stageMeta['title'].' - Penembak Buih Bintang - Sign Cilik'])

@push('styles')
<style>
    .arcade-shell {
        display: flex;
        flex-direction: column;
        gap: var(--space-3);
    }

    .arcade-hud {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: var(--space-3);
        background: var(--primary);
        color: #ffffff;
        padding: var(--space-3) var(--space-4);
        border-radius: var(--radius-lg);
        border: 1px solid rgba(88, 202, 243, 0.25);
    }

    .arcade-hud-title {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: clamp(1.15rem, 1rem + 0.6vw, 1.45rem);
        color: #ffffff;
        margin: 0;
    }

    .arcade-progress-wrap {
        display: flex;
        align-items: center;
        gap: var(--space-2);
        flex-wrap: wrap;
    }

    .arcade-segments {
        display: inline-flex;
        gap: 4px;
    }

    .game-seg {
        width: 14px;
        height: 10px;
        border-radius: 3px;
        background: rgba(255, 255, 255, 0.22);
    }

    .game-seg.is-done {
        background: var(--pixel-green);
    }

    .game-seg.is-now {
        background: var(--accent);
    }

    .arcade-pill {
        font-family: var(--font-pixel);
        font-size: 0.95rem;
        padding: var(--space-1) var(--space-3);
        border-radius: var(--radius-sm);
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
    }

    .arcade-pill--xp {
        background: var(--accent);
        color: var(--primary-dark);
    }

    .arcade-stage-box {
        position: relative;
        border-radius: var(--radius-lg);
        overflow: hidden;
        border: 2px solid var(--primary);
        background: var(--primary-dark);
        box-shadow: var(--shadow-md);
    }

    #bubble-stage-canvas {
        display: block;
        width: 100%;
        height: calc(100dvh - 196px);
        min-height: 480px;
        max-height: 680px;
    }

    .arcade-start-overlay {
        position: absolute;
        inset: 0;
        z-index: 12;
        background: rgba(15, 34, 56, 0.88);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: var(--space-5);
        text-align: center;
    }

    .arcade-start-overlay[hidden] {
        display: none;
    }

    .arcade-start-card {
        background: var(--bg-card);
        color: var(--text-dark);
        border-radius: var(--radius-lg);
        padding: var(--space-6);
        max-width: 460px;
        width: 100%;
        box-shadow: var(--shadow-lg);
    }

    /* Layout B: Floating PiP Camera at bottom-right on desktop */
    .pip-console {
        position: absolute;
        right: var(--space-4);
        bottom: var(--space-4);
        z-index: 8;
        width: 260px;
        background: var(--primary-dark);
        color: #f8fafc;
        border: 2px solid var(--secondary-light);
        border-radius: var(--radius-md);
        padding: var(--space-2);
        box-shadow: var(--shadow-lg);
        transition: width 0.16s var(--ease-out);
    }

    .pip-console.is-expanded {
        width: 340px;
    }

    .pip-top-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: var(--space-2);
        margin-bottom: var(--space-1);
        font-family: var(--font-pixel);
        font-size: 0.88rem;
        color: var(--secondary-light);
    }

    .pip-cam-frame {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        background: #091524;
        border-radius: var(--radius-sm);
        overflow: hidden;
    }

    #pip-canvas {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .pip-hold-track {
        width: 100%;
        height: 6px;
        background: rgba(255, 255, 255, 0.16);
        border-radius: var(--radius-full);
        overflow: hidden;
        margin-top: var(--space-2);
    }

    #pip-hold-fill {
        width: 0%;
        height: 100%;
        background: var(--pixel-green);
        transition: width 0.08s linear;
    }

    .pip-bottom-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: var(--space-2);
        margin-top: var(--space-2);
    }

    .pip-ctrl-btn {
        min-block-size: 44px;
        padding-inline: var(--space-3);
        border-radius: var(--radius-sm);
        border: 1px solid rgba(88, 202, 243, 0.45);
        background: rgba(38, 176, 229, 0.16);
        color: #ffffff;
        font-family: var(--font-main);
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
    }

    .pip-hint-card {
        position: absolute;
        bottom: calc(100% + var(--space-2));
        right: 0;
        width: min(300px, 88vw);
        background: #ffffff;
        color: var(--text-dark);
        border: 2px solid var(--secondary);
        border-radius: var(--radius-md);
        padding: var(--space-3);
        box-shadow: var(--shadow-lg);
    }

    .pip-hint-card[hidden] {
        display: none;
    }

    @media (max-width: 899px) {
        #bubble-stage-canvas {
            height: 360px;
            min-height: 320px;
        }

        .pip-console,
        .pip-console.is-expanded {
            position: static;
            width: 100%;
            border-radius: 0;
            border-width: 2px 0 0 0;
        }

        .pip-cam-frame {
            max-width: 320px;
            margin-inline: auto;
        }

        .pip-hint-card {
            position: static;
            width: 100%;
            margin-bottom: var(--space-2);
        }
    }

    /* Native Modal Victory Dialog (modern-web-guidance: dialog) */
    dialog:modal {
        overscroll-behavior: contain;
    }

    dialog::backdrop {
        background: rgba(15, 34, 56, 0.72);
        overflow: hidden;
        overscroll-behavior: contain;
    }

    #game-victory-dialog {
        margin: auto;
        border: 2px solid var(--primary);
        border-radius: var(--radius-lg);
        padding: var(--space-6);
        max-width: 440px;
        width: calc(100% - 2rem);
        background: var(--bg-card);
        color: var(--text-dark);
        box-shadow: var(--shadow-lg);
    }

    #game-victory-dialog[open] {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: var(--space-3);
    }
</style>
@endpush

@section('content')
<div class="arcade-shell">
    <div class="arcade-hud">
        <div style="display: flex; align-items: center; gap: var(--space-3); min-width: 0;">
            <a href="{{ route('game.index') }}" class="btn btn-soft btn-sm" style="min-block-size: var(--touch-min); font-family: var(--font-pixel);">
                &larr; Lobi
            </a>
            <h1 class="arcade-hud-title">{{ $stageMeta['title'] }}</h1>
        </div>

        <div class="arcade-progress-wrap" aria-label="Kemajuan buih">
            <span id="hud-popped-count" style="font-family: var(--font-pixel); font-size: 1rem;">0 / 10</span>
            <div id="hud-segments" class="arcade-segments" aria-hidden="true">
                @for($i = 0; $i < 10; $i++)
                    <span class="game-seg {{ $i === 0 ? 'is-now' : '' }}"></span>
                @endfor
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: var(--space-2); flex-wrap: wrap;">
            <span id="hud-combo" class="arcade-pill">0x Kombo</span>
            <span id="hud-score" class="arcade-pill arcade-pill--xp">+0 XP</span>
            <button type="button" id="btn-sound-toggle" class="pip-ctrl-btn" aria-pressed="false">
                Bunyi: Hidup
            </button>
        </div>
    </div>

    <div class="arcade-stage-box">
        <canvas id="bubble-stage-canvas" aria-label="Pentas arked 8-bit Penembak Buih Bintang"></canvas>

        {{-- Mandatory Camera AI Start Overlay --}}
        <div id="game-start-overlay" class="arcade-start-overlay">
            <div class="arcade-start-card">
                <img
                    src="{{ asset('media/brand/mascot/kiko-pixel-camera.svg') }}"
                    alt=""
                    width="76"
                    height="76"
                    decoding="async"
                    style="margin-bottom: var(--space-3);"
                >
                <h2 style="font-family: var(--font-pixel); font-weight: 500; font-size: 1.65rem; margin-bottom: var(--space-2);">
                    Sedia Untuk Tembak Buih?
                </h2>
                <p style="font-size: 0.95rem; color: var(--text-muted); margin-bottom: var(--space-4); max-width: 44ch; margin-inline: auto;">
                    Permainan ini dikawal sepenuhnya menggunakan isyarat tangan anda di hadapan kamera. Video diproses 100% di dalam pelayar anda.
                </p>

                <p id="game-loading-note" hidden style="font-size: 0.88rem; font-weight: 700; color: var(--secondary-dark); margin-bottom: var(--space-3);"></p>
                <p id="game-cam-error" role="alert" hidden style="font-size: 0.88rem; font-weight: 700; color: var(--danger); margin-bottom: var(--space-3);"></p>

                <button type="button" id="btn-start-game" class="btn btn-accent btn-block" style="min-block-size: var(--touch-kid); font-family: var(--font-pixel); font-size: 1.1rem;">
                    <x-sc-icon name="kamera-ai" :size="22" />
                    <span>Buka Kamera &amp; Mula Main</span>
                </button>
            </div>
        </div>

        {{-- Floating Bottom-Right PiP Camera HUD --}}
        <aside id="pip-container" class="pip-console" aria-label="Pemidang tilik Kamera AI">
            <div id="pip-hint-card" class="pip-hint-card" hidden>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: var(--space-2); margin-bottom: var(--space-2);">
                    <strong id="hint-word" style="font-family: var(--font-pixel); font-size: 1.05rem; color: var(--primary);">Sasaran</strong>
                    <button type="button" id="btn-close-hint" class="btn btn-outline btn-sm" style="min-block-size: 36px; padding-inline: 10px;" aria-label="Tutup pembayang">&times;</button>
                </div>

                <video id="hint-video" muted loop playsinline hidden style="width: 100%; max-height: 130px; border-radius: var(--radius-sm); background: #000; margin-bottom: var(--space-2); object-fit: contain;"></video>
                <img id="hint-img" alt="" hidden style="display: block; max-height: 110px; width: auto; margin: 0 auto var(--space-2); object-fit: contain;">

                <p id="hint-instructions" style="font-size: 0.82rem; color: var(--text-muted); margin: 0 0 var(--space-2);"></p>

                <button type="button" id="btn-swap-bubble" hidden class="btn btn-soft btn-block btn-sm" style="min-block-size: 44px; font-family: var(--font-pixel);">
                    Tukar Buih Ini
                </button>
            </div>

            <div class="pip-top-bar">
                <span id="pip-ai-status">Kamera Sedia</span>
                <button type="button" id="btn-pip-size" class="pip-ctrl-btn" style="min-block-size: 36px; padding-inline: 8px; font-size: 0.76rem;">
                    Besarkan
                </button>
            </div>

            <div class="pip-cam-frame">
                <video id="pip-webcam" autoplay muted playsinline aria-hidden="true" style="position: absolute; inline-size: 1px; block-size: 1px; opacity: 0; pointer-events: none;"></video>
                <canvas id="pip-canvas"></canvas>
                <span class="pixel-corner pixel-corner--tl" aria-hidden="true"></span>
                <span class="pixel-corner pixel-corner--tr" aria-hidden="true"></span>
                <span class="pixel-corner pixel-corner--bl" aria-hidden="true"></span>
                <span class="pixel-corner pixel-corner--br" aria-hidden="true"></span>
            </div>

            <div class="pip-hold-track" aria-hidden="true">
                <div id="pip-hold-fill"></div>
            </div>

            <div class="pip-bottom-row">
                <span id="pip-detected-label" style="font-size: 0.78rem; font-weight: 700; color: #e2e8f0; min-width: 0;">
                    Menunggu kamera...
                </span>
                <button type="button" id="btn-pip-hint" class="pip-ctrl-btn">
                    ? Pembayang
                </button>
            </div>
        </aside>
    </div>
</div>

<dialog id="game-victory-dialog" aria-labelledby="victory-title">
    <img src="{{ asset('media/brand/mascot/kiko-pixel-trophy.svg') }}" alt="" width="84" height="84" decoding="async">
    <h1 id="victory-title" style="font-family: var(--font-pixel); font-weight: 500; font-size: 1.85rem; margin: 0;">
        Syabas, Pusingan Selesai!
    </h1>
    <div id="victory-stars-row" style="display: flex; gap: var(--space-2); justify-content: center;"></div>
    <p id="victory-message" style="font-size: 0.98rem; color: var(--text-muted); margin: 0;"></p>

    <div style="display: flex; gap: var(--space-4); justify-content: center; width: 100%; background: #f8fafc; padding: var(--space-3); border-radius: var(--radius-md); border: 1px solid var(--border-light);">
        <div>
            <div style="font-size: 0.78rem; color: var(--text-muted); font-weight: 700;">Jumlah Skor</div>
            <div id="victory-score" style="font-family: var(--font-pixel); font-size: 1.35rem; color: var(--primary);">+0 XP</div>
        </div>
        <div>
            <div style="font-size: 0.78rem; color: var(--text-muted); font-weight: 700;">Kombo Tertinggi</div>
            <div id="victory-combo" style="font-family: var(--font-pixel); font-size: 1.35rem; color: var(--secondary-dark);">0x</div>
        </div>
    </div>

    <div style="display: grid; gap: var(--space-2); width: 100%; margin-top: var(--space-2);">
        <a href="{{ route('game.play', $stage) }}" autofocus class="btn btn-accent btn-block" style="min-block-size: var(--touch-kid); font-family: var(--font-pixel); font-size: 1.08rem;">
            Main Lagi
        </a>
        <a href="{{ route('game.index') }}" class="btn btn-outline btn-block" style="min-block-size: var(--touch-min); font-family: var(--font-pixel);">
            Pilih Tahap Lain
        </a>
    </div>
</dialog>
@endsection

@push('scripts')
<script type="module">
    import { initBubbleGame } from "{{ asset('js/bubble-game.js') }}";

    initBubbleGame({
        stage: @json($stage),
        stageTitle: @json($stageMeta['title']),
        pool: @json($pool),
        datasetUrl: @json(route('ai.public_dataset')),
        submitUrl: @json(route('game.submit', $stage)),
        lobbyUrl: @json(route('game.index')),
        replayUrl: @json(route('game.play', $stage)),
        csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        assets: {
            kikoHappy: @json(asset('media/brand/mascot/kiko-pixel-happy.svg')),
            kikoCelebrate: @json(asset('media/brand/mascot/kiko-pixel-celebrate.svg')),
            kikoTrophy: @json(asset('media/brand/mascot/kiko-pixel-trophy.svg')),
            starGold: @json(asset('media/icons/star-gold-pixel.svg')),
            starEmpty: @json(asset('media/icons/star-empty-pixel.svg')),
        },
    });
</script>
@endpush
