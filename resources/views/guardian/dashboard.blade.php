@extends('layouts.app', ['title' => (Auth::user()->isTeacher() ? 'Portal Guru' : 'Portal Ibu Bapa').' - Sign Cilik'])

@section('content')
@php
    $isTeacher = Auth::user()->isTeacher();
    $accent = $isTeacher ? 'var(--sc-sky)' : 'var(--primary)';
    $maxChildren = $maxChildren ?? \App\Http\Controllers\GuardianController::MAX_CHILDREN_PER_PARENT;

    // Derived KPI & activity stats from $children collection
    $totalChildren = $children->count();
    $atChildLimit = ! $isTeacher && $totalChildren >= $maxChildren;
    $totalMastered = (int) $children->sum('mastered_count');
    $avgProgress = $totalChildren ? (int) round($children->avg(fn ($c) => $c->summary['overall'] ?? 0)) : 0;
    $totalStars = (int) $children->sum('stars');
    $firstChildId = (int) ($children->first()?->id ?? 0);

    $inactiveStudents = $inactiveStudents ?? $children->filter(fn ($c) => (bool) ($c->is_inactive ?? false))->values();
    $teacherNotifCount = $isTeacher
        ? $inactiveStudents->count() + (isset($pendingTransferRequests) ? $pendingTransferRequests->count() : 0)
        : 0;

    $activeExercises = $isTeacher
        ? \App\Models\Exercise::where('user_id', Auth::id())
            ->where('is_active', true)
            ->withCount('attempts')
            ->latest()
            ->take(4)
            ->get()
        : collect();
@endphp

{{-- TOP FULL-WIDTH WELCOME CARD (KONSEP DUOLINGO WCAG AA) --}}
<header id="profil-guru" class="sc-welcome-card">
    <div class="sc-welcome-card__lead">
        <div class="sc-welcome-card__icon-box">
            <x-sc-icon :name="$isTeacher ? 'guru' : 'ibu-bapa'" :size="36" />
        </div>
        <div style="min-width: 0;">
            <div class="sc-portal-header__title-row">
                <h1 class="sc-portal-header__title">Selamat Kembali, {{ Auth::user()->name }}</h1>
                <span class="{{ $isTeacher ? 'sc-sky-pill' : 'role-badge '.Auth::user()->role }}">
                    {{ $isTeacher ? 'Guru Sekolah' : 'Ibu Bapa / Penjaga' }}
                </span>
            </div>
            <p class="sc-portal-header__subtitle">
                @if($isTeacher)
                    <strong style="color: {{ $accent }};">Portal Pengurusan Kelas BIM</strong> &bull; Murid diagihkan secara automatik dan seimbang, atau pautkan secara manual menggunakan Kod Murid.
                @else
                    <strong style="color: {{ $accent }};">Portal Pantauan Anak di Rumah</strong> &bull; Daftar sehingga {{ $maxChildren }} anak (dipautkan guru secara automatik), lihat pesanan cikgu dan mulakan latihan bersama.
                @endif
            </p>
        </div>
    </div>

    <div class="sc-welcome-card__actions">
        @if($isTeacher)
            <a href="{{ route('guardian.exercises.create') }}" class="btn sc-btn-green">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Cipta Latihan Khas
            </a>
            <a href="{{ route('guardian.exercises.index') }}" class="btn sc-btn-sky">
                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Latihan &amp; Kuiz Kelas
            </a>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-link-child').style.display='flex'">
                <i class="fa-solid fa-link" aria-hidden="true"></i> Pautkan Kod Murid
            </button>
        @else
            @if($atChildLimit)
                <span class="sc-quota-pill" role="status">
                    <i class="fa-solid fa-shield-check" aria-hidden="true"></i>
                    <span>Had Maksimum {{ $totalChildren }} / {{ $maxChildren }} Anak</span>
                </span>
            @else
                <button type="button" class="btn sc-btn-green" onclick="document.getElementById('modal-new-child').style.display='flex'">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Anak
                </button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-link-child').style.display='flex'">
                    <i class="fa-solid fa-link" aria-hidden="true"></i> Pautkan Kod Murid
                </button>
            @endif
        @endif
    </div>
</header>

