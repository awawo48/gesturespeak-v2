@extends('layouts.app', ['title' => 'Penembak Buih Bintang - Sign Cilik'])

@push('styles')
<style>
    .game-lobby-hero {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: var(--space-5);
        flex-wrap: wrap;
        background: var(--primary-dark);
        color: #ffffff;
        border-radius: var(--radius-lg);
        padding: var(--space-6);
        margin-bottom: var(--space-6);
        border: 1px solid rgba(88, 202, 243, 0.28);
    }

    .game-lobby-title {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: clamp(1.75rem, 1.3rem + 1.6vw, 2.5rem);
        color: #ffffff;
        line-height: 1.15;
        margin: var(--space-1) 0 var(--space-2);
    }

    .game-lobby-lead {
        font-family: var(--font-main);
        font-size: 1rem;
        color: #e2e8f0;
        max-width: 52ch;
        margin: 0;
    }

    .game-stage-grid {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: var(--space-5);
    }

    .game-stage-card {
        flex: 1 1 300px;
        max-width: 372px;
        min-width: 0;
        display: flex;
        flex-direction: column;
        background: var(--bg-card);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-lg);
        padding: var(--space-5);
        box-shadow: var(--shadow-sm);
        transition: transform 0.16s var(--ease-out), box-shadow 0.16s var(--ease-out);
    }

    @media (hover: hover) and (pointer: fine) {
        .game-stage-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }
    }

    .game-stage-heading {
        font-family: var(--font-pixel);
        font-weight: 500;
        font-size: clamp(1.3rem, 1.1rem + 0.6vw, 1.55rem);
        color: var(--primary);
        margin: 0 0 var(--space-1);
    }

    .game-star-row {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .game-cta-btn {
        font-family: var(--font-pixel);
        font-weight: 500;
        min-block-size: var(--touch-kid);
        font-size: 1.05rem;
        margin-top: auto;
    }
</style>
@endpush

@section('content')
<div style="margin-bottom: var(--space-4);">
    <a href="{{ route('learn.hub') }}" class="btn btn-outline">
        <span>&larr; Kembali ke Pusat Pembelajaran</span>
    </a>
</div>

<section class="game-lobby-hero">
    <div style="display: flex; align-items: center; gap: var(--space-4); flex: 1; min-width: 0;">
        <img
            src="{{ asset('media/brand/mascot/kiko-pixel-celebrate.svg') }}"
            alt=""
            width="76"
            height="76"
            decoding="async"
            style="flex-shrink: 0;"
        >
        <div style="min-width: 0;">
            <div class="pixel-hud" style="color: var(--secondary-light); font-family: var(--font-pixel);">
                ARKED KAMERA AI &middot; 8-BIT PIXEL
            </div>
            <h1 class="game-lobby-title">Penembak Buih Bintang</h1>
            <p class="game-lobby-lead">
                Tunjukkan isyarat tangan BIM di hadapan kamera untuk mengawal meriam bintang Kiko dan letupkan 10 buih di langit! Tiada penalti nyawa &mdash; teruskan mencuba sehingga berjaya.
            </p>
        </div>
    </div>

    <div class="star-pill" style="min-block-size: var(--touch-min); font-family: var(--font-pixel); font-size: 1.1rem; padding: var(--space-2) var(--space-4);">
        <img src="{{ asset('media/icons/star-gold-pixel.svg') }}" alt="" width="22" height="22" decoding="async">
        <span>{{ $student->stars }} Bintang</span>
    </div>
</section>

<section aria-labelledby="pilih-tahap-title">
    <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: var(--space-4); flex-wrap: wrap; gap: var(--space-2);">
        <h2 id="pilih-tahap-title" style="font-family: var(--font-pixel); font-weight: 500; font-size: clamp(1.35rem, 1.15rem + 0.8vw, 1.75rem); margin: 0;">
            Pilih Tahap Permainan
        </h2>
        <span class="pixel-code" style="font-family: var(--font-pixel);">Wajib Kamera AI &middot; 10 Buih Sepusingan</span>
    </div>

    <div class="game-stage-grid">
        @foreach($stages as $st)
            <article class="game-stage-card" style="border-top: 4px solid {{ $st['accent'] }};">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: var(--space-3); margin-bottom: var(--space-4);">
                    <div class="module-icon-box" aria-hidden="true">
                        <x-sc-icon :name="$st['icon']" :size="44" />
                    </div>

                    <div style="text-align: right;">
                        <div class="game-star-row" aria-label="Rekod terbaik {{ $st['best_stars'] }} daripada 3 bintang">
                            @for($i = 1; $i <= 3; $i++)
                                <img
                                    src="{{ asset($i <= $st['best_stars'] ? 'media/icons/star-gold-pixel.svg' : 'media/icons/star-empty-pixel.svg') }}"
                                    alt=""
                                    width="22"
                                    height="22"
                                    decoding="async"
                                >
                            @endfor
                        </div>
                        <div style="font-size: 0.82rem; color: var(--text-muted); font-weight: 700; margin-top: var(--space-1);">
                            @if($st['attempt_count'] > 0)
                                Skor Terbaik: <span style="font-family: var(--font-pixel); color: var(--primary);">{{ $st['best_score'] }} XP</span>
                            @else
                                Belum Cuba
                            @endif
                        </div>
                    </div>
                </div>

                <h3 class="game-stage-heading">{{ $st['title'] }}</h3>
                <p style="font-size: 0.94rem; color: var(--text-muted); margin: 0 0 var(--space-4); max-width: 50ch;">
                    {{ $st['subtitle'] }}
                </p>

                <div style="margin-bottom: var(--space-4);">
                    <span class="pixel-code" style="font-family: var(--font-pixel);">
                        {{ $st['pool_count'] }} Isyarat AI Aktif
                    </span>
                </div>

                <a href="{{ route('game.play', $st['key']) }}" class="btn btn-accent btn-block game-cta-btn">
                    <x-sc-icon name="kamera-ai" :size="20" />
                    <span>Main {{ $st['title'] }}</span>
                </a>
            </article>
        @endforeach
    </div>
</section>
@endsection
