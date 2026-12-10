@extends('layouts.app', ['title' => 'Sign Cilik - Belajar Bahasa Isyarat Malaysia'])

@section('content')
@php
    $moduleCount = $categories->count() > 0 ? $categories->count() : 6;
    $totalSigns = ($signCount ?? 0) > 0 ? $signCount : 48;
    $primaryCtaUrl = Auth::guard('student')->check()
        ? route('learn.hub')
        : route('student.login');
    $secondaryCtaUrl = ($adultUser = Auth::guard('web')->user())
        ? route($adultUser->homeRoute())
        : route('login');
@endphp

{{-- 1. HERO SPLIT (1-to-1 Figma 01 · Laman Utama 215:3) --}}
<section class="duo-home-hero" aria-labelledby="home-hero-heading">
    <div class="duo-hero-visual">
        <div class="duo-hero-orbit-ring">
            <div class="duo-hero-bubble" aria-hidden="true">Jom berisyarat!</div>

            {{-- 6 Orbiting Pixel Avatars in Colored Rounded-Square Tiles (exact Figma 215:3) --}}
            <span class="duo-hero-orbit-av duo-hero-orbit-av--adam" aria-hidden="true">
                <img src="{{ asset('media/avatars/avatar-adam.svg') }}" alt="" width="50" height="50" decoding="async">
            </span>
            <span class="duo-hero-orbit-av duo-hero-orbit-av--aisyah" aria-hidden="true">
                <img src="{{ asset('media/avatars/avatar-aisyah.svg') }}" alt="" width="50" height="50" decoding="async">
            </span>
            <span class="duo-hero-orbit-av duo-hero-orbit-av--mei" aria-hidden="true">
                <img src="{{ asset('media/avatars/avatar-mei.svg') }}" alt="" width="50" height="50" decoding="async">
            </span>
            <span class="duo-hero-orbit-av duo-hero-orbit-av--kavya" aria-hidden="true">
                <img src="{{ asset('media/avatars/avatar-kavya.svg') }}" alt="" width="50" height="50" decoding="async">
            </span>
            <span class="duo-hero-orbit-av duo-hero-orbit-av--elvin" aria-hidden="true">
                <img src="{{ asset('media/avatars/avatar-elvin.svg') }}" alt="" width="50" height="50" decoding="async">
            </span>
            <span class="duo-hero-orbit-av duo-hero-orbit-av--elena" aria-hidden="true">
                <img src="{{ asset('media/avatars/avatar-elena.svg') }}" alt="" width="50" height="50" decoding="async">
            </span>

            {{-- Inner Warm Yellow Circle with Centered Kiko Pixel --}}
            <div class="duo-hero-halo">
                <img
                    src="{{ asset('media/brand/mascot/kiko-pixel-celebrate.svg') }}"
                    alt="Maskot Kiko Pixel Sign Cilik"
                    width="206"
                    height="186"
                    fetchpriority="high"
                    class="duo-hero-kiko"
                >
            </div>

            <span class="duo-pill-amber duo-hero-xp-badge">
                <x-sc-icon name="xp-kilat" :size="18" />
                <span>+10 KILAT XP &middot; PERCUMA</span>
            </span>
        </div>
    </div>

    <div class="duo-hero-copy">
        <span class="duo-pill-sky">BAHASA ISYARAT MALAYSIA &middot; 5&ndash;12 TAHUN</span>

        <h1 id="home-hero-heading" class="duo-hero-title">
            Belajar Bahasa Isyarat Malaysia dengan seronok!
        </h1>

        <p class="duo-hero-subtitle">
            Pelajaran interaktif 5 minit sehari bersama Kiko, semakan kamera AI langsung, dan kumpul Kilat XP bersama rakan.
        </p>

        <div class="hero-cta-row">
            <a href="{{ $primaryCtaUrl }}" class="duo-btn-green duo-btn-block" aria-label="Mula Belajar — Saya Murid">
                <span>MULA BELAJAR</span>
                <span class="visually-hidden">Saya Murid</span>
            </a>
            <a href="{{ $secondaryCtaUrl }}" class="duo-btn-white duo-btn-block" aria-label="Saya Sudah Ada Akaun — Ibu Bapa & Guru">
                <span>SAYA SUDAH ADA AKAUN</span>
                <span class="visually-hidden">Ibu Bapa &amp; Guru</span>
            </a>
        </div>

        <ul class="duo-hero-checks" aria-label="Kelebihan utama Sign Cilik">
            <li>
                <i class="fa-solid fa-check" aria-hidden="true"></i>
                <span>Percuma untuk murid</span>
            </li>
            <li>
                <i class="fa-solid fa-check" aria-hidden="true"></i>
                <span>Mesra sekolah</span>
            </li>
            <li>
                <i class="fa-solid fa-check" aria-hidden="true"></i>
                <span>Kamera AI terus</span>
            </li>
        </ul>
    </div>