@if($isTeacher)
    {{-- UNIFIED PORTAL GURU NAVIGATION --}}
    <nav class="sc-guru-nav" aria-label="Navigasi Portal Guru">
        <a href="{{ route('guardian.dashboard') }}" class="sc-guru-nav__item is-active" aria-current="page">
            <i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i> Kelas Saya
        </a>
        <a href="{{ route('guardian.exercises.index') }}" class="sc-guru-nav__item">
            <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i> Tugasan
        </a>
        <a href="{{ route('guardian.exercises.index') }}#keputusan" class="sc-guru-nav__item">
            <i class="fa-solid fa-chart-simple" aria-hidden="true"></i> Keputusan
        </a>
        <a href="{{ route('guardian.dashboard') }}#notifikasi-guru" class="sc-guru-nav__item">
            <i class="fa-solid fa-bell" aria-hidden="true"></i> Notifikasi
            @if($teacherNotifCount > 0)
                <span class="sc-guru-nav__badge">{{ $teacherNotifCount }}</span>
            @endif
        </a>
        <button type="button" class="sc-guru-nav__item" onclick="document.getElementById('modal-link-child').style.display='flex'">
            <i class="fa-solid fa-link" aria-hidden="true"></i> Pautkan Murid
        </button>
        <a href="{{ route('guardian.dashboard') }}#slip-kod" class="sc-guru-nav__item">
            <i class="fa-solid fa-id-card" aria-hidden="true"></i> Slip Kod
        </a>
        <a href="{{ route('guardian.dashboard') }}#profil-guru" class="sc-guru-nav__item">
            <i class="fa-solid fa-user-tie" aria-hidden="true"></i> Profil
        </a>
    </nav>

    {{-- TEACHER MODE: 5 KPI CARDS --}}
    @if($classStats)
        <section class="sc-kpi-grid--5" aria-label="Ringkasan analitik kelas">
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
                    <span class="sc-kpi-card__label">Purata Penguasaan</span>
                    <span class="sc-kpi-card__tile"><x-sc-icon name="buku" :size="22" /></span>
                </div>
                <div class="sc-kpi-card__value sc-kpi-card__value--blue">{{ $classStats['average'] }}%</div>
                <div class="sc-kpi-card__sub">Keseluruhan kelas</div>
            </div>

            <div class="sc-kpi-card--figma">
                <div class="sc-kpi-card__top">
                    <span class="sc-kpi-card__label">Murid Teratas</span>
                    <span class="sc-kpi-card__tile"><x-sc-icon name="trofi" :size="22" /></span>
                </div>
                <div class="sc-kpi-card__value--name">
                    {{ $classStats['top'] ? $classStats['top']->name : '-' }}
                </div>
                <div class="sc-kpi-card__sub">
                    {{ $classStats['top'] ? $classStats['top']->summary['overall'].'% dikuasai' : 'Belum ada data' }}
                </div>
            </div>

            <div class="sc-kpi-card--figma sc-kpi-card--danger">
                <div class="sc-kpi-card__top">
                    <span class="sc-kpi-card__label" style="color: var(--sc-danger-dark);">Perlu Bimbingan</span>
                    <span class="sc-kpi-card__tile"><x-sc-icon name="soalan" :size="22" /></span>
                </div>
                <div class="sc-kpi-card__value sc-kpi-card__value--danger">{{ $classStats['needs_help'] }}</div>
                <div class="sc-kpi-card__sub">Penguasaan bawah 30%</div>
            </div>

            <div class="sc-kpi-card--figma sc-kpi-card--danger">
                <div class="sc-kpi-card__top">
                    <span class="sc-kpi-card__label" style="color: var(--sc-danger-dark);">Tidak Aktif &gt; 7 Hari</span>
                    <span class="sc-kpi-card__tile"><x-sc-icon name="kamera-ai" :size="22" /></span>
                </div>
                <div class="sc-kpi-card__value sc-kpi-card__value--danger">{{ $inactiveStudents->count() }}</div>
                <div class="sc-kpi-card__sub">Tiada latihan &gt; 7 hari</div>
            </div>
        </section>
    @endif

    {{-- TEACHER NOTIFICATIONS ANCHOR: INACTIVITY ALERT (> 7 DAYS) + TRANSFER REQUESTS --}}
    <div id="notifikasi-guru">
        @if($inactiveStudents->isNotEmpty())
            <section class="sc-inactive-banner" role="alert" aria-label="Amaran murid tidak aktif melebihi 7 hari">
                <div style="min-width: 0; flex: 1 1 320px;">
                    <h2 class="sc-inactive-banner__title">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                        <span>Amaran Murid Tidak Aktif &gt; 7 Hari</span>
                        <span class="sc-inactive-banner__count">{{ $inactiveStudents->count() }} murid</span>
                    </h2>
                    <p class="sc-inactive-banner__desc">
                        Murid berikut tidak merekodkan latihan, kuiz atau permainan BIM dalam tempoh 7 hari lepas. Hantar ulasan atau tugasan mingguan kepada ibu bapa mereka.
                    </p>
                    <div class="sc-inactive-banner__chips">
                        @foreach($inactiveStudents->take(6) as $inactive)
                            <a href="{{ route('guardian.child.show', $inactive) }}#ulasan-guru" class="sc-inactive-chip">
                                <span>{{ $inactive->name }}</span>
                                <span class="sc-num-pixel">{{ $inactive->student_code }}</span>
                                <span class="sc-inactive-chip__days">{{ $inactive->inactive_days }} hari</span>
                            </a>
                        @endforeach
                        @if($inactiveStudents->count() > 6)
                            <span class="sc-inactive-chip">+{{ $inactiveStudents->count() - 6 }} lagi</span>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        @if(isset($pendingTransferRequests) && $pendingTransferRequests->isNotEmpty())
            <section class="sc-transfer-card" aria-label="Permohonan pertukaran guru">
                <div style="font-weight: 700; color: var(--primary); margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-clock" style="color: var(--sc-gold-text);" aria-hidden="true"></i>
                    <span>Permohonan pertukaran guru menunggu kelulusan pentadbir (<span class="sc-num-pixel">{{ $pendingTransferRequests->count() }}</span>)</span>
                </div>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    @foreach($pendingTransferRequests as $req)
                        @if($req->student)
                            <div class="sc-transfer-row">
                                <div>
                                    <strong>{{ $req->student->name }}</strong>
                                    <span class="sc-num-pixel" style="color: var(--text-muted); margin-left: 6px;">{{ $req->student->student_code }}</span>
                                    @if($req->fromTeacher)
                                        <span style="color: var(--text-muted);"> &bull; Guru semasa: {{ $req->fromTeacher->name }}</span>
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

    {{-- TEACHER: SEARCH & SORT BAR --}}
    <form method="GET" action="{{ route('guardian.dashboard') }}" class="sc-filter-bar" role="search" aria-label="Cari dan susun murid">
        <i class="fa-solid fa-magnifying-glass" style="color: var(--text-muted);" aria-hidden="true"></i>
        <label for="guardian-search" class="visually-hidden">Cari nama atau kod murid</label>
        <input id="guardian-search" type="text" name="search" value="{{ $search }}" class="form-input" placeholder="Cari nama atau kod murid..." style="flex: 1; min-width: 200px; padding: 0.55rem 0.85rem;">
        <label for="guardian-sort" class="visually-hidden">Susunan murid</label>
        <select id="guardian-sort" name="sort" class="form-select" style="width: 210px; padding: 0.55rem 0.85rem;">
            <option value="name" {{ $sort === 'name' ? 'selected' : '' }}>Susun: Nama (A-Z)</option>
            <option value="progress" {{ $sort === 'progress' ? 'selected' : '' }}>Kemajuan tertinggi</option>
            <option value="progress_low" {{ $sort === 'progress_low' ? 'selected' : '' }}>Kemajuan terendah</option>
            <option value="stars" {{ $sort === 'stars' ? 'selected' : '' }}>Bintang terbanyak</option>
        </select>
        <button type="submit" class="btn sc-btn-sky btn-sm">Tapis</button>
        @if($search !== '' || $sort !== 'name')
            <a href="{{ route('guardian.dashboard') }}" class="btn btn-outline btn-sm">Set semula</a>
        @endif
    </form>

    {{-- TEACHER MAIN CONTENT: EMPTY STATE OR 2-COLUMN STUDENT CARDS GRID --}}
    <div id="slip-kod">
        @if($children->isEmpty())
            <div class="sc-empty-state-card">
                <div style="display: flex; justify-content: center; margin-bottom: 16px;">
                    <x-sc-icon name="guru" :size="56" />
                </div>
                <h2 style="font-family: var(--font-pixel); font-size: 1.45rem; font-weight: 500; color: var(--primary); margin: 0 0 8px;">
                    {{ $search !== '' ? 'Tiada murid sepadan dengan carian' : 'Belum ada murid dalam kelas' }}
                </h2>
                <p style="color: var(--text-muted); max-width: 54ch; margin: 0 auto 24px;">
                    Murid baharu yang didaftarkan oleh ibu bapa akan diagihkan kepada anda secara automatik dan seimbang. Sebagai alternatif, anda boleh <strong>masukkan Kod Murid</strong> untuk memohon menjadi guru baharunya (tertakluk kepada kelulusan pentadbir).
                </p>
                <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
                    <button type="button" class="btn sc-btn-sky" onclick="document.getElementById('modal-link-child').style.display='flex'">
                        <i class="fa-solid fa-link" aria-hidden="true"></i> Masukkan Kod Murid Sedia Ada
                    </button>
                </div>
            </div>
        @else
            <div class="sc-teacher-student-grid">
                @foreach($children as $child)
                    @php
                        $overallPct = (int) ($child->summary['overall'] ?? 0);
                        $isComplete = $overallPct >= 100;
                    @endphp
                    <article class="sc-quiet-card sc-quiet-card--interactive sc-child-card">
                        <div class="sc-child-card__head">
                            <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                                <x-sc-avatar :student="$child" :size="48" class="sc-child-avatar" />
                                <div style="min-width: 0;">
                                    <h2 class="sc-child-name">{{ $child->name }}</h2>
                                    <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 2px;">
                                        {{ $child->age ? $child->age.' tahun' : 'Umur tidak dinyatakan' }}
                                        &bull; <span class="sc-num-pixel">{{ $child->student_code }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="sc-star-badge" title="Bintang terkumpul">
                                <x-sc-icon name="bintang-kuiz" :size="16" />
                                <span>{{ $child->stars }}</span>
                                <span class="visually-hidden">bintang</span>
                            </div>
                        </div>

                        {{-- PARENT LINK STATUS & CURRENT HOMEWORK --}}
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                            @if($child->has_parent)
                                <span class="sc-link-status sc-link-status--ok">
                                    <i class="fa-solid fa-house-circle-check" aria-hidden="true"></i> Ibu bapa dipautkan
                                </span>
                            @else
                                <span class="sc-link-status sc-link-status--warn">
                                    <i class="fa-solid fa-house-circle-exclamation" aria-hidden="true"></i> Ibu bapa belum dipautkan
                                </span>
                            @endif

                            @if($child->assignedCategory)
                                <span class="sc-link-status sc-link-status--blue">
                                    <i class="fa-solid fa-bookmark" aria-hidden="true"></i> Tugasan: {{ $child->assignedCategory->name }}
                                </span>
                            @endif
                        </div>

                        {{-- CODE COPY STRIP --}}
                        <div class="sc-code-strip">
                            <div style="min-width: 0;">
                                <div class="sc-code-strip__label">Slip Kod Murid · kongsi bersama ibu bapa</div>
                                <div class="sc-code-strip__value">{{ $child->student_code }}</div>
                            </div>
                            <button
                                type="button"
                                class="btn btn-outline btn-sm"
                                data-copy-code="{{ $child->student_code }}"
                                onclick="scCopyStudentCode(this)"
                                aria-label="Salin kod murid {{ $child->student_code }}"
                            >
                                <i class="fa-regular fa-copy" aria-hidden="true"></i> <span>Salin</span>
                            </button>
                        </div>

                        {{-- PROGRESS BAR --}}
                        <div>
                            <div class="sc-progress-header">
                                <span style="color: var(--primary);">Kemajuan BIM keseluruhan</span>
                                <span class="sc-progress-pct {{ $isComplete ? 'sc-progress-pct--done' : '' }}">{{ $overallPct }}%</span>
                            </div>
                            <div class="sc-progress-bar">
                                <div class="sc-progress-bar__fill {{ $isComplete ? 'sc-progress-bar__fill--done' : '' }}" style="width: {{ $overallPct }}%;"></div>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--text-muted); margin-top: 6px;">
                                <span>{{ $child->mastered_count }} isyarat dikuasai</span>
                                <span>{{ $child->quiz_attempts_count }} percubaan kuiz</span>
                            </div>
                        </div>

                        {{-- TEACHER CARD ACTIONS --}}
                        <div class="sc-teacher-card-actions">
                            <a href="{{ route('guardian.child.show', $child) }}#ulasan-guru" class="btn sc-btn-green btn-sm" style="flex: 1 1 180px;">
                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Tulis Ulasan &amp; Kerja Rumah <span class="visually-hidden">{{ $child->name }}</span>
                            </a>
                            <a href="{{ route('guardian.child.show', $child) }}" class="btn btn-outline btn-sm">
                                <i class="fa-solid fa-chart-line" aria-hidden="true"></i> Laporan Murid <span class="visually-hidden">{{ $child->name }}</span>
                            </a>
                            <form action="{{ route('guardian.child.start', $child) }}" method="POST" style="margin: 0;">
                                @csrf
                                <button type="submit" class="btn btn-outline btn-sm" title="Buka Mod Murid">
                                    <i class="fa-solid fa-play" aria-hidden="true"></i> <span class="visually-hidden">Buka mod murid {{ $child->name }}</span>
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@else
    {{-- PARENT MODE --}}
    @if($children->isEmpty())
        {{-- PARENT: 0-CHILDREN EMPTY STATE WITH 2 ACTION CARDS + PDPA BANNER --}}
        <section class="sc-empty-state-card" aria-label="Mula pautkan profil anak">
            <div style="display: flex; justify-content: center; margin-bottom: 14px;">
                <x-sc-icon name="keluarga" :size="56" />
            </div>
            <h2 style="font-family: var(--font-pixel); font-size: 1.55rem; font-weight: 500; color: var(--primary); margin: 0 0 8px;">
                Belum Ada Profil Anak Dipautkan
            </h2>
            <p style="color: var(--text-muted); max-width: 56ch; margin: 0 auto;">
                Daftar sehingga {{ $maxChildren }} profil anak di bawah satu akaun ibu bapa untuk menjejak penguasaan BIM, menerima ulasan cikgu dan melancarkan Mod Murid dengan satu klik.
            </p>

            <div class="sc-empty-actions-grid">
                <div class="sc-empty-action-card sc-empty-action-card--primary">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <x-sc-icon name="pelajar" :size="28" />
                        <h3 class="sc-empty-action-card__title">1. Daftar Anak Baharu</h3>
                    </div>
                    <p class="sc-empty-action-card__desc">
                        Cipta profil anak baharu dengan avatar comel dan PIN 4 digit. Sistem akan menjana Kod Murid unik serta memautkan guru sekolah secara automatik.
                    </p>
                    <button type="button" class="btn sc-btn-green btn-block" onclick="document.getElementById('modal-new-child').style.display='flex'">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Anak
                    </button>
                </div>

                <div class="sc-empty-action-card">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <x-sc-icon name="kod-pin" :size="28" />
                        <h3 class="sc-empty-action-card__title">2. Sudah Ada Kod Murid?</h3>
                    </div>
                    <p class="sc-empty-action-card__desc">
                        Masukkan Kod Murid sedia ada yang diterima daripada pasangan atau guru kelas untuk berkongsi akses pantauan masa nyata.
                    </p>
                    <button type="button" class="btn sc-btn-sky btn-block" onclick="document.getElementById('modal-link-child').style.display='flex'">
                        <i class="fa-solid fa-link" aria-hidden="true"></i> Pautkan Kod Murid
                    </button>
                </div>
            </div>

            <div class="sc-pdpa-banner" role="note" aria-label="Jaminan privasi PDPA">
                <i class="fa-solid fa-shield-halved sc-pdpa-banner__icon" aria-hidden="true"></i>
                <div>
                    <strong>Privasi Kanak-kanak &amp; Pematuhan PDPA 2010:</strong>
                    Semua rekod kemajuan anak dilindungi secara selamat. Pengecaman isyarat kamera AI diproses terus di dalam pelayar peranti anda tanpa menyimpan sebarang rakaman video atau gambar wajah anak. Anda mempunyai kawalan penuh untuk mengemas kini atau memadam profil anak pada bila-bila masa.
                </div>
            </div>
        </section>
    @else
        <div x-data="{ activeId: {{ $firstChildId }} }">
            {{-- DEDICATED FULL-WIDTH 5-CHILD SWITCHER ROW BELOW HEADER --}}
            <section class="sc-switcher-section" aria-label="Pilih profil anak">
                <div class="sc-switcher-header">
                    <div class="sc-switcher-label">
                        <x-sc-icon name="pelajar" :size="20" />
                        <span>Pilih Profil Anak</span>
                        <span class="sc-switcher-count">{{ $totalChildren }} / {{ $maxChildren }} Anak</span>
                    </div>
                    @if($atChildLimit)
                        <span class="sc-link-status sc-link-status--warn">
                            <i class="fa-solid fa-circle-info" aria-hidden="true"></i> Kuota maksimum {{ $maxChildren }} anak dipenuhi
                        </span>
                    @endif
                </div>

                <div class="sc-child-switcher" role="tablist" aria-label="Senarai profil anak">
                    @foreach($children as $child)
                        @php $childPct = (int) ($child->summary['overall'] ?? 0); @endphp
                        <button
                            type="button"
                            role="tab"
                            class="sc-child-pill"
                            :class="{ 'is-active': activeId === {{ $child->id }} }"
                            :aria-selected="(activeId === {{ $child->id }}).toString()"
                            @click="activeId = {{ $child->id }}"
                        >
                            <x-sc-avatar :student="$child" :size="30" class="sc-child-pill__avatar" />
                            <span class="sc-child-pill__meta">
                                <span class="sc-child-pill__name">{{ $child->name }}</span>
                                <span class="sc-child-pill__pct">{{ $childPct }}%</span>
                            </span>
                            @if($child->is_inactive)
                                <span class="sc-child-pill__warn-dot" title="Tidak aktif lebih 7 hari" aria-label="Tidak aktif lebih 7 hari"></span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </section>

            {{-- PARENT: CRISP RED INACTIVITY ALERT (> 7 DAYS) --}}
            @if($inactiveStudents->isNotEmpty())
                <section class="sc-inactive-banner" role="alert" aria-label="Amaran anak tidak aktif melebihi 7 hari">
                    <div style="min-width: 0; flex: 1 1 320px;">
                        <h2 class="sc-inactive-banner__title">
                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                            <span>Amaran Murid Tidak Aktif &gt; 7 Hari</span>
                            <span class="sc-inactive-banner__count">{{ $inactiveStudents->count() }} anak</span>
                        </h2>
                        <p class="sc-inactive-banner__desc">
                            Anak berikut belum melengkapkan latihan, kuiz atau permainan BIM melebihi 7 hari. Luangkan 10 minit bersama dalam Mod Murid hari ini.
                        </p>
                        <div class="sc-inactive-banner__chips">
                            @foreach($inactiveStudents as $inactive)
                                <a href="{{ route('guardian.child.show', $inactive) }}" class="sc-inactive-chip">
                                    <span>{{ $inactive->name }}</span>
                                    <span class="sc-inactive-chip__days">{{ $inactive->inactive_days }} hari tidak aktif</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            {{-- PARENT MODE: 4 KPI CARDS --}}
            <section class="sc-kpi-grid--4" aria-label="Ringkasan kemajuan anak">
                <div class="sc-kpi-card--figma">
                    <div class="sc-kpi-card__top">
                        <span class="sc-kpi-card__label">Jumlah Anak Berdaftar</span>
                        <span class="sc-kpi-card__tile"><x-sc-icon name="keluarga" :size="22" /></span>
                    </div>
                    <div class="sc-kpi-card__value">{{ $totalChildren }} / {{ $maxChildren }}</div>
                    <div class="sc-kpi-card__sub">Profil aktif di bawah jagaan</div>
                </div>

                <div class="sc-kpi-card--figma">
                    <div class="sc-kpi-card__top">
                        <span class="sc-kpi-card__label">Isyarat Dikuasai</span>
                        <span class="sc-kpi-card__tile"><x-sc-icon name="buku" :size="22" /></span>
                    </div>
                    <div class="sc-kpi-card__value sc-kpi-card__value--blue">{{ $totalMastered }}</div>
                    <div class="sc-kpi-card__sub">Jumlah isyarat BIM disahkan</div>
                </div>

                <div class="sc-kpi-card--figma">
                    <div class="sc-kpi-card__top">
                        <span class="sc-kpi-card__label">Purata Penguasaan</span>
                        <span class="sc-kpi-card__tile"><x-sc-icon name="pelajar-cemerlang" :size="22" /></span>
                    </div>
                    <div class="sc-kpi-card__value" style="color: {{ $avgProgress >= 100 ? 'var(--sc-green)' : 'var(--sc-sky)' }};">{{ $avgProgress }}%</div>
                    <div class="sc-kpi-card__sub">Keseluruhan modul BIM</div>
                </div>

                <div class="sc-kpi-card--figma">
                    <div class="sc-kpi-card__top">
                        <span class="sc-kpi-card__label">Bintang Terkumpul</span>
                        <span class="sc-kpi-card__tile"><x-sc-icon name="bintang-kuiz" :size="22" /></span>
                    </div>
                    <div class="sc-kpi-card__value sc-kpi-card__value--warn">{{ $totalStars }}</div>
                    <div class="sc-kpi-card__sub">Ganjaran kuiz &amp; permainan</div>
                </div>
            </section>

            {{-- ACTIVE CHILD SPOTLIGHT CARD --}}
            @foreach($children as $child)
                @php
                    $overallPct = (int) ($child->summary['overall'] ?? 0);
                    $isComplete = $overallPct >= 100;
                    $teacherNames = $child->linked_teachers->pluck('name')->implode(', ');
                @endphp
                <article
                    class="sc-spotlight-card"
                    x-show="activeId === {{ $child->id }}"
                    @if(! $loop->first) style="display: none;" @endif
                >
                    <div class="sc-spotlight-top">
                        <div style="display: flex; align-items: center; gap: 16px; min-width: 0;">
                            <x-sc-avatar :student="$child" :size="60" class="sc-child-avatar sc-child-avatar--lg" />
                            <div style="min-width: 0;">
                                <h2 class="sc-child-name" style="font-size: 1.5rem;">{{ $child->name }}</h2>
                                <div style="font-size: 0.9rem; color: var(--text-muted); margin-top: 2px;">
                                    {{ $child->age ? $child->age.' tahun' : 'Umur tidak dinyatakan' }}
                                    &bull; {{ $child->mastered_count }} isyarat dikuasai
                                    &bull; {{ $child->quiz_attempts_count }} percubaan kuiz
                                </div>
                                <div style="margin-top: 6px;">
                                    @if($child->has_teacher)
                                        <span class="sc-link-status sc-link-status--blue">
                                            <i class="fa-solid fa-school-circle-check" aria-hidden="true"></i> Guru: {{ $teacherNames }}
                                        </span>
                                    @else
                                        <span class="sc-link-status sc-link-status--muted">
                                            <i class="fa-solid fa-school" aria-hidden="true"></i> Menunggu agihan guru
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="sc-star-badge" title="Bintang terkumpul">
                            <x-sc-icon name="bintang-kuiz" :size="18" />
                            <span>{{ $child->stars }} bintang</span>
                        </div>
                    </div>

                    <div class="sc-spotlight-meta-row">
                        {{-- STUDENT CODE STRIP --}}
                        <div class="sc-code-strip">
                            <div style="min-width: 0;">
                                <div class="sc-code-strip__label">Kod murid · kongsi bersama guru</div>
                                <div class="sc-code-strip__value">{{ $child->student_code }}</div>
                            </div>
                            <button
                                type="button"
                                class="btn btn-outline btn-sm"
                                data-copy-code="{{ $child->student_code }}"
                                onclick="scCopyStudentCode(this)"
                                aria-label="Salin kod murid {{ $child->student_code }}"
                            >
                                <i class="fa-regular fa-copy" aria-hidden="true"></i> <span>Salin</span>
                            </button>
                        </div>

                        {{-- TEACHER NOTE / HOMEWORK --}}
                        <div class="sc-teacher-note-box">
                            <div class="sc-teacher-note-box__title">
                                <i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i>
                                <span>Pesanan Guru {{ $child->teacherReviewer ? '· '.$child->teacherReviewer->name : '' }}</span>
                            </div>
                            @if($child->assignedCategory || $child->teacher_note)
                                @if($child->assignedCategory)
                                    <div style="margin-bottom: 4px; color: var(--primary);">
                                        <strong>Kerja rumah:</strong> {{ $child->assignedCategory->name }}
                                    </div>
                                @endif
                                @if($child->teacher_note)
                                    <div style="color: #334155;">“{{ \Illuminate\Support\Str::limit($child->teacher_note, 130) }}”</div>
                                @endif
                            @else
                                <div style="color: var(--text-muted); font-size: 0.84rem;">
                                    Tiada pesanan khusus daripada guru buat masa ini.
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- FULL-WIDTH PROGRESS BAR --}}
                    <div>
                        <div class="sc-progress-header">
                            <span style="color: var(--primary);">Kemajuan BIM keseluruhan</span>
                            <span class="sc-progress-pct {{ $isComplete ? 'sc-progress-pct--done' : '' }}">{{ $overallPct }}%</span>
                        </div>
                        <div class="sc-progress-bar" style="height: 14px;">
                            <div class="sc-progress-bar__fill {{ $isComplete ? 'sc-progress-bar__fill--done' : '' }}" style="width: {{ $overallPct }}%;"></div>
                        </div>
                    </div>

                    {{-- SPOTLIGHT ACTIONS --}}
                    <div class="sc-spotlight-actions">
                        <form action="{{ route('guardian.child.start', $child) }}" method="POST" style="margin: 0;">
                            @csrf
                            <button type="submit" class="btn sc-btn-green">
                                <i class="fa-solid fa-play" aria-hidden="true"></i> Buka Mod Murid &rarr; <span class="visually-hidden">{{ $child->name }}</span>
                            </button>
                        </form>

                        <a href="{{ route('guardian.child.show', $child) }}" class="btn sc-btn-sky">
                            <i class="fa-solid fa-chart-line" aria-hidden="true"></i> Laporan Terperinci <span class="visually-hidden">{{ $child->name }}</span>
                        </a>

                        <a href="{{ route('guardian.child.show', $child) }}#urus-profil" class="btn btn-outline">
                            <i class="fa-solid fa-key" aria-hidden="true"></i> Urus Profil &amp; PIN <span class="visually-hidden">{{ $child->name }}</span>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endif

