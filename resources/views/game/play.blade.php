@extends('layouts.app', ['title' => $stageMeta['title'].' - Penembak Buih Bintang - Sign Cilik'])

@push('styles')
<style>
    .arcade-shell {
        display: flex;
        flex-direction: column;
        gap: var(--space-3);
    }

    /* Cozy 8-Bit Storybook HUD Bar */
    .arcade-hud {
        position: relative;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: var(--space-3);
        background: #fffcf7;
        color: #16324f;
        padding: var(--space-3) var(--space-4);
        border-radius: var(--radius-lg);
        border: 2px solid #16324f;
        box-shadow: 0 4px 0 #16324f, inset 0 3px 0 #e0f2fe;
    }

    .arcade-hud-left,
    .arcade-hud-right {
        display: flex;
        align-items: center;
        gap: var(--space-2);
        min-width: 0;
        flex-wrap: wrap;
    }

    .arcade-hud-left {
        gap: var(--space-3);
    }

    .arcade-back-btn {
        min-block-size: 44px;
        padding-inline: var(--space-3);
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: 0.95rem;
        border-radius: 10px;
        background: #fef9ef;
        color: #16324f;
        border: 2px solid #16324f;
        box-shadow: 0 3px 0 #16324f;
        display: inline-flex;
        align-items: center;
        gap: var(--space-1);
        transition: background-color 140ms var(--ease-out), transform 120ms var(--ease-out), box-shadow 120ms var(--ease-out);
    }

    .arcade-hud-title {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: clamp(1.1rem, 1rem + 0.5vw, 1.4rem);
        line-height: 1.2;
        color: #16324f;
        margin: 0;
    }

    /* 10-Pip Stepped Star Energy Gauge */
    .arcade-progress-wrap {
        display: flex;
        align-items: center;
        gap: var(--space-2);
        flex-wrap: wrap;
        padding: 6px 10px;
        background: #fef9ef;
        border: 2px solid #16324f;
        border-radius: 12px;
    }

    .arcade-progress-count {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: 0.98rem;
        font-variant-numeric: tabular-nums;
        color: #0369a1;
        min-inline-size: 52px;
    }

    .arcade-segments {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 5px;
        background: #e0f2fe;
        border: 2px solid #16324f;
        border-radius: 8px;
    }

    .game-seg {
        width: 12px;
        height: 12px;
        border-radius: 3px;
        background: #fffcf7;
        border: 1px solid rgba(22, 50, 79, 0.35);
    }

    .game-seg.is-done {
        background: #22c55e;
        border-color: #16324f;
        box-shadow: inset 0 2px 0 rgba(255, 255, 255, 0.45);
    }

    .game-seg.is-now {
        background: #ffe942;
        border-color: #16324f;
        box-shadow: inset 0 2px 0 rgba(255, 255, 255, 0.65);
    }

    .arcade-lives {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        min-block-size: 44px;
        padding: 6px 10px;
        background: #fef9ef;
        border: 2px solid #16324f;
        border-radius: 10px;
    }

    .arcade-heart-icon {
        display: block;
        width: 20px;
        height: 20px;
        image-rendering: pixelated;
    }

    .arcade-readout {
        display: inline-flex;
        align-items: center;
        min-block-size: 44px;
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: 0.94rem;
        font-variant-numeric: tabular-nums;
        padding: 6px 12px;
        border-radius: 10px;
        background: #e0f2fe;
        border: 2px solid #16324f;
        color: #16324f;
        line-height: 1.1;
    }

    .arcade-readout--xp {
        gap: 6px;
        background: #fef9c3;
        border-color: #92400e;
        color: #92400e;
    }

    .arcade-hud-btn {
        min-block-size: 44px;
        padding-inline: 14px;
        border-radius: 10px;
        border: 2px solid #16324f;
        background: #e0f2fe;
        color: #16324f;
        box-shadow: 0 3px 0 #16324f;
        font-family: var(--font-pixel);
        font-size: 0.9rem;
        font-weight: 500;
        cursor: pointer;
        flex-shrink: 0;
        transition: background-color 140ms var(--ease-out), transform 120ms var(--ease-out), box-shadow 120ms var(--ease-out);
    }

    .arcade-hud-btn[aria-pressed="true"] {
        background: #ffe942;
    }

    /* Main Stage Bezel: Docked Playfield (Left) + Flush Right Cam/Hint Rail (Desktop) */
    .arcade-stage-box {
        position: relative;
        display: grid;
        grid-template-columns: minmax(0, 1fr) 292px;
        align-items: stretch;
        border-radius: var(--radius-lg);
        overflow: hidden;
        border: 2px solid #16324f;
        background: #fef9ef;
        box-shadow: 0 5px 0 #16324f;
    }

    .arcade-stage-box.is-pip-expanded {
        grid-template-columns: minmax(0, 1fr) 360px;
    }

    #bubble-stage-canvas {
        display: block;
        width: 100%;
        height: calc(100dvh - 196px);
        min-height: 500px;
        max-height: 680px;
        background: #bae6fd;
        image-rendering: pixelated;
    }

    /* Cozy 8-Bit Storybook Start Overlay */
    .arcade-start-overlay {
        position: absolute;
        inset: 0;
        z-index: 12;
        background: rgba(22, 50, 79, 0.58);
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
        background: #fffcf7;
        color: #16324f;
        border: 2px solid #16324f;
        border-radius: var(--radius-lg);
        padding: var(--space-6);
        max-width: 440px;
        width: 100%;
        box-shadow: 0 6px 0 #16324f, inset 0 4px 0 #e0f2fe;
    }

    .arcade-start-mascot-frame {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 16px;
        margin: 0 auto var(--space-3);
        background: #fef9ef;
        border: 2px solid #16324f;
        border-radius: 14px;
        box-shadow: inset 0 -4px 0 #dcfce7;
    }

    .arcade-start-mascot {
        display: block;
        width: 66px;
        height: 88px;
        object-fit: contain;
        image-rendering: pixelated;
    }

    .arcade-start-title {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: clamp(1.35rem, 1.2rem + 0.6vw, 1.65rem);
        line-height: 1.2;
        color: #16324f;
        margin: 0 0 var(--space-2);
    }

    .arcade-start-desc {
        font-size: 0.95rem;
        color: var(--text-muted);
        margin: 0 auto var(--space-4);
        max-width: 42ch;
    }

    .arcade-status-note {
        font-size: 0.88rem;
        font-weight: 600;
        color: #0369a1;
        margin: 0 0 var(--space-3);
    }

    .arcade-error-note {
        font-size: 0.88rem;
        font-weight: 600;
        color: #b91c1c;
        margin: 0 0 var(--space-3);
    }

    .arcade-start-cta {
        min-block-size: var(--touch-kid);
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: 1.08rem;
        background: #15803d;
        color: #ffffff;
        border: 2px solid #14532d;
        box-shadow: 0 4px 0 #14532d;
    }

    /* Cozy Docked Right-Side Camera Rail */
    .pip-console {
        position: relative;
        z-index: 8;
        width: 100%;
        height: 100%;
        max-height: calc(100dvh - 196px);
        min-height: 500px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        background: #fef9ef;
        color: #16324f;
        border-left: 2px solid #16324f;
        padding: var(--space-3);
    }

    .pip-cam-dock {
        display: flex;
        flex-direction: column;
        gap: var(--space-3);
        background: #fffcf7;
        border: 2px solid #16324f;
        border-radius: var(--radius-md);
        padding: var(--space-3);
        box-shadow: 0 4px 0 #16324f, inset 0 3px 0 #e0f2fe;
    }

    .pip-top-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: var(--space-2);
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: 0.88rem;
        color: #16324f;
    }

    .pip-status-wrap {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-width: 0;
        padding: 4px 8px;
        background: #e0f2fe;
        border: 1.5px solid #16324f;
        border-radius: 8px;
    }

    .pip-status-dot {
        width: 9px;
        height: 9px;
        border-radius: 999px;
        background: #22c55e;
        border: 1.5px solid #16324f;
        flex-shrink: 0;
    }

    .pip-status-text {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .pip-cam-frame {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        background: #0f2238;
        border-radius: 10px;
        overflow: hidden;
        border: 2px solid #16324f;
        box-shadow: inset 0 0 0 2px rgba(56, 189, 248, 0.25);
    }

    #pip-webcam {
        position: absolute;
        inline-size: 1px;
        block-size: 1px;
        opacity: 0;
        pointer-events: none;
    }

    #pip-canvas {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .pip-hold-track {
        width: 100%;
        height: 10px;
        background: #e0f2fe;
        border: 2px solid #16324f;
        border-radius: 999px;
        overflow: hidden;
    }

    #pip-hold-fill {
        width: 100%;
        height: 100%;
        background: #22c55e;
        box-shadow: inset 0 2px 0 rgba(255, 255, 255, 0.45);
        transform-origin: left center;
        transform: scaleX(0);
        transition: transform 80ms linear;
    }

    .pip-bottom-row {
        display: flex;
        flex-direction: column;
        gap: var(--space-2);
    }

    .pip-detected-label {
        font-size: 0.86rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        color: #16324f;
        background: #fef9ef;
        border: 1.5px solid rgba(22, 50, 79, 0.28);
        border-radius: 8px;
        padding: 6px 10px;
        text-align: center;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .pip-ctrl-btn {
        min-block-size: 44px;
        padding-inline: var(--space-3);
        border-radius: 10px;
        border: 2px solid #16324f;
        background: #38bdf8;
        color: #16324f;
        box-shadow: 0 3px 0 #16324f;
        font-family: var(--font-pixel);
        font-size: 0.94rem;
        font-weight: 500;
        cursor: pointer;
        flex-shrink: 0;
        transition: background-color 140ms var(--ease-out), transform 120ms var(--ease-out), box-shadow 120ms var(--ease-out);
    }

    .pip-ctrl-btn--hint {
        background: #ffe942;
        color: #16324f;
    }

    .pip-ctrl-btn--compact {
        min-block-size: 44px;
        padding-inline: 12px;
        font-family: var(--font-main);
        font-size: 0.82rem;
        font-weight: 700;
        background: #fef9ef;
        box-shadow: 0 2px 0 #16324f;
    }

    /* Centered 5-Second Reference Video Popup */
    .pip-hint-card {
        position: absolute;
        inset: 0;
        z-index: 11;
        background: rgba(22, 50, 79, 0.58);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: var(--space-4);
    }

    .pip-hint-card[hidden] {
        display: none;
    }

    .pip-hint-dialog {
        width: min(390px, 100%);
        background: #fffcf7;
        color: #16324f;
        border: 2px solid #16324f;
        border-radius: var(--radius-lg);
        padding: var(--space-4);
        box-shadow: 0 6px 0 #16324f, inset 0 3px 0 #e0f2fe;
        display: flex;
        flex-direction: column;
        gap: var(--space-2);
    }

    .pip-hint-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: var(--space-2);
    }

    .pip-hint-header-right {
        display: inline-flex;
        align-items: center;
        gap: var(--space-2);
    }

    .pip-hint-word {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: 1.15rem;
        color: #16324f;
    }

    .pip-hint-countdown {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: 0.88rem;
        font-variant-numeric: tabular-nums;
        padding: 4px 10px;
        border-radius: 999px;
        background: #ffe942;
        border: 2px solid #16324f;
        color: #16324f;
    }

    .pip-hint-close {
        min-block-size: 44px;
        min-inline-size: 44px;
        padding: 0 10px;
        border: 2px solid #16324f;
        border-radius: 8px;
        background: #fef9ef;
        color: #16324f;
    }

    .pip-hint-video {
        display: block;
        width: 100%;
        aspect-ratio: 16 / 9;
        max-height: 230px;
        border-radius: 10px;
        border: 2px solid #16324f;
        background: #0f2238;
        object-fit: contain;
    }

    .pip-hint-img {
        display: block;
        max-height: 200px;
        width: auto;
        max-width: 100%;
        margin: 0 auto;
        object-fit: contain;
    }

    .pip-hint-instructions {
        font-size: 0.92rem;
        font-weight: 600;
        color: var(--text-muted);
        margin: 0;
        text-align: center;
    }

    .pip-swap-btn {
        min-block-size: 44px;
        font-family: var(--font-pixel);
        font-weight: 500;
        border: 2px solid #16324f;
        box-shadow: 0 3px 0 #16324f;
    }

    @media (hover: hover) and (pointer: fine) {
        .arcade-back-btn:hover,
        .arcade-hud-btn:hover,
        .pip-ctrl-btn--compact:hover {
            background: #bae6fd;
        }

        .pip-ctrl-btn:hover {
            background: #7dd3fc;
        }

        .pip-ctrl-btn--hint:hover {
            background: #fef08a;
        }
    }

    .arcade-back-btn:active,
    .arcade-hud-btn:active,
    .pip-ctrl-btn:active {
        transform: translateY(2px);
        box-shadow: 0 1px 0 #16324f;
    }

    @media (prefers-reduced-motion: reduce) {
        .arcade-back-btn,
        .arcade-hud-btn,
        .pip-ctrl-btn,
        #pip-hold-fill {
            transition: none;
        }
    }

    @media (max-width: 899px) {
        .arcade-hud {
            padding: var(--space-3);
        }

        .arcade-stage-box,
        .arcade-stage-box.is-pip-expanded {
            grid-template-columns: 1fr;
        }

        #bubble-stage-canvas {
            height: 360px;
            min-height: 320px;
        }

        .pip-console {
            min-height: 0;
            max-height: none;
            border-left: 0;
            border-top: 2px solid #16324f;
            padding: var(--space-3);
            overflow-y: visible;
        }

        .pip-cam-frame {
            max-width: 320px;
            margin-inline: auto;
        }

        .pip-hint-card {
            margin-bottom: var(--space-2);
        }
    }

    /* Native Modal Victory Dialog (modern-web-guidance: dialog) */
    dialog:modal {
        overscroll-behavior: contain;
    }

    dialog::backdrop {
        background: rgba(22, 50, 79, 0.58);
        overflow: hidden;
        overscroll-behavior: contain;
    }

    #game-victory-dialog {
        margin: auto;
        border: 2px solid #16324f;
        border-radius: var(--radius-lg);
        padding: var(--space-6);
        max-width: 440px;
        width: calc(100% - 2rem);
        background: #fffcf7;
        color: #16324f;
        box-shadow: 0 6px 0 #16324f, inset 0 4px 0 #e0f2fe;
    }

    #game-victory-dialog[open] {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: var(--space-3);
    }

    .victory-mascot {
        display: block;
        width: 72px;
        height: 96px;
        object-fit: contain;
        image-rendering: pixelated;
    }

    .victory-title {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: clamp(1.45rem, 1.3rem + 0.6vw, 1.8rem);
        line-height: 1.2;
        color: #16324f;
        margin: 0;
    }

    .victory-stars-row {
        display: flex;
        gap: var(--space-2);
        justify-content: center;
    }

    .victory-message {
        font-size: 0.96rem;
        color: var(--text-muted);
        margin: 0;
        max-width: 38ch;
    }

    .victory-stats {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: var(--space-3);
        width: 100%;
        background: #fef9ef;
        padding: var(--space-3);
        border-radius: var(--radius-md);
        border: 2px solid #16324f;
    }

    .victory-stat-label {
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--text-muted);
    }

    .victory-stat-value {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: 1.35rem;
        font-variant-numeric: tabular-nums;
        color: #16324f;
    }

    .victory-stat-value--xp {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        color: #92400e;
    }

    .victory-stat-value--combo {
        color: #0369a1;
    }

    .victory-actions {
        display: grid;
        gap: var(--space-2);
        width: 100%;
        margin-top: var(--space-2);
    }

    .victory-cta-primary {
        min-block-size: var(--touch-kid);
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: 1.08rem;
        background: #15803d;
        color: #ffffff;
        border: 2px solid #14532d;
        box-shadow: 0 4px 0 #14532d;
    }

    .victory-cta-secondary {
        min-block-size: var(--touch-min);
        font-family: var(--font-pixel);
        font-weight: 500;
        border: 2px solid #16324f;
    }
