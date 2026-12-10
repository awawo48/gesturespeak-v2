@extends('layouts.admin', ['title' => 'Papan pemuka — Sign Cilik'])

@push('styles')
<style>
    .chart-toggle {
        display: inline-flex;
        padding: 3px;
        background: #f1f5f9;
        border: 2px solid var(--adm-border-quiet);
        border-radius: 10px;
        gap: 3px;
    }
    .chart-toggle-btn {
        border: none;
        background: transparent;
        color: var(--adm-text-muted);
        font-family: var(--adm-sans);
        font-size: 0.78rem;
        font-weight: 800;
        padding: 4px 11px;
        border-radius: 7px;
        cursor: pointer;
    }
    .chart-toggle-btn[aria-pressed="true"] {
        background: var(--adm-surface);
        color: var(--adm-accent);
        box-shadow: 0 2px 0 var(--adm-border-quiet);
    }
    .chart-readout {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 10px 14px;
        margin-bottom: 14px;
        border-radius: 12px;
        background: var(--adm-raised);
        border: 2px solid var(--adm-sky-lip);
        font-size: 0.82rem;
        color: var(--adm-text-secondary);
    }
    .mod-summary-strip {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 14px;
    }
    .mod-summary-item {
        padding: 10px 12px;
        border-radius: 12px;
        background: var(--adm-canvas);
        border: 2px solid var(--adm-border-quiet);
    }
    .mod-track {
        display: flex;
    }
    .mod-seg-steps, .mod-seg-dtw, .mod-seg-static {
        position: relative;
        z-index: 1;
        height: 100%;
    }
    .mod-seg-steps { background: var(--adm-pos); }
    .mod-seg-dtw { background: var(--adm-sky); }
    .mod-seg-static { background: var(--adm-navy); }
    .mod-legend {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        font-size: 0.76rem;
        font-weight: 700;
        color: var(--adm-text-muted);
    }
    .mod-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .mod-swatch {
        width: 9px;
        height: 9px;
        border-radius: 3px;
        display: inline-block;
    }
    .chart-figure { margin: 0; }
    .chart-svg {
        width: 100%;
        height: auto;
        display: block;
        overflow: visible;
    }
    .chart-axis-text {
        font-family: var(--adm-mono);
        font-size: 12px;
        fill: var(--adm-text-muted);
    }
    .chart-grid-line {
        stroke: var(--adm-hairline);
        stroke-width: 1.5;
    }
    .chart-point {
        cursor: pointer;
        transition: r 120ms var(--adm-ease);
    }
    .chart-point:hover { r: 6; }
    .chart-details {
        margin-top: 12px;
        border-top: 2px solid var(--adm-hairline);
        padding-top: 10px;
    }
    .chart-details summary {
        font-size: 0.82rem;
        font-weight: 800;
        color: var(--adm-accent);
        cursor: pointer;
        list-style: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .chart-details summary::-webkit-details-marker { display: none; }
    @media (max-width: 520px) {
        .mod-summary-strip { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
@php
    $days = $dailyActivity ?? collect();
    $sTotals = $sampleTotals ?? ['steps' => 0, 'sequence' => 0, 'static' => 0];
    $totalSamplesAll = (int) $sTotals['steps'] + (int) $sTotals['sequence'] + (int) $sTotals['static'];
    $readySignsTotal = (int) collect($moduleReadiness)->sum('ready');
    $totalSignsCatalog = max(0, (int) ($stats['total_signs'] ?? 0));
    $aiReadinessPct = $totalSignsCatalog > 0 ? (int) round(($readySignsTotal / $totalSignsCatalog) * 100) : 0;
    $sumQuizzes7d = (int) $days->sum('quizzes');
    $sumSamples7d = (int) $days->sum('samples');
    $avgDays = $days->filter(fn ($d) => $d['avg_pct'] !== null);
    $avgScore7d = $avgDays->isNotEmpty() ? (int) round($avgDays->avg('avg_pct')) : null;
    $approvedTeachers = (int) ($stats['approved_teachers'] ?? 0);
    $maxTeachers = max(1, (int) ($stats['max_teachers'] ?? 5));
    $pendingTeachers = (int) ($stats['pending_teachers'] ?? 0);
    $teacherQuotaFull = $approvedTeachers >= $maxTeachers;
    $teacherQuotaPct = min(100, (int) round(($approvedTeachers / $maxTeachers) * 100));
@endphp

<div class="adm-page-head">
    <div>
        <div class="adm-eyebrow">Pentadbiran sistem</div>
        <h1>Papan pemuka pentadbir</h1>
        <p class="adm-page-sub">Ringkasan pelajar, kuota guru, katalog Bahasa Isyarat Malaysia dan liputan model AI</p>
    </div>

    <div class="adm-page-actions">
        <a href="{{ route('admin.ai.studio') }}" class="btn btn-sky btn-sm">
            Studio AI &rarr;
        </a>
        <a href="{{ route('admin.signs') }}" class="btn btn-primary btn-sm">
            + Urus katalog BIM
        </a>
    </div>
</div>

{{-- Pending Teacher Verification Banner --}}
@if($pendingTeachers > 0)
    <div class="adm-notice" role="status">
        <div class="adm-notice-main">
            <span class="adm-dot adm-dot--warn" aria-hidden="true"></span>
            <span><strong>{{ $pendingTeachers }} akaun guru baharu</strong> menunggu pengesahan kad guru &amp; kelulusan pentadbir</span>
        </div>
        <a href="{{ route('admin.users', ['role' => 'teacher', 'status' => 'pending']) }}" class="btn btn-primary btn-sm">
            Semak sekarang &rarr;
        </a>
    </div>
@endif

@if(($stats['pending_transfer_requests'] ?? 0) > 0)
    <div class="adm-notice" role="status">
        <div class="adm-notice-main">
            <span class="adm-dot adm-dot--warn" aria-hidden="true"></span>
            <span><strong>{{ $stats['pending_transfer_requests'] }} permohonan pertukaran guru</strong> menunggu kelulusan pentadbir</span>
        </div>
        <a href="{{ route('admin.users') }}#transfer-requests" class="btn btn-sky btn-sm">
            Semak permohonan &rarr;
        </a>
    </div>
@endif

{{-- 4 Duolingo KPI Cards (Figma Admin 01: Pelajar, Guru Aktif/Kuota, Katalog BIM, Ketepatan AI) --}}
<div class="dash-metrics">
    <div class="dash-metric">
        <div class="dash-metric-top">
            <span class="dash-metric-label">Pelajar</span>
            <span class="dash-metric-icon" aria-hidden="true"><x-sc-icon name="pelajar" size="22" /></span>
        </div>
        <div class="dash-metric-val">{{ number_format($stats['total_students']) }}</div>
        <div class="dash-metric-sub dash-metric-sub--pos">
            {{ number_format($stats['total_practices'] ?? 0) }} latihan &middot; {{ number_format($stats['total_mastered'] ?? 0) }} dikuasai
        </div>
    </div>

    <div class="dash-metric">
        <div class="dash-metric-top">
            <span class="dash-metric-label">Guru Aktif / Kuota</span>
            <span class="dash-metric-icon {{ $teacherQuotaFull ? 'dash-metric-icon--amber' : 'dash-metric-icon--emerald' }}" aria-hidden="true"><x-sc-icon name="guru" size="22" /></span>
        </div>
        <div class="dash-metric-val">{{ $approvedTeachers }}<span class="adm-kpi-unit">/ {{ $maxTeachers }}</span></div>
        <div class="adm-progress-track adm-progress-track--sm" style="margin: 6px 0 8px;">
            <div class="adm-progress-fill {{ $teacherQuotaFull ? 'adm-progress-fill--warn' : 'adm-progress-fill--ok' }}" style="width: {{ $teacherQuotaPct }}%;"></div>
        </div>
        <div class="dash-metric-sub {{ $pendingTeachers > 0 || $teacherQuotaFull ? 'dash-metric-sub--warn' : 'dash-metric-sub--pos' }}">
            @if($pendingTeachers > 0)
                {{ $pendingTeachers }} menunggu kelulusan
            @elseif($teacherQuotaFull)
                Kuota guru penuh
            @else
                {{ $maxTeachers - $approvedTeachers }} slot guru tersedia
            @endif
        </div>
    </div>

    <div class="dash-metric">
        <div class="dash-metric-top">
            <span class="dash-metric-label">Katalog BIM</span>
            <span class="dash-metric-icon" aria-hidden="true"><x-sc-icon name="buku" size="22" /></span>
        </div>
        <div class="dash-metric-val">{{ number_format($stats['total_signs']) }}</div>
        <div class="dash-metric-sub dash-metric-sub--accent">
            {{ $readySignsTotal }}/{{ $stats['total_signs'] }} sedia sampel AI
        </div>
    </div>

    <div class="dash-metric">
        <div class="dash-metric-top">
            <span class="dash-metric-label">Ketepatan AI</span>
            <span class="dash-metric-icon dash-metric-icon--emerald" aria-hidden="true"><x-sc-icon name="kamera-ai" size="22" /></span>
        </div>
        <div class="dash-metric-val">{{ $aiReadinessPct }}%</div>
        <div class="dash-metric-sub {{ $aiReadinessPct >= 80 ? 'dash-metric-sub--pos' : 'dash-metric-sub--accent' }}">
            {{ number_format($totalSamplesAll) }} sampel &middot; {{ number_format($sumQuizzes7d) }} kuiz (7h)
        </div>
    </div>
</div>

<div class="dash-main-grid">
    {{-- Left Column: Katalog Isyarat & Ketepatan AI + 7-Day Activity Chart --}}
    <div style="display: flex; flex-direction: column; gap: 20px; min-width: 0;">
        <div class="adm-card adm-card-flush">
            <div class="adm-card-head" style="padding: 20px 20px 14px; margin-bottom: 0; border-bottom: 2px solid var(--adm-hairline);">
                <div>
                    <h2 class="adm-card-title">Katalog Isyarat &amp; Ketepatan AI</h2>
                    <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-top: 2px;">
                        Liputan data AI mengikut modul BIM &middot; perbandingan isyarat yang sudah mempunyai sampel latihan kamera
                    </div>
                </div>
                <a href="{{ route('admin.signs') }}" class="btn btn-outline btn-sm">Urus katalog &rarr;</a>
            </div>

            <div style="padding: 16px 20px 0;">
                <div class="mod-summary-strip">
                    <div class="mod-summary-item">
                        <div style="font-size: 0.74rem; font-weight: 800; color: var(--adm-text-muted);">Urutan Langkah</div>
                        <div class="adm-mono" style="color: var(--adm-pos); font-size: 1.15rem;">{{ number_format($sTotals['steps']) }} sampel</div>
                    </div>
                    <div class="mod-summary-item">
                        <div style="font-size: 0.74rem; font-weight: 800; color: var(--adm-text-muted);">Klip Dinamik (DTW)</div>
                        <div class="adm-mono" style="color: var(--adm-accent); font-size: 1.15rem;">{{ number_format($sTotals['sequence']) }} klip</div>
                    </div>
                    <div class="mod-summary-item">
                        <div style="font-size: 0.74rem; font-weight: 800; color: var(--adm-text-muted);">Pegun Statik (KNN)</div>
                        <div class="adm-mono" style="color: var(--adm-ink); font-size: 1.15rem;">{{ number_format($sTotals['static']) }} sampel</div>
                    </div>
                </div>
            </div>

            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Modul BIM</th>
                        <th>Liputan sampel</th>
                        <th style="text-align: right;">Sedia AI</th>
                        <th style="text-align: right;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($moduleReadiness as $mod)
                        @php
                            $t = max(1, $mod['total']);
                            $pSteps = round(($mod['steps'] / $t) * 100, 1);
                            $pDtw = round(($mod['dtw'] / $t) * 100, 1);
                            $pStatic = round(($mod['static'] / $t) * 100, 1);
                            $readyPct = (int) round(($mod['ready'] / $t) * 100);
                            $isComplete = $mod['total'] > 0 && $mod['missing'] === 0;
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight: 800; color: var(--adm-ink);">{{ $mod['name'] }}</div>
                                <div style="font-size: 0.75rem; color: var(--adm-text-muted);">
                                    {{ $mod['steps'] }} langkah &middot; {{ $mod['dtw'] }} DTW &middot; {{ $mod['static'] }} statik
                                </div>
                            </td>
                            <td style="min-width: 160px;">
                                <div class="adm-progress-track mod-track" title="{{ $mod['name'] }}: {{ $mod['steps'] }} langkah, {{ $mod['dtw'] }} DTW, {{ $mod['static'] }} statik, {{ $mod['missing'] }} belum dirakam">
                                    @if($pSteps > 0)<div class="mod-seg-steps" style="width: {{ $pSteps }}%;"></div>@endif
                                    @if($pDtw > 0)<div class="mod-seg-dtw" style="width: {{ $pDtw }}%;"></div>@endif
                                    @if($pStatic > 0)<div class="mod-seg-static" style="width: {{ $pStatic }}%;"></div>@endif
                                </div>
                            </td>
                            <td class="adm-mono" style="text-align: right; white-space: nowrap; color: var(--adm-ink);">
                                {{ $mod['ready'] }}/{{ $mod['total'] }} <span style="color: var(--adm-text-muted);">({{ $readyPct }}%)</span>
                            </td>
                            <td style="text-align: right;">
                                @if($isComplete)
                                    <span class="adm-pill adm-pill--ok"><span class="adm-dot adm-dot--ok"></span>Aktif</span>
                                @else
                                    <span class="adm-pill adm-pill--warn"><span class="adm-dot adm-dot--warn"></span>Perlu sampel</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 1.5rem; color: var(--adm-text-muted);">
                                Belum ada modul BIM didaftarkan
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Interactive 7-Day Line/Bar Chart --}}
        @php
            $maxY = max(4, (int) $days->max(fn ($d) => max($d['quizzes'], $d['samples'])));
            $stepY = max(1, (int) ceil($maxY / 4));
            $topY = $stepY * 4;
            $w = 640; $h = 205;
            $padL = 34; $padR = 20; $padT = 14; $padB = 28;
            $plotW = $w - $padL - $padR;
            $plotH = $h - $padT - $padB;
            $nPts = max(2, $days->count());
            $ptQuiz = [];
            $ptSample = [];
            foreach ($days->values() as $idx => $d) {
                $x = round($padL + ($idx / ($nPts - 1)) * $plotW, 1);
                $yQ = round($padT + $plotH - ($d['quizzes'] / $topY) * $plotH, 1);
                $yS = round($padT + $plotH - ($d['samples'] / $topY) * $plotH, 1);
                $hQ = round(($d['quizzes'] / $topY) * $plotH, 1);
                $hS = round(($d['samples'] / $topY) * $plotH, 1);
                $ptQuiz[] = ['x' => $x, 'y' => $yQ, 'h' => $hQ, 'val' => $d['quizzes'], 'label' => $d['label'], 'date' => $d['date'], 'avg' => $d['avg_pct']];
                $ptSample[] = ['x' => $x, 'y' => $yS, 'h' => $hS, 'val' => $d['samples'], 'label' => $d['label'], 'date' => $d['date']];
            }
            $quizLinePts = collect($ptQuiz)->map(fn ($p) => $p['x'].','.$p['y'])->implode(' ');
            $sampleLinePts = collect($ptSample)->map(fn ($p) => $p['x'].','.$p['y'])->implode(' ');
            $baseY = $padT + $plotH;
            $quizAreaPts = $ptQuiz
                ? ($ptQuiz[0]['x'].','.$baseY.' '.$quizLinePts.' '.$ptQuiz[count($ptQuiz) - 1]['x'].','.$baseY)
                : '';
            $daysJson = $days->values()->toJson();
        @endphp

        <div class="adm-card" x-data="{ chartMode: 'line', activeDay: null, daysData: {{ $daysJson }} }">
            <div class="adm-card-head">
                <div>
                    <h2 class="adm-card-title">Analisis aktiviti 7 hari terkini</h2>
                    <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-top: 2px;">
                        Pantauan sesi kuiz harian murid dan kutipan sampel kamera AI
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <div class="mod-legend">
                        <span class="mod-legend-item"><span class="mod-swatch" style="background: var(--adm-accent);"></span>Sesi kuiz</span>
                        <span class="mod-legend-item"><span class="mod-swatch" style="background: var(--adm-pos);"></span>Sampel AI</span>
                    </div>
                    <div class="chart-toggle" role="group" aria-label="Mod paparan carta">
                        <button type="button" class="chart-toggle-btn" :aria-pressed="(chartMode === 'line').toString()" @click="chartMode = 'line'">Garis</button>
                        <button type="button" class="chart-toggle-btn" :aria-pressed="(chartMode === 'bar').toString()" @click="chartMode = 'bar'">Bar</button>
                    </div>
                </div>
            </div>

            <div class="chart-readout" aria-live="polite">
                <template x-if="activeDay === null">
                    <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap; width: 100%; justify-content: space-between;">
                        <span><strong>Ringkasan 7 hari:</strong> <span class="adm-mono">{{ $sumQuizzes7d }}</span> kuiz &middot; <span class="adm-mono">{{ $sumSamples7d }}</span> sampel AI</span>
                        <span>Purata skor kuiz: <strong class="adm-mono" style="color: var(--adm-ink);">{{ $avgScore7d !== null ? $avgScore7d.'%' : 'Tiada rekod' }}</strong></span>
                    </div>
                </template>
                <template x-if="activeDay !== null">
                    <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap; width: 100%; justify-content: space-between;">
                        <span><strong x-text="daysData[activeDay].date + ' (' + daysData[activeDay].label + ')'"></strong></span>
                        <span>
                            Kuiz: <strong class="adm-mono" style="color: var(--adm-accent);" x-text="daysData[activeDay].quizzes"></strong> &middot;
                            Sampel AI: <strong class="adm-mono" style="color: var(--adm-pos);" x-text="daysData[activeDay].samples"></strong> &middot;
                            Skor: <strong class="adm-mono" x-text="daysData[activeDay].avg_pct !== null ? daysData[activeDay].avg_pct + '%' : '—'"></strong>
                        </span>
                    </div>
                </template>
            </div>

            <figure class="chart-figure">
                <svg class="chart-svg" viewBox="0 0 {{ $w }} {{ $h }}" role="img" aria-labelledby="activity-chart-title activity-chart-desc" @mouseleave="activeDay = null">
                    <title id="activity-chart-title">Carta aktiviti harian 7 hari terkini</title>
                    <desc id="activity-chart-desc">Perbandingan bilangan sesi kuiz murid ({{ $sumQuizzes7d }} keseluruhan) dan sampel AI direkod ({{ $sumSamples7d }} keseluruhan) sepanjang 7 hari terkini.</desc>

                    @for($tick = 0; $tick <= 4; $tick++)
                        @php
                            $valTick = $tick * $stepY;
                            $yTick = round($padT + $plotH - ($valTick / $topY) * $plotH, 1);
                        @endphp
                        <line x1="{{ $padL }}" y1="{{ $yTick }}" x2="{{ $w - $padR }}" y2="{{ $yTick }}" class="chart-grid-line" />
                        <text x="{{ $padL - 8 }}" y="{{ $yTick + 4 }}" text-anchor="end" class="chart-axis-text">{{ $valTick }}</text>
                    @endfor

                    <g x-show="chartMode === 'line'">
                        @if($quizAreaPts)
                            <polygon points="{{ $quizAreaPts }}" fill="rgba(3, 105, 161, 0.12)" />
                            <polyline fill="none" stroke="#0369a1" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" points="{{ $quizLinePts }}" />
                        @endif
                        @if($sampleLinePts)
                            <polyline fill="none" stroke="#15803d" stroke-width="2" stroke-dasharray="5 4" stroke-linejoin="round" stroke-linecap="round" points="{{ $sampleLinePts }}" />
                        @endif
                        @foreach($ptQuiz as $i => $pq)
                            @php $ps = $ptSample[$i]; @endphp
                            <circle cx="{{ $ps['x'] }}" cy="{{ $ps['y'] }}" r="4" fill="#15803d" stroke="#ffffff" stroke-width="1.5" class="chart-point">
                                <title>{{ $ps['date'] }}: {{ $ps['val'] }} sampel AI</title>
                            </circle>
                            <circle cx="{{ $pq['x'] }}" cy="{{ $pq['y'] }}" r="4.5" fill="#0369a1" stroke="#ffffff" stroke-width="1.5" class="chart-point">
                                <title>{{ $pq['date'] }}: {{ $pq['val'] }} kuiz{{ $pq['avg'] !== null ? ' (purata '.$pq['avg'].'%)' : '' }}</title>
                            </circle>
                        @endforeach
                    </g>

                    <g x-show="chartMode === 'bar'" style="display: none;">
                        @foreach($ptQuiz as $i => $pq)
                            @php
                                $ps = $ptSample[$i];
                                $qH = $pq['val'] > 0 ? max(4, $pq['h']) : 2;
                                $sH = $ps['val'] > 0 ? max(4, $ps['h']) : 2;
                            @endphp
                            <rect x="{{ $pq['x'] - 13 }}" y="{{ $baseY - $qH }}" width="11" height="{{ $qH }}" rx="3" fill="{{ $pq['val'] > 0 ? '#0369a1' : '#e2e8f0' }}">
                                <title>{{ $pq['date'] }}: {{ $pq['val'] }} kuiz</title>
                            </rect>
                            <rect x="{{ $ps['x'] + 2 }}" y="{{ $baseY - $sH }}" width="11" height="{{ $sH }}" rx="3" fill="{{ $ps['val'] > 0 ? '#15803d' : '#e2e8f0' }}">
                                <title>{{ $ps['date'] }}: {{ $ps['val'] }} sampel AI</title>
                            </rect>
                        @endforeach
                    </g>

                    @foreach($ptQuiz as $i => $pq)
                        <text x="{{ $pq['x'] }}" y="{{ $h - 6 }}" text-anchor="middle" class="chart-axis-text">{{ $pq['label'] }}</text>
                        <rect x="{{ $pq['x'] - 30 }}" y="{{ $padT }}" width="60" height="{{ $plotH }}" fill="transparent" style="cursor: pointer;"
                              tabindex="0" role="button" aria-label="Ringkasan {{ $pq['date'] }}: {{ $pq['val'] }} kuiz, {{ $ptSample[$i]['val'] }} sampel AI"
                              @mouseenter="activeDay = {{ $i }}" @focus="activeDay = {{ $i }}" />
                    @endforeach
                </svg>
                <figcaption class="adm-page-sub" style="margin-top: 6px; font-size: 0.78rem;">
                    Arahkan penunjuk pada graf untuk butiran harian, atau tukar paparan antara graf garis dan bar
                </figcaption>

                <details class="chart-details">
                    <summary>Lihat jadual data 7 hari</summary>
                    <div class="adm-card-flush" tabindex="0" role="region" aria-label="Jadual data aktiviti 7 hari terkini" style="margin-top: 10px; border: 2px solid var(--adm-border-quiet); border-radius: 12px;">
                        <table class="adm-table">
                            <caption style="padding: 8px 14px; font-size: 0.78rem; color: var(--adm-text-muted); text-align: left; caption-side: top;">Ringkasan harian kuiz dan sampel AI</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Tarikh</th>
                                    <th scope="col" style="text-align: right;">Sesi kuiz</th>
                                    <th scope="col" style="text-align: right;">Purata skor</th>
                                    <th scope="col" style="text-align: right;">Sampel AI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($days as $d)
                                    <tr>
                                        <th scope="row" style="font-weight: 700; color: var(--adm-ink);">{{ $d['date'] }} ({{ $d['label'] }})</th>
                                        <td class="adm-mono" style="text-align: right;">{{ $d['quizzes'] }}</td>
                                        <td class="adm-mono" style="text-align: right; color: var(--adm-text-muted);">{{ $d['avg_pct'] !== null ? $d['avg_pct'].'%' : '—' }}</td>
                                        <td class="adm-mono" style="text-align: right;">{{ $d['samples'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </figure>
        </div>
    </div>

    {{-- Right Column: Dark Navy Studio AI Focal Card + Tindakan Pantas + Murid & Kuiz Terkini --}}
    <div style="display: flex; flex-direction: column; gap: 20px; min-width: 0;">
        <section class="adm-focal-card" aria-label="Studio Latihan AI">
            <div class="adm-focal-head">
                <span class="adm-focal-icon" aria-hidden="true">
                    <x-sc-icon name="kamera-ai" size="26" />
                </span>
                <div>
                    <h2 class="adm-focal-title">Studio Latihan AI</h2>
                    <div class="adm-focal-sub">Latihan kamera &amp; model BIM masa nyata</div>
                </div>
            </div>

            <div class="adm-focal-progress-meta">
                <span>Liputan kurikulum AI</span>
                <span class="adm-mono" style="color: var(--adm-sky-light);">{{ $aiReadinessPct }}% ({{ $readySignsTotal }}/{{ $stats['total_signs'] }})</span>
            </div>
            <div class="adm-progress-track adm-progress-track--dark" title="Liputan model AI: {{ $aiReadinessPct }}%">
                <div class="adm-progress-fill adm-progress-fill--sky" style="width: {{ $aiReadinessPct }}%;"></div>
            </div>

            <div class="adm-focal-metrics">
                <div class="adm-focal-metric-box">
                    <div class="adm-focal-metric-label">Sampel direkod</div>
                    <div class="adm-focal-metric-val">{{ number_format($totalSamplesAll) }}</div>
                </div>
                <div class="adm-focal-metric-box">
                    <div class="adm-focal-metric-label">Purata skor (7h)</div>
                    <div class="adm-focal-metric-val adm-focal-metric-val--sun">{{ $avgScore7d !== null ? $avgScore7d.'%' : '—' }}</div>
                </div>
            </div>

            <a href="{{ route('admin.ai.studio') }}" class="btn btn-accent adm-focal-cta">
                Buka Studio Latihan AI &rarr;
            </a>
        </section>

        {{-- Quick Actions Card --}}
        <div class="adm-card">
            <div class="adm-card-head" style="margin-bottom: 12px;">
                <h2 class="adm-card-title">Tindakan Pantas</h2>
                <span class="adm-pill {{ $teacherQuotaFull ? 'adm-pill--warn' : 'adm-pill--ok' }}">
                    <span class="adm-dot {{ $teacherQuotaFull ? 'adm-dot--warn' : 'adm-dot--ok' }}"></span>
                    <span class="adm-mono">{{ $approvedTeachers }}/{{ $maxTeachers }}</span> guru
                </span>
            </div>

            <div class="adm-quick-grid">
                <a href="{{ route('admin.users') }}" class="adm-quick-tile">
                    <x-sc-icon name="guru" size="20" />
                    <span>Urus Pengguna</span>
                </a>
                <a href="{{ route('admin.signs') }}" class="adm-quick-tile">
                    <x-sc-icon name="buku" size="20" />
                    <span>Katalog BIM</span>
                </a>
                <a href="{{ route('admin.students') }}" class="adm-quick-tile">
                    <x-sc-icon name="pelajar" size="20" />
                    <span>Profil Pelajar</span>
                </a>
                <a href="{{ route('admin.ai.studio') }}" class="adm-quick-tile">
                    <x-sc-icon name="kamera-ai" size="20" />
                    <span>Studio AI</span>
                </a>
            </div>
        </div>

        {{-- Recent Students with Pixel Avatars --}}
        <div class="adm-card">
            <div class="adm-card-head">
                <h2 class="adm-card-title">Murid terkini</h2>
                <a href="{{ route('admin.students') }}" style="color: var(--adm-accent); font-size: 0.82rem; font-weight: 800; text-decoration: none;">
                    Lihat semua &rarr;
                </a>
            </div>

            @forelse($recentStudents as $student)
                <div class="adm-list-row">
                    <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                        <span class="adm-student-avatar" style="background: {{ $student->avatarBg() }};" aria-hidden="true">
                            <img src="{{ $student->avatarUrl() }}" alt="" loading="lazy">
                        </span>
                        <div style="min-width: 0;">
                            <a href="{{ route('admin.students.show', $student) }}" style="font-weight: 800; color: var(--adm-ink); text-decoration: none; font-size: 0.88rem;">
                                {{ $student->name }}
                            </a>
                            <div style="font-size: 0.75rem; color: var(--adm-text-muted); margin-top: 2px;">
                                <span class="adm-mono">{{ $student->student_code }}</span> &middot; {{ $student->guardians->count() }} penjaga
                            </div>
                        </div>
                    </div>
                    <span class="adm-pill adm-pill--warn">
                        <span class="adm-mono">{{ $student->stars }}</span> ★
                    </span>
                </div>
            @empty
                <p style="color: var(--adm-text-muted); font-size: 0.85rem; margin: 0;">Belum ada murid didaftarkan</p>
            @endforelse
        </div>

        {{-- Recent Quiz Activity --}}
        <div class="adm-card">
            <div class="adm-card-head">
                <h2 class="adm-card-title">Aktiviti kuiz terkini</h2>
            </div>

            @forelse($recentQuizzes as $q)
                @php
                    $qPct = $q->total > 0 ? round(($q->score / $q->total) * 100) : 0;
                @endphp
                <div class="adm-list-row">
                    <div style="min-width: 0;">
                        <div style="font-weight: 800; color: var(--adm-ink); font-size: 0.88rem;">{{ $q->student->name ?? 'Murid' }}</div>
                        <div style="font-size: 0.75rem; color: var(--adm-text-muted); margin-top: 2px;">
                            {{ $q->category->name ?? 'Umum' }} &middot; {{ $q->created_at->diffForHumans() }}
                        </div>
                    </div>
                    <span class="adm-pill {{ $qPct >= 75 ? 'adm-pill--ok' : 'adm-pill--warn' }}">
                        <span class="adm-dot {{ $qPct >= 75 ? 'adm-dot--ok' : 'adm-dot--warn' }}"></span>
                        <span class="adm-mono">{{ $q->score }}/{{ $q->total }}</span>
                    </span>
                </div>
            @empty
                <p style="color: var(--adm-text-muted); font-size: 0.85rem; margin: 0;">Belum ada aktiviti kuiz</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