{{-- 2-COLUMN BOTTOM PORTAL GRID --}}
<section class="sc-portal-bottom-grid" aria-label="{{ $isTeacher ? 'Latihan kelas dan panduan guru' : 'Aktiviti latihan dan panduan ibu bapa' }}">
    @if($isTeacher)
        {{-- LEFT: ACTIVE CLASS EXERCISES --}}
        <div class="sc-quiet-card">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px; flex-wrap: wrap;">
                <h2 class="sc-section-heading" style="margin: 0;">
                    <x-sc-icon name="buku" :size="22" />
                    <span>Latihan Khas Kelas Aktif</span>
                </h2>
                <a href="{{ route('guardian.exercises.index') }}" class="sc-back-link" style="font-size: 0.85rem;">
                    Urus semua &rarr;
                </a>
            </div>

            @if($activeExercises->isEmpty())
                <div style="text-align: center; padding: 20px 12px; color: var(--text-muted);">
                    <p style="margin: 0 0 12px; font-size: 0.9rem;">Belum ada latihan khas aktif untuk kelas anda.</p>
                    <a href="{{ route('guardian.exercises.create') }}" class="btn sc-btn-green btn-sm">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Cipta latihan pertama
                    </a>
                </div>
            @else
                <div class="sc-activity-list">
                    @foreach($activeExercises as $ex)
                        <div class="sc-activity-item">
                            <div style="min-width: 0;">
                                <div style="font-weight: 700; color: var(--primary);">{{ $ex->title }}</div>
                                <div style="font-size: 0.8rem; color: var(--text-muted);">
                                    {{ $ex->typeLabel() }} &bull; {{ count($ex->items ?? []) }} soalan &bull; {{ $ex->attempts_count }} percubaan
                                </div>
                            </div>
                            <a href="{{ route('guardian.exercises.show', $ex) }}" class="btn sc-btn-sky btn-sm">
                                Keputusan
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- RIGHT: TEACHER GUIDE (PPKI & KPM) --}}
        <div class="sc-quiet-card">
            <h2 class="sc-section-heading">
                <x-sc-icon name="guru" :size="22" />
                <span>Panduan Guru PPKI &amp; KPM</span>
            </h2>
            <div class="sc-guide-list">
                <div class="sc-guide-step">
                    <span class="sc-guide-step__num">1</span>
                    <div style="flex: 1; min-width: 0;">
                        <h3 class="sc-guide-step__title">Tetapkan modul sasaran mingguan</h3>
                        <p class="sc-guide-step__desc">Gunakan butang Tulis Ulasan &amp; Kerja Rumah pada kad murid supaya modul pilihan dipaparkan terus di Portal Ibu Bapa.</p>
                    </div>
                    <x-sc-icon name="buku" :size="28" />
                </div>

                <div class="sc-guide-step">
                    <span class="sc-guide-step__num">2</span>
                    <div style="flex: 1; min-width: 0;">
                        <h3 class="sc-guide-step__title">Bina latihan kuiz &amp; kamera AI</h3>
                        <p class="sc-guide-step__desc">Cipta set latihan khas pilihan jawapan atau kamera AI mengikut topik kelas dan semak skor setiap murid.</p>
                    </div>
                    <x-sc-icon name="kamera-ai" :size="28" />
                </div>

                <div class="sc-guide-step">
                    <span class="sc-guide-step__num">3</span>
                    <div style="flex: 1; min-width: 0;">
                        <h3 class="sc-guide-step__title">Cetak laporan prestasi rasmi</h3>
                        <p class="sc-guide-step__desc">Buka Laporan Murid untuk mencetak rekod penguasaan BIM, sejarah kuiz dan ruangan pengesahan guru serta ibu bapa.</p>
                    </div>
                    <x-sc-icon name="trofi" :size="28" />
                </div>
            </div>
        </div>
    @else
        {{-- LEFT: PARENT RECENT TRAINING ACTIVITY --}}
        <div class="sc-quiet-card">
            <h2 class="sc-section-heading">
                <x-sc-icon name="kamera-ai" :size="22" />
                <span>Aktiviti Latihan Terkini</span>
            </h2>
            @if($children->isEmpty())
                <p style="color: var(--text-muted); font-size: 0.9rem; margin: 0;">
                    Daftar profil anak untuk mula menjejak aktiviti latihan BIM di sini.
                </p>
            @else
                <div class="sc-activity-list">
                    @foreach($children as $child)
                        <div class="sc-activity-item">
                            <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                                <x-sc-avatar :student="$child" :size="34" />
                                <div style="min-width: 0;">
                                    <div style="font-weight: 700; color: var(--primary);">{{ $child->name }}</div>
                                    <div style="font-size: 0.8rem; color: var(--text-muted);">
                                        @if($child->last_active)
                                            Aktif {{ \Illuminate\Support\Carbon::parse($child->last_active)->diffForHumans() }}
                                        @else
                                            Belum mula latihan
                                        @endif
                                        &bull; {{ $child->mastered_count }} isyarat
                                    </div>
                                </div>
                            </div>
                            <a href="{{ route('guardian.child.show', $child) }}" class="btn sc-btn-sky btn-sm">
                                Laporan
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- RIGHT: PARENT GUIDE --}}
        <div class="sc-quiet-card">
            <h2 class="sc-section-heading">
                <x-sc-icon name="ibu-bapa" :size="22" />
                <span>Panduan Latihan Bersama Anak</span>
            </h2>
            <div class="sc-guide-list">
                <div class="sc-guide-step">
                    <span class="sc-guide-step__num">1</span>
                    <div style="flex: 1; min-width: 0;">
                        <h3 class="sc-guide-step__title">Latihan singkat 10 minit sehari</h3>
                        <p class="sc-guide-step__desc">Buka Mod Murid bersama anak dan pilih 3 hingga 5 isyarat harian supaya anak kekal seronok belajar.</p>
                    </div>
                    <x-sc-icon name="kamera-ai" :size="28" />
                </div>

                <div class="sc-guide-step">
                    <span class="sc-guide-step__num">2</span>
                    <div style="flex: 1; min-width: 0;">
                        <h3 class="sc-guide-step__title">Sebut perkataan bersama audio BM</h3>
                        <p class="sc-guide-step__desc">Ulang sebutan Bahasa Melayu sambil melakukan isyarat tangan untuk mengukuhkan ingatan visual dan bunyi.</p>
                    </div>
                    <x-sc-icon name="suara-bm" :size="28" />
                </div>

                <div class="sc-guide-step">
                    <span class="sc-guide-step__num">3</span>
                    <div style="flex: 1; min-width: 0;">
                        <h3 class="sc-guide-step__title">Raikan setiap bintang &amp; semak pesanan guru</h3>
                        <p class="sc-guide-step__desc">Puji usaha anak selepas kuiz bintang dan ikuti modul kerja rumah yang dicadangkan oleh guru kelas.</p>
                    </div>
                    <x-sc-icon name="bintang-kuiz" :size="28" />
                </div>
            </div>
        </div>
    @endif