</style>
@endpush

@section('content')
<div class="arcade-shell">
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

    <div class="arcade-hud">
        <div class="arcade-hud-left">
            <a href="{{ route('game.index') }}" class="arcade-back-btn">
                &larr; Lobi
            </a>
            <h1 class="arcade-hud-title">{{ $stageMeta['title'] }}</h1>
        </div>

        <div class="arcade-progress-wrap" aria-label="Kemajuan buih">
            <span id="hud-popped-count" class="arcade-progress-count">0 / 10</span>
            <div id="hud-segments" class="arcade-segments" aria-hidden="true">
                @for($i = 0; $i < 10; $i++)
                    <span class="game-seg {{ $i === 0 ? 'is-now' : '' }}"></span>
                @endfor
            </div>
        </div>

        <div class="arcade-hud-right">
            <div id="hud-lives" class="arcade-lives" aria-label="Nyawa: 3 daripada 3">
                @for($h = 1; $h <= 3; $h++)
                    <img src="{{ asset('media/game/heart-full.svg') }}" alt="" width="20" height="20" decoding="async" class="arcade-heart-icon">
                @endfor
            </div>
            <span id="hud-combo" class="arcade-readout">0x Kombo</span>
            <span class="arcade-readout arcade-readout--xp">
                <x-sc-icon name="xp-kilat" :size="18" />
                <span id="hud-score">+0 XP</span>
            </span>
            <button type="button" id="btn-pause-toggle" class="arcade-hud-btn" aria-pressed="false" hidden>
                Jeda
            </button>
            <button type="button" id="btn-sound-toggle" class="arcade-hud-btn" aria-pressed="false">
                Bunyi: Hidup
            </button>
        </div>
    </div>

    <div class="arcade-stage-box">
        <canvas id="bubble-stage-canvas" aria-label="Pentas arked 8-bit Penembak Buih Bintang"></canvas>

        {{-- Mandatory Camera AI Start Overlay --}}
        <div id="game-start-overlay" class="arcade-start-overlay">
            <div class="arcade-start-card">
                <div class="arcade-start-mascot-frame">
                    <img
                        src="{{ asset($avatarMeta['idle']) }}"
                        alt="{{ $avatarMeta['name'] }}"
                        width="66"
                        height="88"
                        decoding="async"
                        class="arcade-start-mascot"
                    >
                </div>
                <h2 class="arcade-start-title">
                    Sedia menembak bersama {{ $avatarMeta['name'] }}
                </h2>
                <p class="arcade-start-desc">
                    Permainan ini dikawal sepenuhnya menggunakan isyarat tangan anda di hadapan kamera. Video diproses 100% di dalam pelayar anda.
                </p>

                <p id="game-loading-note" class="arcade-status-note" hidden></p>
                <p id="game-cam-error" role="alert" class="arcade-error-note" hidden></p>

                <button type="button" id="btn-start-game" class="btn btn-accent btn-block arcade-start-cta">
                    <x-sc-icon name="kamera-ai" :size="20" />
                    <span>Buka Kamera &amp; Mula Main</span>
                </button>
            </div>
        </div>

        {{-- Centered 5-Second Reference Video Popup --}}
        <div id="pip-hint-card" class="pip-hint-card" aria-labelledby="hint-word" hidden>
            <div class="pip-hint-dialog">
                <div class="pip-hint-header">
                    <strong id="hint-word" class="pip-hint-word">Sasaran</strong>
                    <div class="pip-hint-header-right">
                        <span id="hint-countdown" class="pip-hint-countdown" aria-live="polite">5s</span>
                        <button type="button" id="btn-close-hint" class="btn btn-outline btn-sm pip-hint-close" aria-label="Tutup pembayang">&times;</button>
                    </div>
                </div>

                <video id="hint-video" class="pip-hint-video" muted loop playsinline hidden></video>
                <img id="hint-img" src="{{ asset('media/icons/icon-kamera-ai.svg') }}" class="pip-hint-img" alt="" hidden>

                <p id="hint-instructions" class="pip-hint-instructions">Tiru gaya ini</p>

                <button type="button" id="btn-swap-bubble" hidden class="btn btn-soft btn-block btn-sm pip-swap-btn">
                    Tukar Buih Ini
                </button>
            </div>
        </div>

        {{-- Clean Docked Right-Side Camera Rail --}}
        <aside id="pip-container" class="pip-console" aria-label="Pemidang tilik Kamera AI">
            <div class="pip-cam-dock">
                <div class="pip-top-bar">
                    <span class="pip-status-wrap">
                        <span class="pip-status-dot" aria-hidden="true"></span>
                        <span id="pip-ai-status" class="pip-status-text">Kamera Sedia</span>
                    </span>
                    <button type="button" id="btn-pip-size" class="pip-ctrl-btn pip-ctrl-btn--compact">
                        Besarkan
                    </button>
                </div>

                <div class="pip-cam-frame">
                    <video id="pip-webcam" autoplay muted playsinline aria-hidden="true"></video>
                    <canvas id="pip-canvas"></canvas>
                </div>

                <div class="pip-hold-track" aria-hidden="true">
                    <div id="pip-hold-fill"></div>
                </div>

                <div class="pip-bottom-row">
                    <span id="pip-detected-label" class="pip-detected-label">
                        Menunggu kamera...
                    </span>
                    <button type="button" id="btn-pip-hint" class="pip-ctrl-btn pip-ctrl-btn--hint">
                        Pembayang
                    </button>
                </div>
            </div>
        </aside>
    </div>
