@extends('layouts.app', ['title' => (Auth::user()->isTeacher() ? 'Portal Guru' : 'Portal Ibu Bapa').' - Sign Cilik'])

@section('content')
@php
    $isTeacher = Auth::user()->isTeacher();
    $accent = $isTeacher ? 'var(--secondary-text)' : 'var(--primary)';
@endphp

<header class="sc-portal-header">
    <div>
        <div class="sc-portal-header__title-row">
            <x-sc-icon :name="$isTeacher ? 'guru' : 'ibu-bapa'" :size="36" />
            <h1 class="sc-portal-header__title">Selamat kembali, {{ Auth::user()->name }}</h1>
            <span class="role-badge {{ Auth::user()->role }}">
                {{ $isTeacher ? 'Guru Sekolah' : 'Ibu Bapa / Penjaga' }}
            </span>
        </div>
        <p class="sc-portal-header__subtitle">
            @if($isTeacher)
                <strong style="color: {{ $accent }};">Portal Pengurusan Kelas BIM</strong> &bull; Murid diagihkan secara automatik dan seimbang, atau pautkan secara manual menggunakan Kod Murid.
            @else
                <strong style="color: {{ $accent }};">Portal Pantauan Anak di Rumah</strong> &bull; Daftar anak (dipautkan guru secara automatik), lihat pesanan cikgu dan mulakan latihan bersama.
            @endif
        </p>
    </div>

    <div class="sc-portal-header__actions">
        @if($isTeacher)
            <a href="{{ route('guardian.exercises.index') }}" class="btn btn-primary" style="background: var(--secondary-text);">
                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Latihan &amp; Kuiz Kelas
            </a>
        @else
            <button type="button" class="btn btn-primary" onclick="document.getElementById('modal-new-child').style.display='flex'">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Anak
            </button>
        @endif
        <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-link-child').style.display='flex'">
            <i class="fa-solid fa-link" aria-hidden="true"></i> Pautkan Kod Murid
        </button>
    </div>
</header>

{{-- TEACHER: CLASS ANALYTICS + SEARCH --}}
@if($isTeacher && $classStats)
    <section class="sc-kpi-grid" aria-label="Ringkasan analitik kelas">
        <div class="sc-kpi-card">
            <div class="sc-kpi-card__label">
                <x-sc-icon name="pelajar" :size="20" />
                <span>Jumlah murid</span>
            </div>
            <div class="sc-kpi-card__value">{{ $classStats['total'] }}</div>
            <div class="sc-kpi-card__sub">{{ $classStats['without_parent'] }} belum dipautkan ibu bapa</div>
        </div>

        <div class="sc-kpi-card">
            <div class="sc-kpi-card__label">
                <x-sc-icon name="buku" :size="20" />
                <span>Purata penguasaan</span>
            </div>
            <div class="sc-kpi-card__value sc-kpi-card__value--blue">{{ $classStats['average'] }}%</div>
            <div class="sc-kpi-card__sub">Keseluruhan kelas</div>
        </div>

        <div class="sc-kpi-card">
            <div class="sc-kpi-card__label">
                <x-sc-icon name="trofi" :size="20" />
                <span>Murid teratas</span>
            </div>
            <div class="sc-kpi-card__value--name">
                {{ $classStats['top'] ? $classStats['top']->name : '-' }}
            </div>
            <div class="sc-kpi-card__sub">
                {{ $classStats['top'] ? $classStats['top']->summary['overall'].'% dikuasai' : 'Belum ada data' }}
            </div>
        </div>

        <div class="sc-kpi-card">
            <div class="sc-kpi-card__label">
                <x-sc-icon name="soalan" :size="20" />
                <span>Perlu bimbingan</span>
            </div>
            <div class="sc-kpi-card__value sc-kpi-card__value--danger">{{ $classStats['needs_help'] }}</div>
            <div class="sc-kpi-card__sub">Penguasaan bawah 30%</div>
        </div>
    </section>

    @if(isset($pendingTransferRequests) && $pendingTransferRequests->isNotEmpty())
        <section class="sc-transfer-card" aria-label="Permohonan pertukaran guru">
            <div style="font-weight: 700; color: var(--primary); margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-clock" style="color: #b45309;" aria-hidden="true"></i>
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
        <button type="submit" class="btn btn-primary btn-sm" style="background: var(--secondary-text);">Tapis</button>
        @if($search !== '' || $sort !== 'name')
            <a href="{{ route('guardian.dashboard') }}" class="btn btn-outline btn-sm">Set semula</a>
        @endif
    </form>
