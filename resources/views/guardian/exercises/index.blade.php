@extends('layouts.app', ['title' => 'Latihan & Tugasan Kelas - Sign Cilik'])

@section('content')
@php
    $totalExercises = $exercises->count();
    $activeCount = $exercises->where('is_active', true)->count();
    $totalAttempts = (int) $exercises->sum('attempts_count');
@endphp

<header class="sc-portal-header">
    <div>
        <a href="{{ route('guardian.dashboard') }}" class="sc-back-link">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Kelas Saya
        </a>
        <div class="sc-portal-header__title-row" style="margin-top: 6px;">
            <x-sc-icon name="tugasan" :size="32" />
            <h1 class="sc-portal-header__title">Tugasan &amp; Kuiz Kelas</h1>
        </div>
        <p class="sc-portal-header__subtitle">
            Cipta latihan pilihan jawapan, cabaran kamera AI atau ejaan perkataan khas untuk murid dalam kelas anda.
        </p>
    </div>

    <div class="sc-portal-header__actions">
        <a href="{{ route('guardian.exercises.create') }}" class="sc-btn-green">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Cipta Latihan Baharu
        </a>
    </div>
</header>

{{-- 3 SUMMARY KPI CARDS --}}
<section class="sc-kpi-grid--3" aria-label="Ringkasan tugasan kelas">
    <div class="sc-kpi-card--figma">
        <div class="sc-kpi-card__top">
            <span class="sc-kpi-card__label">Jumlah Tugasan</span>
            <span class="sc-kpi-card__tile"><x-sc-icon name="tugasan" :size="22" /></span>
        </div>
        <div class="sc-kpi-card__value">{{ $totalExercises }}</div>
        <div class="sc-kpi-card__sub">Set latihan dicipta oleh anda</div>
    </div>

    <div class="sc-kpi-card--figma">
        <div class="sc-kpi-card__top">
            <span class="sc-kpi-card__label">Tugasan Aktif</span>
            <span class="sc-kpi-card__tile sc-kpi-card__tile--green"><x-sc-icon name="pelajar-cemerlang" :size="22" /></span>
        </div>
        <div class="sc-kpi-card__value sc-kpi-card__value--green">{{ $activeCount }}</div>
        <div class="sc-kpi-card__sub">Dipaparkan kepada murid kelas</div>
    </div>

    <div class="sc-kpi-card--figma">
        <div class="sc-kpi-card__top">
            <span class="sc-kpi-card__label">Jumlah Percubaan</span>
            <span class="sc-kpi-card__tile sc-kpi-card__tile--gold"><x-sc-icon name="bintang-kuiz" :size="22" /></span>
        </div>
        <div class="sc-kpi-card__value sc-kpi-card__value--blue">{{ $totalAttempts }}</div>
        <div class="sc-kpi-card__sub">Rekod penghantaran kuiz murid</div>
    </div>
</section>

<section id="keputusan-kelas" aria-label="Senarai latihan dan keputusan kelas">
@if($exercises->isEmpty())
    <div class="sc-duo-card" style="text-align: center; padding: 48px 24px;">
        <div class="sc-kiko-tile" style="width: 72px; height: 72px;">
            <x-sc-icon name="tugasan" :size="44" />
        </div>
        <h2 style="font-family: var(--font-pixel); font-size: 1.45rem; font-weight: 500; color: var(--sc-navy); margin: 0 0 8px;">
            Belum Ada Tugasan Kelas
        </h2>
        <p style="color: var(--sc-muted); margin: 0 auto 22px; max-width: 48ch;">
            Mulakan dengan mencipta set latihan pertama untuk kelas anda. Murid boleh mencubanya terus daripada Pusat Kuiz.
        </p>
        <a href="{{ route('guardian.exercises.create') }}" class="sc-btn-green">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Cipta Latihan Pertama
        </a>
    </div>
@else
    <div class="sc-exercise-grid">
        @foreach($exercises as $ex)
            <article class="sc-duo-card sc-quiet-card--interactive sc-exercise-card {{ $ex->is_active ? '' : 'sc-exercise-card--hidden' }}">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <span class="sc-sky-pill">{{ $ex->typeLabel() }}</span>
                    @if($ex->is_active)
                        <span class="sc-green-pill">Aktif</span>
                    @else
                        <span class="sc-status-pill sc-status-pill--muted">Disembunyikan</span>
                    @endif
                </div>

                <h2 style="font-family: var(--font-pixel); font-size: 1.25rem; font-weight: 500; color: var(--sc-navy); margin: 2px 0 0;">
                    {{ $ex->title }}
                </h2>

                <div style="display: flex; gap: 8px; flex-wrap: wrap; font-size: 0.84rem; color: var(--sc-muted); font-weight: 700; font-variant-numeric: tabular-nums;">
                    <span><i class="fa-solid fa-list-check" aria-hidden="true"></i> {{ count($ex->items ?? []) }} soalan</span>
                    @if($ex->cameraCount() > 0)
                        <span style="color: var(--sc-green);">&bull; <i class="fa-solid fa-video" aria-hidden="true"></i> {{ $ex->cameraCount() }} kamera AI</span>
                    @endif
                    <span>&bull; {{ $ex->attempts_count }} percubaan</span>
                    @if($ex->attempts_count)
                        <span style="color: var(--sc-gold-text);">&bull; Purata {{ number_format($ex->attempts_avg_stars, 1) }} bintang</span>
                    @endif
                </div>

                <div style="margin-top: auto; padding-top: 8px; display: flex; gap: 8px; flex-wrap: wrap;">
                    <a href="{{ route('guardian.exercises.show', $ex) }}" class="btn sc-btn-sky btn-sm" style="flex: 1 1 130px;">
                        <i class="fa-solid fa-chart-simple" aria-hidden="true"></i> Keputusan <span class="visually-hidden">{{ $ex->title }}</span>
                    </a>
                    <form action="{{ route('guardian.exercises.toggle', $ex) }}" method="POST" style="margin: 0;">
                        @csrf @method('PATCH')
                        <button class="btn sc-btn-white btn-sm" type="submit">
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
