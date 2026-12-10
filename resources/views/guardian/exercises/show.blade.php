@extends('layouts.app', ['title' => $exercise->title.' - Keputusan - Sign Cilik'])

@section('content')
@php
    $attemptCount = $attempts->count();
    $avgPct = $attemptCount > 0
        ? (int) round($attempts->avg(fn ($a) => $a->total > 0 ? ($a->score / $a->total) * 100 : 0))
        : null;
    $avgStars = $attemptCount > 0 ? number_format($attempts->avg('stars'), 1) : '-';
@endphp

<header class="sc-portal-header" style="margin-bottom: 18px;">
    <div>
        <a href="{{ route('guardian.exercises.index') }}" class="sc-back-link">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Senarai Tugasan
        </a>
        <div class="sc-portal-header__title-row" style="margin-top: 6px;">
            <x-sc-icon name="trofi" :size="30" />
            <h1 class="sc-portal-header__title">{{ $exercise->title }}</h1>
        </div>
        <p style="color: var(--sc-muted); margin: 8px 0 0; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-weight: 700;">
            <span class="sc-sky-pill">{{ $exercise->typeLabel() }}</span>
            <span>&bull; {{ count($words) }} soalan</span>
            @if($exercise->cameraCount() > 0)
                <span class="sc-green-pill"><i class="fa-solid fa-video" aria-hidden="true"></i> {{ $exercise->cameraCount() }} soalan kamera AI</span>
            @endif
        </p>
    </div>

    <div class="sc-portal-header__actions">
        <a href="{{ route('guardian.exercises.create') }}" class="sc-btn-green">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Tugasan Baharu
        </a>
    </div>
</header>

{{-- 3 RESULT KPI CARDS --}}
<section class="sc-kpi-grid--3" aria-label="Ringkasan keputusan tugasan">
    <div class="sc-kpi-card--figma">
        <div class="sc-kpi-card__top">
            <span class="sc-kpi-card__label">Percubaan Murid</span>
            <span class="sc-kpi-card__tile"><x-sc-icon name="pelajar" :size="22" /></span>
        </div>
        <div class="sc-kpi-card__value">{{ $attemptCount }}</div>
        <div class="sc-kpi-card__sub">Rekod jawapan dihantar</div>
    </div>

    <div class="sc-kpi-card--figma">
        <div class="sc-kpi-card__top">
            <span class="sc-kpi-card__label">Purata Skor</span>
            <span class="sc-kpi-card__tile sc-kpi-card__tile--green"><x-sc-icon name="pelajar-cemerlang" :size="22" /></span>
        </div>
        <div class="sc-kpi-card__value sc-kpi-card__value--blue">{{ $avgPct !== null ? $avgPct.'%' : '-' }}</div>
        <div class="sc-kpi-card__sub">Ketepatan keseluruhan kelas</div>
    </div>

    <div class="sc-kpi-card--figma">
        <div class="sc-kpi-card__top">
            <span class="sc-kpi-card__label">Purata Bintang</span>
            <span class="sc-kpi-card__tile sc-kpi-card__tile--gold"><x-sc-icon name="bintang-kuiz" :size="22" /></span>
        </div>
        <div class="sc-kpi-card__value sc-kpi-card__value--warn">{{ $avgStars }} / 3</div>
        <div class="sc-kpi-card__sub">Penilaian pencapaian murid</div>
    </div>
</section>

{{-- QUESTION CHIPS --}}
<section class="sc-duo-card" style="margin-bottom: 20px;" aria-label="Senarai item soalan">
    <h2 class="sc-section-heading" style="margin-bottom: 10px;">
        <x-sc-icon name="buku" :size="20" />
        <span>Item Soalan Dalam Tugasan</span>
    </h2>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        @foreach(($questionSummary ?? []) as $qItem)
            <span class="ex-q-chip {{ !empty($qItem['camera']) ? 'ex-q-chip--cam' : '' }}">
                @if(!empty($qItem['camera']))
                    <i class="fa-solid fa-video" aria-hidden="true"></i>
                @endif
                <span>{{ $qItem['word'] }}</span>
            </span>
        @endforeach
    </div>
</section>

