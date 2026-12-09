@extends('layouts.app', ['title' => 'Latihan Kelas - Sign Cilik'])

@section('content')
{{-- UNIFIED PORTAL GURU NAVIGATION --}}
<nav class="sc-guru-nav" aria-label="Navigasi Portal Guru">
    <a href="{{ route('guardian.dashboard') }}" class="sc-guru-nav__item">
        <i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i> Kelas Saya
    </a>
    <a href="{{ route('guardian.exercises.index') }}" class="sc-guru-nav__item is-active" aria-current="page">
        <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i> Tugasan
    </a>
    <a href="{{ route('guardian.exercises.index') }}#keputusan" class="sc-guru-nav__item">
        <i class="fa-solid fa-chart-simple" aria-hidden="true"></i> Keputusan
    </a>
    <a href="{{ route('guardian.dashboard') }}#notifikasi-guru" class="sc-guru-nav__item">
        <i class="fa-solid fa-bell" aria-hidden="true"></i> Notifikasi
    </a>
    <a href="{{ route('guardian.dashboard') }}?modal=link" class="sc-guru-nav__item">
        <i class="fa-solid fa-link" aria-hidden="true"></i> Pautkan Murid
    </a>
    <a href="{{ route('guardian.dashboard') }}#slip-kod" class="sc-guru-nav__item">
        <i class="fa-solid fa-id-card" aria-hidden="true"></i> Slip Kod
    </a>
    <a href="{{ route('guardian.dashboard') }}#profil-guru" class="sc-guru-nav__item">
        <i class="fa-solid fa-user-tie" aria-hidden="true"></i> Profil
    </a>
</nav>

<header class="sc-portal-header">
    <div>
        <a href="{{ route('guardian.dashboard') }}" class="sc-back-link">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Portal Kelas
        </a>
        <div class="sc-portal-header__title-row" style="margin-top: 6px;">
            <x-sc-icon name="buku" :size="32" />
            <h1 class="sc-portal-header__title">Latihan &amp; kuiz kelas</h1>
        </div>
        <p class="sc-portal-header__subtitle">
            Cipta latihan pilihan jawapan, kamera AI atau ejaan khas untuk murid anda.
        </p>
    </div>

    <div class="sc-portal-header__actions">
        <a href="{{ route('guardian.exercises.create') }}" class="btn sc-btn-green">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Cipta latihan baharu
        </a>
    </div>
</header>

<section id="keputusan" aria-label="Senarai latihan dan keputusan kelas">
@if($exercises->isEmpty())
    <div class="sc-quiet-card" style="text-align: center; padding: 48px 24px;">
        <div style="display: flex; justify-content: center; margin-bottom: 14px;">
            <x-sc-icon name="buku" :size="52" />
        </div>
        <h2 style="font-family: var(--font-pixel); font-size: 1.4rem; font-weight: 500; color: var(--primary); margin: 0 0 8px;">
            Belum ada latihan
        </h2>
        <p style="color: var(--text-muted); margin: 0 auto 20px; max-width: 46ch;">
            Mulakan dengan mencipta latihan pertama untuk kelas anda.
        </p>
        <a href="{{ route('guardian.exercises.create') }}" class="btn sc-btn-green">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Cipta latihan pertama
        </a>
    </div>
@else
    <div class="sc-exercise-grid">
        @foreach($exercises as $ex)
            <article class="sc-quiet-card sc-quiet-card--interactive sc-exercise-card {{ $ex->is_active ? '' : 'sc-exercise-card--hidden' }}">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <span class="sc-sky-pill">{{ $ex->typeLabel() }}</span>
                    @unless($ex->is_active)
                        <span class="sc-status-pill sc-status-pill--muted">Disembunyikan</span>
                    @endunless
                </div>

                <h2 style="font-family: var(--font-pixel); font-size: 1.2rem; font-weight: 500; color: var(--primary); margin: 2px 0 0;">
                    {{ $ex->title }}
                </h2>

                <p style="font-size: 0.86rem; color: var(--text-muted); margin: 0 0 8px; font-variant-numeric: tabular-nums;">
                    {{ count($ex->items ?? []) }} soalan
                    @if($ex->cameraCount() > 0) &bull; {{ $ex->cameraCount() }} kamera AI @endif
                    &bull; {{ $ex->attempts_count }} percubaan
                    @if($ex->attempts_count) &bull; Purata {{ number_format($ex->attempts_avg_stars, 1) }} bintang @endif
                </p>

                <div style="margin-top: auto; display: flex; gap: 8px; flex-wrap: wrap;">
                    <a href="{{ route('guardian.exercises.show', $ex) }}" class="btn sc-btn-sky btn-sm">
                        <i class="fa-solid fa-chart-simple" aria-hidden="true"></i> Keputusan <span class="visually-hidden">{{ $ex->title }}</span>
                    </a>
                    <form action="{{ route('guardian.exercises.toggle', $ex) }}" method="POST" style="margin: 0;">
                        @csrf @method('PATCH')
                        <button class="btn btn-outline btn-sm" type="submit">
                            <i class="fa-solid {{ $ex->is_active ? 'fa-eye-slash' : 'fa-eye' }}" aria-hidden="true"></i> {{ $ex->is_active ? 'Sembunyi' : 'Aktifkan' }}
                        </button>
                    </form>
                    <form action="{{ route('guardian.exercises.destroy', $ex) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Padam latihan ini beserta rekod keputusannya?')">
                        @csrf @method('DELETE')
                        <button class="btn sc-btn-danger-outline btn-sm" type="submit" aria-label="Padam latihan {{ $ex->title }}">
                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>
@endif
</section>
@endsection