</section>

@if(! $isTeacher && ! $atChildLimit)
{{-- MODAL 1: ADD NEW CHILD (PARENTS ONLY, UP TO 5 CHILDREN) --}}
<div id="modal-new-child" class="sc-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-new-child-title">
    <div class="sc-modal-card">
        <button type="button" class="sc-modal-close" onclick="document.getElementById('modal-new-child').style.display='none'" aria-label="Tutup">
            &times;
        </button>

        <h2 id="modal-new-child-title" class="sc-modal-title">Tambah profil anak baru</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin: 0 0 20px;">
            Sistem akan menjana <strong>Kod Murid Unik</strong> dan memautkan anak anda kepada guru secara automatik dan seimbang (maksimum {{ $maxChildren }} anak).
        </p>

        <form action="{{ route('guardian.child.store') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="name" class="form-label">Nama murid</label>
                <input type="text" id="name" name="name" class="form-input" placeholder="Contoh: Adam / Sarah" autocomplete="name" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label for="age" class="form-label">Umur (tahun)</label>
                    <input type="number" id="age" name="age" min="2" max="18" value="7" class="form-input">
                </div>

                <div class="form-group">
                    <label for="pin" class="form-label">PIN 4 digit</label>
                    <input type="password" id="pin" name="pin" maxlength="4" pattern="\d{4}" inputmode="numeric" class="form-input" placeholder="1234" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Pilih avatar kegemaran</label>
                <div class="avatar-selector">
                    @foreach($avatars as $key => $meta)
                        <label title="{{ $meta['name'] ?? ucfirst($key) }}">
                            <input type="radio" name="avatar" value="{{ $key }}" class="avatar-radio" {{ $loop->first ? 'checked' : '' }}>
                            <div class="avatar-box" style="background: {{ $meta['bg'] ?? '#e0f2fe' }};">
                                <img src="{{ asset($meta['full'] ?? $meta['head']) }}" alt="{{ $meta['name'] ?? ucfirst($key) }}" width="40" height="44" decoding="async" style="width: 40px; height: 44px; object-fit: contain; image-rendering: pixelated; display: block;">
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="btn sc-btn-green btn-lg btn-block" style="margin-top: 8px;">
                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan &amp; jana kod murid
            </button>
        </form>
    </div>
