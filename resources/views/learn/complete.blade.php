@extends('layouts.app', ['title' => 'Sesi Selesai! - Sign Cilik'])

@section('content')
<div class="duo-complete-page">
    <main class="duo-complete-stage" aria-labelledby="complete-heading">
        {{-- Yellow Halo Medallion with Kiko Trophy + Pixel Stars (Figma 214:376) --}}
        <div class="duo-complete-hero" aria-hidden="true">
            <span class="duo-complete-star duo-complete-star--tl"><x-sc-icon name="bintang-kuiz" :size="30" /></span>
            <span class="duo-complete-star duo-complete-star--tr"><x-sc-icon name="bintang-kuiz" :size="34" /></span>
            <span class="duo-complete-star duo-complete-star--bl"><x-sc-icon name="bintang-kuiz" :size="20" /></span>
            <span class="duo-complete-star duo-complete-star--br"><x-sc-icon name="bintang-kuiz" :size="22" /></span>

            <div class="duo-complete-halo">
                <img
                    src="{{ asset('media/brand/mascot/kiko-pixel-trophy.svg') }}"
                    alt="Kiko Pixel meraikan kejayaan"
                    width="112"
                    height="104"
                    class="duo-complete-kiko"
                >
            </div>
        </div>

        <h1 id="complete-heading" class="duo-complete-title">Sesi Selesai! Hebat, {{ $student->name }}!</h1>
        <p class="duo-complete-sub">
            Unit {{ $unitNumber }} &middot; {{ $category->name }} lengkap &mdash; prestasi cemerlang hari ini!
        </p>

        {{-- 3 Color-Framed Duolingo Metric Cards (JUMLAH XP, KETEPATAN, MASA) --}}
        <div class="duo-complete-metrics">
            <div class="duo-metric-box duo-metric-box--amber">
                <div class="duo-metric-box__head">JUMLAH XP</div>
                <div class="duo-metric-box__body">
                    <x-sc-icon name="xp-kilat" :size="22" />
                    <span>+{{ $xpEarned }} XP</span>
                </div>
            </div>

            <div class="duo-metric-box duo-metric-box--emerald">
                <div class="duo-metric-box__head">KETEPATAN</div>
                <div class="duo-metric-box__body">
                    <i class="fa-solid fa-bullseye" aria-hidden="true"></i>
                    <span>{{ $accuracyPct }}%</span>
                </div>
            </div>

            <div class="duo-metric-box duo-metric-box--sky">
                <div class="duo-metric-box__head">MASA</div>
                <div class="duo-metric-box__body">
                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                    <span>{{ $durationLabel }}</span>
                </div>
            </div>
        </div>

        {{-- Streak Continuation Pill --}}
        <div class="duo-complete-streak-pill">
            <svg class="duo-pixel-flame" width="18" height="20" viewBox="0 0 16 18" fill="none" aria-hidden="true">
                <rect x="7" y="1" width="2" height="2" fill="#facc15"/>
                <rect x="6" y="3" width="4" height="2" fill="#f97316"/>
                <rect x="4" y="5" width="8" height="3" fill="#ea580c"/>
                <rect x="3" y="8" width="10" height="5" fill="#ea580c"/>
                <rect x="5" y="7" width="6" height="6" fill="#f97316"/>
                <rect x="6" y="10" width="4" height="4" fill="#fde047"/>
                <rect x="4" y="13" width="8" height="2" fill="#c2410c"/>
                <rect x="6" y="15" width="4" height="2" fill="#9a3412"/>
            </svg>
            <span>Rekod {{ $streakDays }} Hari Berturut diteruskan &middot; Bonus Ketekalan +10 XP</span>
        </div>
    </main>

    {{-- Full-Width Bottom Action Bar (Figma 214:376) --}}
    <footer class="duo-complete-footer" aria-label="Tindakan selepas sesi">
        <div class="duo-complete-footer__inner">
            <a href="{{ route('learn.category', $category) }}" class="duo-btn-white duo-complete-btn">
                <span>ULANG KAJI</span>
            </a>

            <a href="{{ route('learn.hub') }}" class="duo-btn-emerald duo-complete-btn">
                <span>TERUSKAN &rarr;</span>
            </a>
        </div>
    </footer>
</div>
@endsection