@endif

{{-- SECTION: LIST OF CHILDREN --}}
@if($children->isEmpty())
    <div class="sc-quiet-card" style="text-align: center; padding: 48px 24px;">
        <div style="display: flex; justify-content: center; margin-bottom: 16px;">
            <x-sc-icon :name="$isTeacher ? 'guru' : 'keluarga'" :size="56" />
        </div>
        <h2 style="font-family: var(--font-pixel); font-size: 1.45rem; font-weight: 500; color: var(--primary); margin: 0 0 8px;">
            {{ $search !== '' ? 'Tiada murid sepadan dengan carian' : ($isTeacher ? 'Belum ada murid dalam kelas' : 'Belum ada anak dipautkan') }}
        </h2>
        <p style="color: var(--text-muted); max-width: 52ch; margin: 0 auto 24px;">
            @if($isTeacher)
                Murid baharu yang didaftarkan oleh ibu bapa akan diagihkan kepada anda secara automatik dan seimbang. Sebagai alternatif, anda boleh <strong>masukkan Kod Murid</strong> untuk memohon menjadi guru baharunya (tertakluk kepada kelulusan pentadbir).
            @else
                Anda boleh <strong>cipta profil untuk anak anda</strong> (sistem akan memautkan guru secara automatik), atau <strong>masukkan Kod Murid</strong> anak sedia ada.
            @endif
        </p>
        <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
            @if(! $isTeacher)
                <button type="button" class="btn btn-primary" onclick="document.getElementById('modal-new-child').style.display='flex'">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Anak
                </button>
            @endif
            <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-link-child').style.display='flex'">
                <i class="fa-solid fa-link" aria-hidden="true"></i> Masukkan Kod Murid Sedia Ada
            </button>
        </div>
    </div>