</section>

{{-- 2. THREE DUOLINGO FEATURE CARDS (exact Figma 215:3) --}}
<section id="ciri" class="duo-home-features" aria-label="Ciri pembelajaran utama">
    <article class="duo-card duo-feature-card">
        <div class="duo-feature-card__top">
            <span class="duo-feature-card__icon duo-feature-card__icon--green">
                <x-sc-icon name="abjad-nombor" :size="28" />
            </span>
            <span class="duo-pill-green">{{ $moduleCount }} Modul &middot; {{ $totalSigns }} Isyarat</span>
        </div>
        <h2>Laluan Berperingkat</h2>
        <p>
            Susunan modul BIM dari huruf asas, nombor hingga ucapan harian langkah demi langkah.
        </p>
    </article>

    <article class="duo-card duo-feature-card">
        <div class="duo-feature-card__top">
            <span class="duo-feature-card__icon">
                <x-sc-icon name="kamera-ai" :size="28" />
            </span>
            <span class="duo-pill-sky">Ketepatan 96% &middot; Kamera Lancar</span>
        </div>
        <h2>Kamera AI Langsung</h2>
        <p>
            Latih isyarat tangan terus di skrin dengan semakan ketepatan masa nyata oleh AI Sign Cilik.
        </p>
    </article>

    <article class="duo-card duo-feature-card">
        <div class="duo-feature-card__top">
            <span class="duo-feature-card__icon duo-feature-card__icon--amber">
                <x-sc-icon name="xp-kilat" :size="28" />
            </span>
            <span class="duo-pill-amber">Kilat XP &middot; Trofi Mingguan</span>
        </div>
        <h2>Liga &amp; Kilat XP</h2>
        <p>
            Kekalkan rentetan belajar harian, kumpul Kilat XP di Penembak Buih Bintang dan naik tangga Liga Bintang mingguan.
        </p>
    </article>
</section>

{{-- 3. BOTTOM DARK-NAVY CTA BANNER (exact Figma 215:3 — yellow Kiko tile + single MULA BELAJAR CTA) --}}
<section class="duo-home-cta-banner" aria-labelledby="home-cta-banner-heading">
    <div class="duo-home-cta-banner__left">
        <span class="duo-home-cta-banner__tile" aria-hidden="true">
            <img src="{{ asset('media/brand/mascot/kiko-pixel-trophy.svg') }}" alt="" width="56" height="56" loading="lazy">
        </span>
        <div>
            <h2 id="home-cta-banner-heading">Sedia memulakan pengembaraan BIM anda?</h2>
            <p>Sesuai untuk Murid, Ibu Bapa dan Guru &mdash; mula terus dari pelayar web.</p>
        </div>
    </div>

    <div class="duo-home-cta-banner__actions">
        <a href="{{ $primaryCtaUrl }}" class="duo-btn-green duo-home-cta-banner__btn">MULA BELAJAR</a>
    </div>
</section>
@endsection