{{-- STUDENT RESULTS TABLE --}}
<section class="sc-table-card" aria-label="Keputusan murid">
    <div class="sc-table-card__head">
        <h2 class="sc-section-heading" style="margin: 0;">
            <x-sc-icon name="bintang-kuiz" :size="22" />
            <span>Keputusan Murid</span>
        </h2>
        <span class="sc-sky-pill">{{ $attemptCount }} penghantaran</span>
    </div>

    <div style="overflow-x: auto;">
        <table class="sc-data-table">
            <thead>
                <tr>
                    <th>Murid</th>
                    <th>Skor</th>
                    <th>Bintang</th>
                    <th>Masa</th>
                    <th style="text-align: right;">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attempts as $a)
                    @php
                        $pct = $a->total > 0 ? (int) round(($a->score / $a->total) * 100) : 0;
                    @endphp
                    <tr>
                        <td style="font-weight: 800; color: var(--sc-navy);">
                            <span style="display: inline-flex; align-items: center; gap: 10px;">
                                @if($a->student)
                                    <x-sc-avatar :student="$a->student" :size="32" />
                                @endif
                                <span>{{ $a->student?->name ?? '-' }}</span>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span class="sc-num-pixel" style="color: var(--sc-navy);">{{ $a->score }}/{{ $a->total }}</span>
                                <span class="{{ $pct >= 80 ? 'sc-green-pill' : ($pct >= 50 ? 'sc-sky-pill' : 'sc-danger-pill') }}">{{ $pct }}%</span>
                            </div>
                        </td>
                        <td>
                            @if($a->stars > 0)
                                <span style="display: inline-flex; align-items: center; gap: 2px;" aria-label="{{ $a->stars }} bintang">
                                    @for($i = 0; $i < $a->stars; $i++)
                                        <x-sc-icon name="bintang-kuiz" :size="16" />
                                    @endfor
                                </span>
                            @else
                                <span style="color: var(--sc-muted);">-</span>
                            @endif
                        </td>
                        <td style="color: var(--sc-muted);">{{ $a->created_at->diffForHumans() }}</td>
                        <td style="text-align: right;">
                            @if($a->student)
                                <a href="{{ route('guardian.child.show', $a->student) }}#ulasan-guru" class="btn sc-btn-sky btn-sm">
                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Hantar Nota
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 36px 20px; color: var(--sc-muted);">
                            Belum ada murid yang mencuba latihan ini. Pastikan status latihan aktif supaya murid dapat melihatnya di Pusat Kuiz.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- TEACHER GUIDANCE NOTES CARD --}}
<section class="sc-duo-card" style="background: #f0f9ff; border-color: #7dd3fc; margin-bottom: 24px;" aria-label="Panduan tindakan susulan guru">
    <h2 class="sc-section-heading" style="color: var(--sc-sky); margin-bottom: 8px;">
        <x-sc-icon name="guru" :size="22" />
        <span>Nota &amp; Tindakan Susulan Guru</span>
    </h2>
    <p style="margin: 0; font-size: 0.9rem; color: var(--sc-ink); line-height: 1.55;">
        @if($attemptCount === 0)
            Kongsi tajuk tugasan <strong>{{ $exercise->title }}</strong> bersama murid semasa sesi kelas atau catatkan dalam <strong>Pesanan Cikgu</strong> di halaman laporan murid supaya ibu bapa dapat membimbing latihan di rumah.
        @elseif($avgPct !== null && $avgPct < 60)
            Purata skor kelas bagi tugasan ini ialah <strong>{{ $avgPct }}%</strong>. Cadangan: ulang demonstrasi isyarat yang sukar bersama kelas dan gunakan butang <strong>Hantar Nota</strong> untuk menetapkan modul fokus mingguan kepada murid yang memerlukan bimbingan tambahan.
        @else
            Prestasi kelas amat memberangsangkan dengan purata skor <strong>{{ $avgPct }}%</strong>! Anda boleh menghantar pujian melalui butang <strong>Hantar Nota</strong> atau mencipta set cabaran kamera AI seterusnya untuk meningkatkan penguasaan murid.
        @endif
    </p>
</section>
@endsection