</div>

<dialog id="game-victory-dialog" aria-labelledby="victory-title">
    <img src="{{ asset($avatarMeta['fire']) }}" alt="{{ $avatarMeta['name'] }}" width="72" height="96" decoding="async" class="victory-mascot">
    <h2 id="victory-title" class="victory-title">
        Syabas, Pusingan Selesai
    </h2>
    <div id="victory-stars-row" class="victory-stars-row"></div>
    <p id="victory-message" class="victory-message"></p>

    <div class="victory-stats">
        <div>
            <div class="victory-stat-label">Jumlah Skor</div>
            <div class="victory-stat-value victory-stat-value--xp">
                <x-sc-icon name="xp-kilat" :size="20" />
                <span id="victory-score">+0 XP</span>
            </div>
        </div>
        <div>
            <div class="victory-stat-label">Kombo Tertinggi</div>
            <div id="victory-combo" class="victory-stat-value victory-stat-value--combo">0x</div>
        </div>
    </div>

    <div class="victory-actions">
        <a href="{{ route('game.play', ['stage' => $stage, 'avatar' => $selectedAvatar]) }}" autofocus class="btn btn-accent btn-block victory-cta-primary">
            Main Lagi
        </a>
        <a href="{{ route('game.index', ['avatar' => $selectedAvatar]) }}" class="btn btn-outline btn-block victory-cta-secondary">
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