</div>
@endif

{{-- MODAL 2: LINK EXISTING CHILD (HOME-SCHOOL COLLABORATION) --}}
<div id="modal-link-child" class="sc-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-link-child-title">
    <div class="sc-modal-card" style="max-width: 480px;">
        <button type="button" class="sc-modal-close" onclick="document.getElementById('modal-link-child').style.display='none'" aria-label="Tutup">
            &times;
        </button>

        <div style="margin-bottom: 10px;">
            <x-sc-icon name="kod-pin" :size="40" />
        </div>
        <h2 id="modal-link-child-title" class="sc-modal-title">Pautkan kod murid sedia ada</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin: 0 0 20px;">
            @if($isTeacher)
                Masukkan Kod Murid untuk memohon menjadi guru baharu murid ini. Permohonan perlu diluluskan oleh pentadbir sebelum guru semasa digantikan.
            @else
                Masukkan Kod Murid anak sedia ada untuk berkongsi akses pantauan bersama pasangan atau penjaga lain (had maksimum {{ $maxChildren }} anak).
            @endif
        </p>

        <form action="{{ route('guardian.child.link') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="link_student_code" class="form-label">Kod murid</label>
                <p id="link-code-hint" class="sc-form-hint">Contoh: ADAM-4821</p>
                <input
                    type="text"
                    id="link_student_code"
                    name="student_code"
                    class="form-input"
                    placeholder="ADAM-XXXX"
                    aria-describedby="link-code-hint"
                    style="text-transform: uppercase; font-size: 1.2rem; font-weight: 500; letter-spacing: 2px; text-align: center; font-family: var(--font-pixel);"
                    required
                >
            </div>

            <button type="submit" class="btn sc-btn-green btn-lg btn-block">
                <i class="fa-solid fa-link" aria-hidden="true"></i> {{ $isTeacher ? 'Hantar permohonan' : 'Pautkan murid ini' }}
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function scCopyStudentCode(btn) {
        const code = btn?.getAttribute('data-copy-code');
        if (!code) return;
        const label = btn.querySelector('span');
        const done = () => {
            if (label) {
                const orig = label.textContent;
                label.textContent = 'Disalin';
                setTimeout(() => { label.textContent = orig; }, 1600);
            }
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(done).catch(done);
        } else {
            done();
        }
    }

    if (new URLSearchParams(window.location.search).get('modal') === 'link') {
        const modal = document.getElementById('modal-link-child');
        if (modal) modal.style.display = 'flex';
    }
</script>
@endpush
@endsection
