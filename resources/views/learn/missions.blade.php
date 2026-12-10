@extends('layouts.app', ['title' => 'Misi Harian & Arked - Sign Cilik'])

@section('content')
@php
    $monthlyPct = $monthlyTarget > 0 ? (int) round(($monthlyDone / $monthlyTarget) * 100) : 0;
@endphp

<div class="duo-learn-page">
    <div class="duo-learn-layout">
        {{-- MAIN LEFT COLUMN: Monthly Banner + 3 Misi Harian + Permainan Arked (Figma 212:1102) --}}
        <div class="duo-learn-main">
            {{-- Dark Navy Monthly Challenge Banner --}}
            <section class="duo-monthly-banner" aria-label="Cabaran Bulanan Misi Bulan Ini">
                <span class="duo-corner-px duo-corner-px--tl" aria-hidden="true"></span>
                <span class="duo-corner-px duo-corner-px--tr" aria-hidden="true"></span>
                <span class="duo-corner-px duo-corner-px--bl" aria-hidden="true"></span>
                <span class="duo-corner-px duo-corner-px--br" aria-hidden="true"></span>

                <div class="duo-monthly-banner__copy">
                    <span class="duo-monthly-banner__badge">CABARAN BULANAN</span>
                    <h1 class="duo-monthly-banner__title">Misi Bulan Ini</h1>
                    <p class="duo-monthly-banner__sub">
                        Kumpul {{ $monthlyTarget }} misi untuk lencana Kiko Emas
                    </p>
                </div>

                <div class="duo-monthly-banner__art" aria-hidden="true">
                    <img
                        src="{{ asset('media/brand/mascot/kiko-pixel-trophy.svg') }}"
                        alt="Kiko Pixel Trofi"
                        width="86"
                        height="80"
                        class="duo-monthly-banner__kiko"
                    >
                </div>
            </section>

            {{-- Misi Harian Section --}}
            <section class="duo-missions-section" aria-labelledby="misi-harian-page-heading">
                <div class="duo-section-head">
                    <h2 id="misi-harian-page-heading" class="duo-section-head__title">Misi Harian</h2>
                    <span class="duo-section-head__kicker">SET SEMULA {{ $hoursUntilReset }} JAM</span>
                </div>

                <ol class="duo-mission-cards">
                    @foreach($missions as $mission)
                        <li class="duo-mission-card {{ $mission['done'] ? 'is-done' : '' }}">
                            <span class="duo-mission-card__icon duo-mission-card__icon--{{ $mission['tone'] }}" aria-hidden="true">
                                <x-sc-icon :name="$mission['icon']" :size="26" />
                            </span>

                            <div class="duo-mission-card__body">
                                <div class="duo-mission-card__top">
                                    <span class="duo-mission-card__title">{{ $mission['title'] }}</span>
                                    <span class="duo-mission-card__count duo-mission-card__count--{{ $mission['done'] ? 'emerald' : $mission['tone'] }}">
                                        {{ $mission['current'] }} / {{ $mission['target'] }}@if($mission['done']) &middot; SELESAI @endif
                                    </span>
                                </div>
                                <div class="duo-progress-track">
                                    <div
                                        class="duo-progress-fill duo-progress-fill--{{ $mission['done'] ? 'emerald' : $mission['tone'] }}"
                                        style="width: {{ max(8, min(100, $mission['percent'])) }}%;"
                                    ></div>
                                </div>
                            </div>

                            @if($mission['done'])
                                <span class="duo-mission-reward duo-mission-reward--done" title="Misi selesai">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                </span>
                            @else
                                <span class="duo-mission-reward duo-mission-reward--chest" title="Peti Ganjaran Misi">
                                    <svg width="26" height="24" viewBox="0 0 18 16" fill="none" aria-hidden="true">
                                        <rect x="1" y="2" width="16" height="12" rx="1" fill="#0f2942"/>
                                        <rect x="2" y="3" width="14" height="4" fill="#f59e0b"/>
                                        <rect x="2" y="8" width="14" height="5" fill="#d97706"/>
                                        <rect x="2" y="7" width="14" height="1" fill="#0f2942"/>
                                        <rect x="7" y="6" width="4" height="4" fill="#fde047"/>
                                        <rect x="8" y="7" width="2" height="2" fill="#0f2942"/>
                                    </svg>
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Permainan Arked Section (Figma 212:1102) --}}
            <section class="duo-arcade-section" aria-labelledby="permainan-arked-heading">
                <div class="duo-section-head">
                    <h2 id="permainan-arked-heading" class="duo-section-head__title">Permainan Arked</h2>
                    <span class="duo-xp-chip duo-xp-chip--lg">
                        <x-sc-icon name="xp-kilat" :size="15" />
                        <span>+25 XP</span>
                    </span>
                </div>

                <article class="duo-arcade-feature-card">
                    <div class="duo-arcade-feature-card__left">
                        <span class="duo-arcade-feature-card__icon" aria-hidden="true">
                            <x-sc-icon name="permainan" :size="44" />
                        </span>
                        <div class="duo-arcade-feature-card__copy">
                            <span class="duo-arcade-feature-card__pill">MOD KAMERA AI</span>
                            <h3 class="duo-arcade-feature-card__title">Penembak Buih Bintang</h3>
                            <p class="duo-arcade-feature-card__sub">Tembak buih isyarat BIM dengan Kamera AI</p>
                        </div>
                    </div>

                    <a href="{{ route('game.index') }}" class="duo-btn-gold">
                        <span>Main &rarr;</span>
                    </a>
                </article>
            </section>
        </div>

        {{-- RIGHT STICKY RAIL (326px): Bare Stats + Peti Ganjaran Mingguan (Figma 212:1102) --}}
        <aside class="duo-learn-rail" aria-label="Status dan Peti Ganjaran Mingguan">
            {{-- Bare Status Counters (NO hearts!) --}}
            <div class="duo-bare-stats" aria-label="Rekod semasa">
                <div class="duo-bare-stat duo-bare-stat--streak" title="Hari berturut berlatih">
                    <svg class="duo-pixel-flame" width="22" height="24" viewBox="0 0 16 18" fill="none" aria-hidden="true">
                        <rect x="7" y="1" width="2" height="2" fill="#facc15"/>
                        <rect x="6" y="3" width="4" height="2" fill="#f97316"/>
                        <rect x="4" y="5" width="8" height="3" fill="#ea580c"/>
                        <rect x="3" y="8" width="10" height="5" fill="#ea580c"/>
                        <rect x="5" y="7" width="6" height="6" fill="#f97316"/>
                        <rect x="6" y="10" width="4" height="4" fill="#fde047"/>
                        <rect x="4" y="13" width="8" height="2" fill="#c2410c"/>
                        <rect x="6" y="15" width="4" height="2" fill="#9a3412"/>
                    </svg>
                    <span class="duo-bare-stat__val">{{ $streakDays }}</span>
                </div>
                <div class="duo-bare-stat duo-bare-stat--xp" title="Jumlah XP dikumpul">
                    <x-sc-icon name="xp-kilat" :size="22" />
                    <span class="duo-bare-stat__val">{{ $student->stars }}</span>
                </div>
            </div>

            {{-- Peti Ganjaran Mingguan Card --}}
            <section class="duo-rail-card duo-chest-card" aria-labelledby="peti-mingguan-heading">
                <h2 id="peti-mingguan-heading" class="duo-rail-card__title">Peti Ganjaran Mingguan</h2>

                <div class="duo-chest-card__meta-row">
                    <span class="duo-chest-card__count">{{ $monthlyDone }} / {{ $monthlyTarget }} misi selesai</span>
                    <span class="duo-pill-sky-xs">{{ $daysLeftInMonth }} hari lagi</span>
                </div>

                <div class="duo-chest-milestones">
                    <div class="duo-chest-tier {{ $monthlyDone >= 5 ? 'is-done' : '' }}">
                        <x-sc-icon name="bintang-kuiz" :size="26" />
                        <strong class="duo-chest-tier__num">5 Misi</strong>
                        <span class="duo-chest-tier__lbl">{{ $monthlyDone >= 5 ? 'Selesai' : 'Terkunci' }}</span>
                    </div>

                    <div class="duo-chest-tier {{ $monthlyDone >= 10 ? 'is-claim' : '' }}">
                        <x-sc-icon name="bintang-kuiz" :size="26" />
                        <strong class="duo-chest-tier__num">10 Misi</strong>
                        <span class="duo-chest-tier__lbl">{{ $monthlyDone >= 10 ? 'Tuntut!' : 'Seterusnya' }}</span>
                    </div>

                    <div class="duo-chest-tier {{ $monthlyDone >= 15 ? 'is-done' : 'is-locked' }}">
                        <x-sc-icon name="bintang-kuiz" :size="26" />
                        <strong class="duo-chest-tier__num">15 Misi</strong>
                        <span class="duo-chest-tier__lbl">Kiko Emas</span>
                    </div>
                </div>

                <div class="duo-progress-track duo-progress-track--sm">
                    <div class="duo-progress-fill duo-progress-fill--emerald" style="width: {{ max(8, min(100, $monthlyPct)) }}%;"></div>
                </div>

                <div class="duo-chest-notice">
                    <svg width="20" height="18" viewBox="0 0 18 16" fill="none" aria-hidden="true">
                        <rect x="1" y="2" width="16" height="12" rx="1" fill="#0f2942"/>
                        <rect x="2" y="3" width="14" height="4" fill="#f59e0b"/>
                        <rect x="2" y="8" width="14" height="5" fill="#d97706"/>
                        <rect x="7" y="6" width="4" height="4" fill="#fde047"/>
                    </svg>
                    <span>
                        @if($monthlyRemaining > 0)
                            {{ $monthlyRemaining }} misi lagi untuk Peti Emas!
                        @else
                            Tahniah! Peti Emas Kiko sudah terbuka!
                        @endif
                    </span>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
