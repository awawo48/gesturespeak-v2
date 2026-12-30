@extends('layouts.admin', ['title' => 'Laporan & Analitik Kuiz — Sign Cilik'])

@section('content')
<div class="adm-duo-page">
    <header class="adm-duo-head">
        <div>
            <h1 class="adm-duo-head__title">Laporan &amp; Analitik Kuiz</h1>
            <p class="adm-duo-head__sub">Penguasaan merentas unit BIM, kadar siap kuiz, dan papan pendahulu kelas terbaik.</p>
        </div>

        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;" class="no-print">
            <nav class="adm-filter-pills" aria-label="Tapis tempoh laporan">
                <a href="{{ route('admin.reports', ['range' => '7d']) }}" class="adm-filter-pill {{ ($range ?? '30d') === '7d' ? 'active' : '' }}" @if(($range ?? '30d') === '7d') aria-current="page" @endif>7 Hari</a>
                <a href="{{ route('admin.reports', ['range' => '30d']) }}" class="adm-filter-pill {{ ($range ?? '30d') === '30d' ? 'active' : '' }}" @if(($range ?? '30d') === '30d') aria-current="page" @endif>30 Hari</a>
                <a href="{{ route('admin.reports', ['range' => 'all']) }}" class="adm-filter-pill {{ ($range ?? '30d') === 'all' ? 'active' : '' }}" @if(($range ?? '30d') === 'all') aria-current="page" @endif>Semua</a>
            </nav>
            <button type="button" onclick="window.print()" class="adm-duo-btn-sky">
                <i class="fa-solid fa-download" aria-hidden="true"></i> MUAT TURUN PDF
            </button>
        </div>
    </header>

    {{-- 3 KPI Cards (Figma Admin 04 · 222:245) --}}
    <section class="adm-duo-kpi-3" aria-label="Metrik kuiz keseluruhan">
        <article class="adm-duo-kpi adm-duo-kpi--stack">
            <div class="adm-duo-kpi__lbl">Kadar Lulus Kuiz (&ge;70%)</div>
            <div class="adm-duo-kpi__mid">
                <span class="adm-duo-kpi__val">{{ $completionRate }}%</span>
                <span class="adm-duo-pill adm-duo-pill--green">Aktif</span>
            </div>
            <div class="adm-duo-bar">
                <div class="adm-duo-bar__fill adm-duo-bar__fill--green" style="width: {{ max(6, min(100, $completionRate)) }}%;"></div>
            </div>
        </article>

        <article class="adm-duo-kpi adm-duo-kpi--stack">
            <div class="adm-duo-kpi__lbl">Purata Skor Kuiz</div>
            <div class="adm-duo-kpi__mid">
                <span class="adm-duo-kpi__val">{{ $avgQuizScore }}%</span>
                <span class="adm-duo-pill adm-duo-pill--sky">Sasaran 80%</span>
            </div>
            <div class="adm-duo-bar">
                <div class="adm-duo-bar__fill adm-duo-bar__fill--sky" style="width: {{ max(6, min(100, $avgQuizScore)) }}%;"></div>
            </div>
        </article>

        <article class="adm-duo-kpi adm-duo-kpi--stack">
            <div class="adm-duo-kpi__lbl">Sesi Kuiz Selesai</div>
            <div class="adm-duo-kpi__mid">
                <span class="adm-duo-kpi__val">{{ number_format($totalSessions) }}</span>
                <span class="adm-duo-pill adm-duo-pill--amber">
                    <x-sc-icon name="xp-kilat" :size="14" /> {{ number_format($totalQuizXp) }} XP
                </span>
            </div>
            <div class="adm-duo-bar">
                <div class="adm-duo-bar__fill adm-duo-bar__fill--amber" style="width: {{ $totalSessions > 0 ? 78 : 8 }}%;"></div>
            </div>
        </article>
    </section>

    {{-- 2-Col Analytics: Penguasaan Merentas Unit BIM + Kelas Terbaik (Figma Admin 04 · 222:245) --}}
    <div class="adm-duo-grid-2">
        <section class="adm-duo-card" aria-labelledby="unit-analytics-heading">
            <div class="adm-duo-card__head">
                <div>
                    <h2 id="unit-analytics-heading" class="adm-duo-card__title">Penguasaan Merentas {{ $unitAnalytics->count() }} Unit BIM</h2>
                    <p class="adm-duo-card__sub">Peratus murid mencapai tahap mahir bagi setiap unit kurikulum BIM</p>
                </div>
                <span class="adm-duo-pill adm-duo-pill--green">Purata: {{ $avgUnitMastery }}%</span>
            </div>

            <div class="adm-unit-list">
                @foreach($unitAnalytics as $idx => $unit)
                    <div class="adm-unit-row">
                        <div class="adm-unit-row__top">
                            <strong>Unit {{ $idx + 1 }} &middot; {{ $unit['name'] }}</strong>
                            <div class="adm-unit-row__right">
                                <span class="adm-duo-card__sub">{{ $unit['mastered_students'] }} murid mahir</span>
                                <span class="adm-duo-pill adm-duo-pill--{{ $unit['tone'] }}">{{ $unit['status'] }}</span>
                                <strong class="adm-unit-row__pct">{{ $unit['percent'] }}%</strong>
                            </div>
                        </div>
                        <div class="adm-duo-bar">
                            <div class="adm-duo-bar__fill adm-duo-bar__fill--{{ $unit['tone'] }}" style="width: {{ max(4, $unit['percent']) }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="adm-duo-card" aria-labelledby="top-classes-heading">
            <div class="adm-duo-card__head">
                <h2 id="top-classes-heading" class="adm-duo-card__title">
                    <x-sc-icon name="trofi" :size="20" /> Kelas Terbaik
                </h2>
                <span class="adm-duo-pill adm-duo-pill--amber">Papan Pendahulu</span>
            </div>

            <div class="adm-class-list">
                @forelse($topClasses as $idx => $cls)
                    <div class="adm-class-row {{ $idx === 0 ? 'is-gold' : ($idx === 1 ? 'is-sky' : '') }}">
                        <span class="adm-class-rank">#{{ $idx + 1 }}</span>
                        <div style="flex: 1; min-width: 0;">
                            <strong>{{ $cls['school_name'] }}</strong>
                            <div class="adm-duo-card__sub">{{ $cls['teacher_name'] }} &middot; {{ $cls['student_count'] }} murid</div>
                        </div>
                        <span class="adm-duo-pill adm-duo-pill--amber">
                            <x-sc-icon name="xp-kilat" :size="14" /> {{ number_format($cls['total_xp']) }} XP
                        </span>
                    </div>
                @empty
                    <p class="adm-duo-card__sub">Belum ada kelas guru aktif untuk papan pendahulu.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Prestasi Mengikut Format Penilaian (Figma Admin 04 · 222:245) --}}
    <section class="adm-duo-card" aria-labelledby="format-perf-heading">
        <div class="adm-duo-card__head">
            <div>
                <h2 id="format-perf-heading" class="adm-duo-card__title">Pecahan Mengikut Jenis Penilaian &amp; Arked</h2>
                <p class="adm-duo-card__sub">Agihan penyertaan merentas 3 format utama ({{ $rangeLabel ?? '30 Hari Terkini' }})</p>
            </div>
            <span class="adm-duo-pill adm-duo-pill--slate">{{ number_format($totalSessions + $totalExercises + $totalGames) }} jumlah sesi</span>
        </div>

        <div class="adm-duo-kpi-3">
            <div class="adm-format-card">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <x-sc-icon name="kamera-ai" :size="30" />
                    <div>
                        <strong>Kuiz Unit &amp; Kamera AI</strong>
                        <div class="adm-duo-card__sub">{{ $quizSharePct ?? 0 }}% bahagian &middot; {{ number_format($passedCount ?? 0) }} lulus</div>
                    </div>
                </div>
                <span class="adm-duo-pill adm-duo-pill--green">Mod Kuiz</span>
            </div>

            <div class="adm-format-card">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <x-sc-icon name="ucapan" :size="30" />
                    <div>
                        <strong>Latihan Khas Cikgu</strong>
                        <div class="adm-duo-card__sub">{{ number_format($totalExercises) }} cubaan ({{ $exerciseSharePct ?? 0 }}%)</div>
                    </div>
                </div>
                <span class="adm-duo-pill adm-duo-pill--sky">Mod Sekolah</span>
            </div>

            <div class="adm-format-card">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <x-sc-icon name="permainan" :size="30" />
                    <div>
                        <strong>Penembak Buih Bintang</strong>
                        <div class="adm-duo-card__sub">{{ number_format($totalGames) }} pusingan ({{ $gameSharePct ?? 0 }}%)</div>
                    </div>
                </div>
                <span class="adm-duo-pill adm-duo-pill--amber">Bonus XP</span>
            </div>
        </div>
    </section>
</div>
@endsection