@else
    <div class="sc-child-grid">
        @foreach($children as $child)
            @php
                $overallPct = (int) ($child->summary['overall'] ?? 0);
                $isComplete = $overallPct >= 100;
            @endphp
            <article class="sc-quiet-card sc-quiet-card--interactive sc-child-card">
                <div class="sc-child-card__head">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <span class="sc-child-avatar" aria-hidden="true">{{ $child->avatarEmoji() }}</span>
                        <div style="min-width: 0;">
                            <h2 class="sc-child-name">{{ $child->name }}</h2>
                            <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 2px;">
                                {{ $child->age ? $child->age.' tahun' : 'Umur tidak dinyatakan' }}
                            </div>
                        </div>
                    </div>

                    <div class="sc-star-badge" title="Bintang terkumpul">
                        <x-sc-icon name="bintang-kuiz" :size="16" />
                        <span>{{ $child->stars }}</span>
                        <span class="visually-hidden">bintang</span>
                    </div>
                </div>

                {{-- LINK STATUS --}}
                <div>
                    @if($isTeacher)
                        @if($child->has_parent)
                            <span class="sc-link-status sc-link-status--ok">
                                <i class="fa-solid fa-house-circle-check" aria-hidden="true"></i> Ibu bapa sudah dipautkan
                            </span>
                        @else
                            <span class="sc-link-status sc-link-status--warn">
                                <i class="fa-solid fa-house-circle-exclamation" aria-hidden="true"></i> Ibu bapa belum dipautkan
                            </span>
                        @endif
                    @else
                        @if($child->has_teacher)
                            @php
                                $teacherNames = $child->linked_teachers->pluck('name')->implode(', ');
                            @endphp
                            <span class="sc-link-status sc-link-status--blue">
                                <i class="fa-solid fa-school-circle-check" aria-hidden="true"></i> Guru: {{ $teacherNames }}
                            </span>
                        @else
                            <span class="sc-link-status sc-link-status--muted">
                                <i class="fa-solid fa-school" aria-hidden="true"></i> Menunggu agihan guru
                            </span>
                        @endif
                    @endif
                </div>

                {{-- PARENT: TEACHER NOTE / HOMEWORK HIGHLIGHT --}}
                @if(! $isTeacher && ($child->teacher_note || $child->assignedCategory))
                    <div class="sc-teacher-note-box">
                        <div class="sc-teacher-note-box__title">
                            <i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i>
                            <span>Pesanan daripada {{ $child->teacherReviewer->name ?? 'Cikgu' }}</span>
                        </div>
                        @if($child->assignedCategory)
                            <div style="margin-bottom: 4px; color: var(--primary);">
                                <strong>Kerja rumah:</strong> {{ $child->assignedCategory->name }}
                            </div>
                        @endif
                        @if($child->teacher_note)
                            <div style="color: #334155;">“{{ \Illuminate\Support\Str::limit($child->teacher_note, 120) }}”</div>
                        @endif
                    </div>
                @endif

                {{-- TEACHER: CURRENT HOMEWORK --}}
                @if($isTeacher && $child->assignedCategory)
                    <div class="sc-link-status sc-link-status--blue">
                        <i class="fa-solid fa-bookmark" aria-hidden="true"></i>
                        <span>Tugasan semasa: {{ $child->assignedCategory->name }}</span>
                    </div>
                @endif

                {{-- STUDENT CODE (HOME-SCHOOL LINK PILL) --}}
                <div class="sc-code-strip">
                    <div style="min-width: 0;">
                        <div class="sc-code-strip__label">
                            Kod murid · kongsi bersama {{ $isTeacher ? 'ibu bapa' : 'guru' }}
                        </div>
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

                {{-- ACTION BUTTONS --}}
                <div class="sc-child-actions">
                    <form action="{{ route('guardian.child.start', $child) }}" method="POST" style="margin: 0;">
                        @csrf
                        <button type="submit" class="btn btn-accent btn-sm" style="width: 100%;">
                            <i class="fa-solid fa-play" aria-hidden="true"></i> Buka mod murid <span class="visually-hidden">{{ $child->name }}</span>
                        </button>
                    </form>

                    <a href="{{ route('guardian.child.show', $child) }}" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-chart-line" aria-hidden="true"></i> Laporan <span class="visually-hidden">{{ $child->name }}</span>
                    </a>
                </div>
            </article>
        @endforeach
    </div>
@endif

@if(! $isTeacher)
{{-- MODAL 1: ADD NEW CHILD (PARENTS ONLY) --}}
<div id="modal-new-child" class="sc-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-new-child-title">
    <div class="sc-modal-card">
        <button type="button" class="sc-modal-close" onclick="document.getElementById('modal-new-child').style.display='none'" aria-label="Tutup">
            &times;
        </button>

        <h2 id="modal-new-child-title" class="sc-modal-title">Tambah profil anak baru</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin: 0 0 20px;">
            Sistem akan menjana <strong>Kod Murid Unik</strong> dan memautkan anak anda kepada guru secara automatik dan seimbang.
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
                    @foreach($avatars as $key => $emoji)
                        <label>
                            <input type="radio" name="avatar" value="{{ $key }}" class="avatar-radio" {{ $loop->first ? 'checked' : '' }}>
                            <div class="avatar-box">{{ $emoji }}</div>
                        </label>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top: 8px;">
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
                Masukkan Kod Murid anak sedia ada untuk berkongsi akses pantauan bersama pasangan atau penjaga lain.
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

            <button type="submit" class="btn btn-primary btn-lg btn-block" style="background: var(--secondary-text);">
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
</script>
@endpush
@endsection
