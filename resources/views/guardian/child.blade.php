@extends('layouts.app', ['title' => 'Laporan Kemajuan: '.$child->name.' - Sign Cilik'])

@push('styles')
<style>
    .print-only {
        display: none;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            background: #ffffff !important;
            color: #1e293b !important;
            font-size: 10.5pt !important;
        }

        .site-header,
        .site-footer,
        .alert,
        .no-print,
        #kiko-widget,
        #modal-edit-child {
            display: none !important;
        }

        .print-only {
            display: block !important;
        }

        .page-container {
            max-width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .card,
        .sc-quiet-card {
            box-shadow: none !important;
            border: 1px solid #cbd5e1 !important;
            padding: 0.9rem 1.1rem !important;
            margin-bottom: 0.9rem !important;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .print-grid-2,
        .sc-report-two-col {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
            gap: 0.8rem !important;
        }

        .print-metrics-row,
        .sc-report-metrics {
            display: grid !important;
            grid-template-columns: 1fr 1.8fr !important;
            gap: 0.9rem !important;
            margin-bottom: 0.9rem !important;
        }

        .progress-track,
        .sc-progress-bar {
            background: #e2e8f0 !important;
            border: 1px solid #cbd5e1 !important;
        }
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('activityChart');
        if (ctx) {
            const rawData = @json($activity);
            const labels = Object.keys(rawData).map(d => {
                const parts = d.split('-');
                return parts[2] + '/' + parts[1]; // DD/MM
            });
            const data = Object.values(rawData);

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Bilangan Latihan Isyarat',
                        data: data,
                        borderColor: '#0369a1',
                        backgroundColor: 'rgba(56, 189, 248, 0.2)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: '#16324f',
                        pointRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush

@section('content')
@php
    $isTeacher = Auth::user()->isTeacher();
    $canEditProfile = $isCreator || Auth::user()->isParent();
    $overallPct = (int) ($summary['overall'] ?? 0);
    $overallDone = $overallPct >= 100;
@endphp

{{-- PRINT-ONLY OFFICIAL REPORT LETTERHEAD --}}
<div class="print-only" style="border-bottom: 3px solid #16324f; padding-bottom: 0.8rem; margin-bottom: 1rem;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
        <div>
            <div style="font-size: 0.82rem; font-weight: 700; color: #166891;">
                Sign Cilik &bull; Sistem Pembelajaran Bahasa Isyarat Malaysia (BIM)
            </div>
            <h1 style="font-size: 1.55rem; margin: 0.15rem 0 0; color: #0f172a;">
                Laporan Prestasi &amp; Penguasaan Murid
            </h1>
        </div>
        <div style="text-align: right; font-size: 0.8rem; color: #475569;">
            <div><strong>Tarikh cetakan:</strong> {{ now()->format('d/m/Y, h:i A') }}</div>
            <div><strong>Dicetak oleh:</strong> {{ Auth::user()->name }} ({{ $isTeacher ? 'Guru' : 'Ibu Bapa' }})</div>
        </div>
    </div>
</div>

@if($isTeacher)
    <nav class="sc-guru-nav no-print" aria-label="Navigasi Portal Guru">
        <a href="{{ route('guardian.dashboard') }}" class="sc-guru-nav__item is-active">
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
@endif

<div class="no-print" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
    <a href="{{ route('guardian.dashboard') }}" class="sc-back-link">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke {{ $isTeacher ? 'Portal Kelas' : 'Portal Ibu Bapa' }}
    </a>

    <button type="button" onclick="window.print()" class="btn sc-btn-sky btn-sm">
        <i class="fa-solid fa-print" aria-hidden="true"></i> Cetak / simpan PDF laporan
    </button>
</div>

{{-- CHILD PROFILE BANNER --}}
<section class="sc-quiet-card" style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
    <div style="display: flex; align-items: center; gap: 16px; min-width: 0;">
        <x-sc-avatar :student="$child" :size="60" class="sc-child-avatar sc-child-avatar--lg" />
        <div style="min-width: 0;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <h1 class="sc-portal-header__title">{{ $child->name }}</h1>
                <div class="sc-star-badge">
                    <x-sc-icon name="bintang-kuiz" :size="18" />
                    <span>{{ $child->stars }} bintang</span>
                </div>
            </div>
            <div style="color: var(--text-muted); font-size: 0.94rem; margin-top: 4px;">
                Kod murid: <strong class="sc-num-pixel" style="color: var(--primary);">{{ $child->student_code }}</strong> &bull;
                Umur: <strong>{{ $child->age ?? '-' }} tahun</strong>
                @if($child->creator)
                    &bull; Didaftar oleh: <strong>{{ $child->creator->name }}</strong>
                @endif
            </div>

            {{-- LINKED GUARDIANS PILLS --}}
            <div style="display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap; align-items: center;">
                <span style="font-size: 0.82rem; color: var(--text-muted);">Akses bersama:</span>
                @foreach($child->guardians as $g)
                    <span class="role-badge {{ $g->role }}">
                        <i class="fa-solid fa-user-check" aria-hidden="true"></i> {{ $g->name }} ({{ $g->role === 'teacher' ? 'Guru' : 'Ibu Bapa' }})
                    </span>
                @endforeach
            </div>
        </div>
    </div>

    <div class="no-print" style="display: flex; gap: 8px; flex-wrap: wrap;">
        <form action="{{ route('guardian.child.start', $child) }}" method="POST" style="margin: 0;">
            @csrf
            <button type="submit" class="btn sc-btn-green">
                <i class="fa-solid fa-play" aria-hidden="true"></i> Buka mod murid
            </button>
        </form>

        @if($canEditProfile)
            <button type="button" id="urus-profil" class="btn sc-btn-sky" onclick="document.getElementById('modal-edit-child').style.display='flex'">
                <i class="fa-solid fa-key" aria-hidden="true"></i> Urus profil / reset PIN
            </button>
        @endif

        <form action="{{ route('guardian.child.unlink', $child) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Nyahpautkan murid ini dari akaun anda? (Profil murid kekal disimpan)')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn sc-btn-gold-outline" title="Nyahpautkan dari akaun anda">
                <i class="fa-solid fa-unlink" aria-hidden="true"></i> Nyahpaut
            </button>
        </form>

        @if($isCreator)
            <form action="{{ route('guardian.child.destroy', $child) }}" method="POST" style="margin: 0;" onsubmit="return confirm('AMARAN: Padam profil {{ $child->name }} dan semua rekod kemajuannya secara kekal?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn sc-btn-danger-outline" title="Padam profil murid sepenuhnya">
                    <i class="fa-solid fa-trash" aria-hidden="true"></i> Padam profil
                </button>
            </form>
        @endif
    </div>
</section>

{{-- ROLE-SPECIFIC PANEL: TEACHER FEEDBACK FORM (NO-PRINT) --}}
@if($isTeacher)
    <section id="ulasan-guru" class="sc-quiet-card no-print" style="margin-bottom: 24px; background: #f8fbff;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
            <div>
                <h2 class="sc-section-heading" style="margin-bottom: 4px; color: var(--secondary-text);">
                    <x-sc-icon name="guru" :size="24" />
                    <span>Ulasan guru &amp; tugasan mingguan</span>
                </h2>
                <p style="font-size: 0.88rem; color: var(--text-muted); margin: 0; max-width: 62ch;">
                    Ulasan dan modul sasaran di bawah akan dipaparkan terus di Portal Ibu Bapa, Pusat Pembelajaran {{ $child->name }}, dan pada cetakan laporan rasmi.
                </p>
            </div>
            @if($child->teacher_note_updated_at)
                <span style="font-size: 0.82rem; color: var(--text-muted);">
                    Dikemas kini: {{ $child->teacher_note_updated_at->format('d/m/Y, h:i A') }}
                </span>
            @endif
        </div>

        <form action="{{ route('guardian.child.note', $child) }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; margin-bottom: 16px;">
                <div>
                    <label class="form-label" for="assigned_category_id">Modul sasaran / kerja rumah minggu ini</label>
                    <select id="assigned_category_id" name="assigned_category_id" class="form-select">
                        <option value="">-- Tiada tugasan khusus --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (int) $child->assigned_category_id === (int) $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label" for="teacher_note">Nota / maklum balas untuk ibu bapa</label>
                    <textarea id="teacher_note" name="teacher_note" rows="2" class="form-input" placeholder="Contoh: {{ $child->name }} sudah mahir abjad A-F. Mohon ibu bapa bantu latih isyarat Keluarga di rumah.">{{ old('teacher_note', $child->teacher_note) }}</textarea>
                </div>
            </div>

            <button type="submit" class="btn sc-btn-green btn-sm">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Simpan ulasan &amp; hantar ke ibu bapa
            </button>
        </form>
    </section>
@endif

{{-- READ-ONLY TEACHER REVIEW CARD (VISIBLE TO PARENTS ON SCREEN + ALWAYS VISIBLE ON PRINT) --}}
<section class="sc-quiet-card {{ $isTeacher ? 'print-only' : '' }}" style="margin-bottom: 24px; background: #f8fbff;">
    <h2 class="sc-section-heading" style="color: var(--sc-sky); margin-bottom: 12px;">
        <x-sc-icon name="guru" :size="22" />
        <span>Ulasan guru sekolah &amp; fokus latihan</span>
    </h2>
    @if($child->teacher_note || $child->assignedCategory)
        @if($child->assignedCategory)
            <div class="sc-sky-pill" style="margin-bottom: 10px;">
                <x-sc-category-icon :category="$child->assignedCategory" :size="20" />
                <span>Fokus minggu ini: {{ $child->assignedCategory->name }}</span>
            </div>
        @endif
        @if($child->teacher_note)
            <p style="font-size: 0.96rem; background: #ffffff; padding: 12px 16px; border-radius: 8px; border: 2px solid var(--border-quiet); margin: 0 0 8px;">
                “{{ $child->teacher_note }}”
            </p>
        @endif
        <div style="font-size: 0.82rem; color: var(--text-muted);">
            Daripada: <strong>{{ $child->teacherReviewer->name ?? 'Guru Sekolah' }}</strong>
            @if($child->teacher_note_updated_at)
                &bull; {{ $child->teacher_note_updated_at->format('d/m/Y, h:i A') }}
            @endif
        </div>
    @else
        <p style="color: var(--text-muted); margin: 0; font-size: 0.92rem;">
            Tiada ulasan khusus direkodkan buat masa ini.
        </p>
    @endif
</section>

{{-- METRICS SUMMARY ROW --}}
<div class="sc-report-metrics print-metrics-row">
    {{-- OVERALL PROGRESS CARD --}}
    <div class="sc-quiet-card">
        <h2 class="sc-section-heading">Penguasaan keseluruhan BIM</h2>
        <div style="display: flex; align-items: baseline; gap: 8px; margin-bottom: 12px;">
            <span class="sc-num-pixel" style="font-size: 2.6rem; color: {{ $overallDone ? 'var(--success-text)' : 'var(--primary)' }};">
                {{ $overallPct }}%
            </span>
            <span style="color: var(--text-muted); font-size: 0.9rem;">selesai</span>
        </div>
        <div class="sc-progress-bar" style="height: 16px;">
            <div class="sc-progress-bar__fill {{ $overallDone ? 'sc-progress-bar__fill--done' : '' }}" style="width: {{ $overallPct }}%;"></div>
        </div>
    </div>

    {{-- ACTIVITY CHART CARD --}}
    <div class="sc-quiet-card">
        <h2 class="sc-section-heading" style="margin-bottom: 10px;">Aktiviti latihan (14 hari lepas)</h2>
        <div style="height: 160px; width: 100%;">
            <canvas id="activityChart"></canvas>
        </div>
    </div>
</div>

{{-- CATEGORY PROGRESS BREAKDOWN --}}
<section class="sc-quiet-card" style="margin-bottom: 24px;">
    <h2 class="sc-section-heading">Pecahan mengikut kategori modul</h2>

    <div class="sc-category-grid print-grid-2">
        @foreach($summary['categories'] as $cat)
            @php
                $catPct = (int) ($cat['percent'] ?? 0);
                $catDone = $catPct >= 100;
            @endphp
            <div class="sc-category-tile">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px;">
                    <div style="font-weight: 700; font-size: 1rem; color: var(--primary);">
                        {{ $cat['name'] }}
                    </div>
                    <div class="sc-progress-pct {{ $catDone ? 'sc-progress-pct--done' : '' }}">
                        {{ $catPct }}%
                    </div>
                </div>

                <div class="sc-progress-bar" style="margin-bottom: 6px;">
                    <div class="sc-progress-bar__fill {{ $catDone ? 'sc-progress-bar__fill--done' : '' }}" style="width: {{ $catPct }}%;"></div>
                </div>

                <div style="font-size: 0.8rem; color: var(--text-muted); text-align: right; font-variant-numeric: tabular-nums;">
                    {{ $cat['done'] }} / {{ $cat['total'] }} isyarat
                </div>
            </div>
        @endforeach
    </div>
</section>

<div class="sc-report-two-col print-grid-2">
    {{-- QUIZ ATTEMPTS HISTORY --}}
    <section class="sc-quiet-card">
        <h2 class="sc-section-heading">
            <x-sc-icon name="bintang-kuiz" :size="22" />
            <span>Sejarah skor kuiz</span>
        </h2>
        @if($attempts->isEmpty())
            <p style="color: var(--text-muted); font-size: 0.92rem; margin: 0;">Belum ada kuiz diselesaikan.</p>
        @else
            <div style="display: flex; flex-direction: column; gap: 8px;">
                @foreach($attempts as $att)
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 12px; background: #f8fafc; border: 1px solid var(--border-quiet); border-radius: 8px;">
                        <div>
                            <strong style="color: var(--primary);">{{ $att->category->name }}</strong>
                            <div style="font-size: 0.78rem; color: var(--text-muted);">
                                {{ $att->created_at->format('d/m/Y, h:i A') }}
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="display: inline-flex; align-items: center; gap: 2px;" aria-label="{{ $att->stars }} bintang">
                                @for($i = 0; $i < $att->stars; $i++)
                                    <x-sc-icon name="bintang-kuiz" :size="16" />
                                @endfor
                                @if($att->stars === 0)
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </div>
                            <div class="sc-num-pixel" style="font-size: 0.85rem; color: var(--primary);">
                                {{ $att->score }} / {{ $att->total }} mata
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- SIGNS NEEDING PRACTICE --}}
    <section class="sc-quiet-card">
        <h2 class="sc-section-heading">
            <x-sc-icon name="soalan" :size="22" />
            <span>Perlu latihan tambahan</span>
        </h2>
        @if($needsPractice->isEmpty())
            <div style="text-align: center; padding: 20px 12px; color: var(--text-muted);">
                <div style="display: flex; justify-content: center; margin-bottom: 10px;">
                    <x-sc-icon name="trofi" :size="44" />
                </div>
                <p style="margin: 0; font-size: 0.92rem;">Semua isyarat yang dilatih telah berjaya dikuasai.</p>
            </div>
        @else
            <div style="display: flex; flex-direction: column; gap: 8px;">
                @foreach($needsPractice as $p)
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 12px; background: #fef2f2; border-radius: 8px; border: 1px solid rgba(214, 48, 49, 0.28);">
                        <div>
                            <strong style="color: var(--primary);">{{ $p->sign->word }}</strong> ({{ $p->sign->meaning_en }})
                            <div style="font-size: 0.78rem; color: var(--text-muted);">
                                Dilatih {{ $p->practice_count }} kali
                            </div>
                        </div>
                        <div class="sc-num-pixel" style="font-size: 0.88rem; color: var(--sc-danger-dark);">
                            Ketepatan: {{ (int) $p->best_confidence }}%
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>

{{-- ARCADE GAME HISTORY (PENEMBAK BUIH BINTANG) --}}
<section class="sc-quiet-card" style="margin-bottom: 24px;">
    <h2 class="sc-section-heading">
        <x-sc-icon name="permainan" :size="22" />
        <span>Sejarah Permainan Arked BIM</span>
    </h2>
    @if(isset($gameAttempts) && $gameAttempts->isNotEmpty())
        @php
            $stageLabels = [
                'huruf' => 'Tahap 1: Huruf Pantas',
                'nombor' => 'Tahap 2: Nombor Bintang',
                'campuran' => 'Tahap 3: Campuran BIM',
            ];
        @endphp
        <div style="overflow-x: auto;">
            <table class="sc-data-table">
                <thead>
                    <tr>
                        <th>Tahap</th>
                        <th>Skor</th>
                        <th>Bintang</th>
                        <th>Kombo maks</th>
                        <th>Tarikh</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($gameAttempts as $ga)
                        <tr>
                            <td style="font-weight: 700; color: var(--primary);">{{ $stageLabels[$ga->stage] ?? ucfirst($ga->stage) }}</td>
                            <td class="sc-num-pixel">+{{ $ga->score }} XP</td>
                            <td class="sc-num-pixel">{{ $ga->stars }} / 3</td>
                            <td class="sc-num-pixel">{{ $ga->max_combo }}x</td>
                            <td style="color: var(--text-muted);">{{ $ga->created_at?->format('d/m/Y, h:i A') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p style="color: var(--text-muted); margin: 0; font-size: 0.92rem;">
            Belum ada rekod permainan Penembak Buih Bintang lagi.
        </p>
    @endif
</section>

{{-- PRINT-ONLY OFFICIAL SIGNATURE BLOCK --}}
<div class="print-only" style="margin-top: 2.2rem; padding-top: 1.2rem; border-top: 2px dashed #cbd5e1; break-inside: avoid; page-break-inside: avoid;">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 3rem;">
        <div>
            <div style="font-size: 0.82rem; font-weight: 700; color: #475569; margin-bottom: 2.8rem;">
                Disahkan Oleh (Guru Kelas / Pembimbing):
            </div>
            <div style="border-bottom: 1.5px solid #1e293b; margin-bottom: 0.35rem;"></div>
            <div style="font-size: 0.85rem; font-weight: 700;">
                Nama: {{ $isTeacher ? Auth::user()->name : ($child->teacherReviewer->name ?? '..................................................') }}
            </div>
            <div style="font-size: 0.8rem; color: #64748b;">Tarikh: ....................................</div>
        </div>

        <div>
            <div style="font-size: 0.82rem; font-weight: 700; color: #475569; margin-bottom: 2.8rem;">
                Diterima &amp; Disemak Oleh (Ibu Bapa / Penjaga):
            </div>
            <div style="border-bottom: 1.5px solid #1e293b; margin-bottom: 0.35rem;"></div>
            <div style="font-size: 0.85rem; font-weight: 700;">
                Nama: {{ ! $isTeacher ? Auth::user()->name : '..................................................' }}
            </div>
            <div style="font-size: 0.8rem; color: #64748b;">Tarikh: ....................................</div>
        </div>
    </div>
</div>

@if($canEditProfile)
<div id="modal-edit-child" class="sc-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-edit-child-title">
    <div class="sc-modal-card">
        <button type="button" class="sc-modal-close" onclick="document.getElementById('modal-edit-child').style.display='none'" aria-label="Tutup">
            &times;
        </button>

        <h2 id="modal-edit-child-title" class="sc-modal-title">Kemas kini profil &amp; PIN {{ $child->name }}</h2>
        <p style="color: var(--text-muted); font-size: 0.88rem; margin: 0 0 16px;">
            Biarkan ruangan PIN kosong jika tidak mahu menukar PIN 4 digit sedia ada.
        </p>

        <form action="{{ route('guardian.child.update', $child) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label" for="edit_name">Nama murid</label>
                <input type="text" id="edit_name" name="name" value="{{ $child->name }}" class="form-input" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label class="form-label" for="edit_age">Umur (tahun)</label>
                    <input type="number" id="edit_age" name="age" min="2" max="18" value="{{ $child->age }}" class="form-input">
                </div>

                <div class="form-group">
                    <label class="form-label" for="edit_pin">PIN 4 digit baharu (pilihan)</label>
                    <input type="password" id="edit_pin" name="pin" maxlength="4" pattern="\d{4}" inputmode="numeric" class="form-input" placeholder="••••">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Avatar</label>
                <div class="avatar-selector">
                    @foreach($avatars as $key => $meta)
                        <label title="{{ $meta['name'] ?? ucfirst($key) }}">
                            <input type="radio" name="avatar" value="{{ $key }}" class="avatar-radio" {{ $child->pixelAvatarKey() === $key ? 'checked' : '' }}>
                            <div class="avatar-box" style="background: {{ $meta['bg'] ?? '#e0f2fe' }};">
                                <img src="{{ asset($meta['full'] ?? $meta['head']) }}" alt="{{ $meta['name'] ?? ucfirst($key) }}" width="40" height="44" decoding="async" style="width: 40px; height: 44px; object-fit: contain; image-rendering: pixelated; display: block;">
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="btn sc-btn-green btn-block">
                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan perubahan
            </button>
        </form>
    </div>
</div>
@endif
@endsection
