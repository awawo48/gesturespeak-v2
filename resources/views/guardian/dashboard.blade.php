@extends('layouts.app', ['title' => (Auth::user()->isTeacher() ? 'Portal Guru' : 'Portal Ibu Bapa').' - Sign Cilik'])

@php
    $isTeacher = Auth::user()->isTeacher();
    $maxChildren = $maxChildren ?? \App\Http\Controllers\GuardianController::MAX_CHILDREN_PER_PARENT;
    $totalChildren = $children->count();
    $atChildLimit = ! $isTeacher && $totalChildren >= $maxChildren;
    $firstChildId = (int) ($children->first()?->id ?? 0);
    $inactiveStudents = $inactiveStudents ?? $children->filter(fn ($c) => (bool) ($c->is_inactive ?? false))->values();
    $activeExercises = $activeExercises ?? collect();
    $schoolLabel = Auth::user()->school_name ?: 'Sekolah Rendah / PPKI';
@endphp

@if(! $isTeacher)
    @include('guardian.partials.parent-sidebar-alert')
@endif

@section('content')
@if($isTeacher)
    {{-- ============================================================
         PORTAL GURU (Figma Guru 01 Ã‚Â· 219:3, Guru 06 Ã‚Â· 251:30, Guru 07 Ã‚Â· 258:2)
         ============================================================ --}}
    <section class="sc-guru-hero" aria-label="Ringkasan kelas aktif">
        <div style="min-width: 0; flex: 1 1 340px;">
            <div class="sc-guru-hero__eyebrow">
                <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                <span>KELAS AKTIF &middot; DUOLINGO SCHOOLS</span>
            </div>
            <div class="sc-guru-hero__title-row">
                <h1 class="sc-guru-hero__title">Kelas BIM &middot; {{ Auth::user()->name }}</h1>
                <span class="sc-guru-hero__count">{{ $totalChildren }} Murid</span>
            </div>
            <p class="sc-guru-hero__sub">
                {{ $schoolLabel }} &middot; Agihan Auto-Seimbang
            </p>
        </div>

        <div class="sc-guru-hero__actions">
            <a href="{{ route('guardian.teacher.link') }}" class="sc-btn-hero-ghost">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Pautkan Kod Murid
            </a>
            <a href="{{ route('guardian.exercises.create') }}" class="sc-btn-gold">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Tugasan Baharu
            </a>
        </div>
    </section>

    {{-- 4 KPI CARDS --}}
    @if($classStats)
        <section class="sc-kpi-grid--4" aria-label="Statistik utama kelas">
            <div class="sc-kpi-card--figma">
                <div class="sc-kpi-card__top">
                    <span class="sc-kpi-card__label">Jumlah Murid</span>
                    <span class="sc-kpi-card__tile"><x-sc-icon name="pelajar" :size="22" /></span>
                </div>
                <div class="sc-kpi-card__value">{{ $classStats['total'] }}</div>
                <div class="sc-kpi-card__sub">{{ $classStats['without_parent'] }} belum dipautkan ibu bapa</div>
            </div>

            <div class="sc-kpi-card--figma">
                <div class="sc-kpi-card__top">
                    <span class="sc-kpi-card__label">Aktif Minggu Ini</span>
                    <span class="sc-kpi-card__tile sc-kpi-card__tile--green"><x-sc-icon name="pelajar-cemerlang" :size="22" /></span>
                </div>
                <div class="sc-kpi-card__value sc-kpi-card__value--green">{{ $classStats['active_this_week'] }}</div>
                <div class="sc-kpi-card__sub">Berlatih dalam 7 hari lepas</div>
            </div>

            <div class="sc-kpi-card--figma">
                <div class="sc-kpi-card__top">
                    <span class="sc-kpi-card__label">Purata Kuiz</span>
                    <span class="sc-kpi-card__tile sc-kpi-card__tile--gold"><x-sc-icon name="bintang-kuiz" :size="22" /></span>
                </div>
                <div class="sc-kpi-card__value sc-kpi-card__value--blue">
                    {{ $classStats['quiz_average'] !== null ? $classStats['quiz_average'].'%' : $classStats['average'].'%' }}
                </div>
                <div class="sc-kpi-card__sub">
                    {{ $classStats['quiz_average'] !== null ? 'Purata skor kuiz Ã‚Â· '.$classStats['average'].'% modul' : 'Purata penguasaan modul BIM' }}
                </div>
            </div>

            <div class="sc-kpi-card--figma {{ $classStats['needs_help'] > 0 ? 'sc-kpi-card--danger' : '' }}">
                <div class="sc-kpi-card__top">
                    <span class="sc-kpi-card__label" @if($classStats['needs_help'] > 0) style="color: var(--sc-danger-dark);" @endif>Perlu Bimbingan</span>
                    <span class="sc-kpi-card__tile"><x-sc-icon name="soalan" :size="22" /></span>
                </div>
                <div class="sc-kpi-card__value {{ $classStats['needs_help'] > 0 ? 'sc-kpi-card__value--danger' : '' }}">{{ $classStats['needs_help'] }}</div>
                <div class="sc-kpi-card__sub">Penguasaan bawah 30%</div>
            </div>
        </section>
    @endif

    {{-- NOTIFIKASI GURU: AMARAN MURID TIDAK AKTIF > 7 HARI + PERTUKARAN --}}
    <div id="notifikasi-guru">
        @if($inactiveStudents->isNotEmpty())
            <section class="sc-inactive-banner" role="alert" aria-label="Amaran murid tidak aktif melebihi 7 hari">
                <div class="sc-inactive-banner__head">
                    <h2 class="sc-inactive-banner__title">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                        <span>Amaran Murid Tidak Aktif &gt; 7 Hari</span>
                        <span class="sc-inactive-banner__count">{{ $inactiveStudents->count() }} murid</span>
                    </h2>
                    <span class="sc-danger-pill">Tindakan Susulan Guru</span>
                </div>
                <p class="sc-inactive-banner__desc">
                    Murid berikut belum merekodkan latihan, kuiz atau permainan BIM melebihi 7 hari. Klik nama murid untuk menghantar nota dan tugasan mingguan kepada ibu bapa.
                </p>
                <div class="sc-inactive-banner__chips">
                    @foreach($inactiveStudents->take(8) as $inactive)
                        <a href="{{ route('guardian.child.show', $inactive) }}#ulasan-guru" class="sc-inactive-chip">
                            <x-sc-avatar :student="$inactive" :size="24" />
                            <span>{{ $inactive->name }}</span>
                            <span class="sc-num-pixel">{{ $inactive->student_code }}</span>
                            <span class="sc-inactive-chip__days">{{ $inactive->inactive_days }} hari</span>
                        </a>
                    @endforeach
                    @if($inactiveStudents->count() > 8)
                        <span class="sc-inactive-chip">+{{ $inactiveStudents->count() - 8 }} lagi</span>
                    @endif
                </div>
            </section>
        @endif

        @if(isset($pendingTransferRequests) && $pendingTransferRequests->isNotEmpty())
            <section class="sc-transfer-card" aria-label="Permohonan pertukaran guru">
                <div style="font-weight: 800; color: var(--sc-navy); margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-clock" style="color: var(--sc-gold-text);" aria-hidden="true"></i>
                    <span>Permohonan pertukaran guru menunggu kelulusan pentadbir (<span class="sc-num-pixel">{{ $pendingTransferRequests->count() }}</span>)</span>
                </div>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    @foreach($pendingTransferRequests as $req)
                        @if($req->student)
                            <div class="sc-transfer-row">
                                <div>
                                    <strong>{{ $req->student->name }}</strong>
                                    <span class="sc-num-pixel" style="color: var(--sc-muted); margin-left: 6px;">{{ $req->student->student_code }}</span>
                                    @if($req->fromTeacher)
                                        <span style="color: var(--sc-muted);"> &bull; Guru semasa: {{ $req->fromTeacher->name }}</span>
                                    @endif
                                </div>
                                <span class="sc-status-pill sc-status-pill--pending">Menunggu kelulusan</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- SEARCH & SORT FILTER BAR --}}
    <form method="GET" action="{{ route('guardian.dashboard') }}" class="sc-filter-bar" role="search" aria-label="Cari dan susun murid">
        <i class="fa-solid fa-magnifying-glass" style="color: var(--sc-muted);" aria-hidden="true"></i>
        <label for="guardian-search" class="visually-hidden">Cari nama atau kod murid</label>
        <input id="guardian-search" type="text" name="search" value="{{ $search }}" class="form-input" placeholder="Cari nama atau kod murid..." style="flex: 1; min-width: 200px; padding: 0.55rem 0.85rem;">
        <label for="guardian-sort" class="visually-hidden">Susunan murid</label>
        <select id="guardian-sort" name="sort" class="form-select" style="width: 210px; padding: 0.55rem 0.85rem;">
            <option value="name" {{ $sort === 'name' ? 'selected' : '' }}>Susun: Nama (A-Z)</option>
            <option value="progress" {{ $sort === 'progress' ? 'selected' : '' }}>Kemajuan tertinggi</option>
            <option value="progress_low" {{ $sort === 'progress_low' ? 'selected' : '' }}>Kemajuan terendah</option>
            <option value="stars" {{ $sort === 'stars' ? 'selected' : '' }}>XP terbanyak</option>
        </select>
        <button type="submit" class="btn sc-btn-sky btn-sm">Tapis</button>
        @if($search !== '' || $sort !== 'name')
            <a href="{{ route('guardian.dashboard') }}" class="btn sc-btn-white btn-sm">Set semula</a>
        @endif
    </form>

    {{-- SENARAI MURID TABLE CARD --}}
    <section class="sc-table-card" aria-label="Senarai murid dalam kelas">
        <div class="sc-table-card__head">
            <h2 class="sc-section-heading" style="margin: 0;">
                <x-sc-icon name="pelajar" :size="22" />
                <span>Senarai Murid</span>
            </h2>
            <span class="sc-sky-pill">{{ $totalChildren }} murid dipaparkan</span>
        </div>

        @if($children->isEmpty())
            <div style="text-align: center; padding: 40px 20px;">
                <div style="display: flex; justify-content: center; margin-bottom: 14px;">
                    <x-sc-icon name="guru" :size="52" />
                </div>
                <h3 style="font-family: var(--font-pixel); font-size: 1.35rem; font-weight: 500; color: var(--sc-navy); margin: 0 0 8px;">
                    {{ $search !== '' ? 'Tiada murid sepadan dengan carian' : 'Belum ada murid dalam kelas' }}
                </h3>
                <p style="color: var(--sc-muted); max-width: 54ch; margin: 0 auto 20px;">
                    Murid baharu yang didaftarkan oleh ibu bapa akan diagihkan kepada anda secara automatik dan seimbang. Anda juga boleh memasukkan <strong>Kod Murid</strong> di bawah untuk memohon pertukaran guru.
                </p>
                <button type="button" class="sc-btn-sky" onclick="document.getElementById('modal-link-child').style.display='flex'">
                    <i class="fa-solid fa-link" aria-hidden="true"></i> Pautkan Kod Murid Sedia Ada
                </button>
            </div>
        @else
            <div style="overflow-x: auto;">
                <table class="sc-data-table">
                    <thead>
                        <tr>
                            <th>Murid</th>
                            <th>Kod Murid</th>
                            <th style="min-width: 170px;">Penguasaan Unit</th>
                            <th>XP</th>
                            <th>Status</th>
                            <th style="text-align: right;">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($children as $child)
                            @php
                                $overallPct = (int) ($child->summary['overall'] ?? 0);
                                $isComplete = $overallPct >= 100;
                            @endphp
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 11px; min-width: 180px;">
                                        <x-sc-avatar :student="$child" :size="40" class="sc-child-avatar" style="width: 42px; height: 42px;" />
                                        <div style="min-width: 0;">
                                            <div style="font-weight: 800; color: var(--sc-navy);">{{ $child->name }}</div>
                                            <div style="font-size: 0.78rem; color: var(--sc-muted);">
                                                {{ $child->age ? $child->age.' tahun' : 'Umur -' }}
                                                @if($child->assignedCategory)
                                                    &bull; <span style="color: var(--sc-sky); font-weight: 700;">{{ $child->assignedCategory->name }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="sc-num-pixel" style="display: inline-block; padding: 4px 9px; border-radius: 8px; background: #f8fafc; border: 1.5px solid var(--sc-surface-border); color: var(--sc-navy);">
                                        {{ $child->student_code }}
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; justify-content: space-between; font-size: 0.78rem; font-weight: 800; margin-bottom: 4px;">
                                        <span style="color: var(--sc-muted);">{{ $child->mastered_count }} isyarat</span>
                                        <span class="sc-num-pixel" style="color: {{ $isComplete ? 'var(--sc-green)' : 'var(--sc-sky)' }};">{{ $overallPct }}%</span>
                                    </div>
                                    <div class="sc-progress-bar" style="height: 10px;">
                                        <div class="sc-progress-bar__fill {{ $isComplete ? 'sc-progress-bar__fill--done' : '' }}" style="width: {{ $overallPct }}%;"></div>
                                    </div>
                                </td>
                                <td>
                                    <span class="sc-xp-pill">
                                        <x-sc-icon name="xp-kilat" :size="15" />
                                        <span>{{ $child->stars }} XP</span>
                                    </span>
                                </td>
                                <td>
                                    @if($child->is_inactive)
                                        <span class="sc-status-pill sc-status-pill--rejected">
                                            <i class="fa-solid fa-clock" aria-hidden="true"></i> {{ $child->inactive_days }}h tak aktif
                                        </span>
                                    @elseif($overallPct < 30)
                                        <span class="sc-status-pill sc-status-pill--pending">Perlu Bimbingan</span>
                                    @else
                                        <span class="sc-status-pill sc-status-pill--ok">Aktif</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <div class="sc-table-actions">
                                        <a href="{{ route('guardian.child.show', $child) }}" class="btn sc-btn-sky btn-sm">
                                            <i class="fa-solid fa-eye" aria-hidden="true"></i> Lihat <span class="visually-hidden">{{ $child->name }}</span>
                                        </a>
                                        <a href="{{ route('guardian.child.show', $child) }}#ulasan-guru" class="btn sc-btn-green btn-sm">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Nota <span class="visually-hidden">{{ $child->name }}</span>
                                        </a>
                                        <form action="{{ route('guardian.child.start', $child) }}" method="POST" style="margin: 0;">
                                            @csrf
                                            <button type="submit" class="btn sc-btn-white btn-sm" title="Buka Mod Murid {{ $child->name }}">
                                                <i class="fa-solid fa-play" aria-hidden="true"></i><span class="visually-hidden">Buka mod murid {{ $child->name }}</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

@else
    @include('guardian.partials.parent-dashboard')
@endif
@endsection