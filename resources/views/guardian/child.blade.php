@extends('layouts.app', ['title' => 'Laporan Kemajuan: '.$child->name.' - Sign Cilik'])

@php
    $isTeacher = Auth::user()->isTeacher();
    $canEditProfile = $isCreator || Auth::user()->isParent();
    $overallPct = (int) ($summary['overall'] ?? 0);
    $overallDone = $overallPct >= 100;
    $quizAvgPct = $quizAvgPct ?? ($attempts->isNotEmpty()
        ? (int) round($attempts->avg(fn ($a) => $a->total > 0 ? ($a->score / $a->total) * 100 : 0))
        : null);
    $isInactive = $isInactive ?? false;
    $inactiveDays = $inactiveDays ?? 0;
@endphp

@if(! $isTeacher && $isInactive)
    @push('sidebar-alert')
        <div class="sc-sidebar-alert" role="alert" aria-label="Amaran anak tidak aktif melebihi 7 hari">
            <div class="sc-sidebar-alert__head">
                <span><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Amaran &gt; 7 Hari</span>
                <span class="sc-sidebar-alert__badge">1</span>
            </div>
            <div class="sc-sidebar-alert__list">
                <a href="{{ route('guardian.child.show', $child) }}" class="sc-sidebar-alert__item">
                    <span>{{ $child->name }}</span>
                    <span class="sc-sidebar-alert__days">{{ $inactiveDays }}h</span>
                </a>
            </div>
        </div>
    @endpush
@endif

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
        .duo-sidebar,
        .duo-mobile-bar,
        .duo-bottom-tabs,
        .duo-bottom-nav,
        .alert,
        .no-print,
        #kiko-widget,
        #modal-edit-child {
            display: none !important;
        }

        .duo-shell-content,
        .duo-main,
        .page-container {
            max-width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .print-only {
            display: block !important;
        }

        .card,
        .sc-quiet-card,
        .sc-duo-card,
        .sc-kpi-card--figma,
        .sc-table-card {
            box-shadow: none !important;
            border: 1.5px solid #cbd5e1 !important;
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

        .sc-kpi-grid--3 {
            display: grid !important;
            grid-template-columns: repeat(3, 1fr) !important;
            gap: 0.8rem !important;
        }

        .print-metrics-row,
        .sc-report-metrics {
            display: grid !important;
            grid-template-columns: 1.5fr 1fr !important;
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
                return parts[2] + '/' + parts[1];
            });
            const data = Object.values(rawData);

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Bilangan Latihan Isyarat',
                        data: data,
                        backgroundColor: '#38bdf8',
                        borderColor: '#0369a1',
                        borderWidth: 2,
                        borderRadius: 6,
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

    function scCopyReportCode(btn) {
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

@section('content')
{{-- PRINT-ONLY OFFICIAL REPORT LETTERHEAD --}}
<div class="print-only" style="border-bottom: 3px solid #0f2942; padding-bottom: 0.8rem; margin-bottom: 1rem;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
        <div>
            <div style="font-size: 0.82rem; font-weight: 800; color: #0369a1;">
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

{{-- TOP ACTION BAR --}}
<div class="no-print" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 12px;">
    <a href="{{ route('guardian.dashboard') }}" class="sc-back-link">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke {{ $isTeacher ? 'Portal Kelas' : 'Dashboard Penjaga' }}
    </a>

    <button type="button" onclick="window.print()" class="sc-btn-sky">
        <i class="fa-solid fa-print" aria-hidden="true"></i> Cetak / Simpan PDF Laporan
    </button>
</div>

{{-- CHILD PROFILE BANNER --}}
<section class="sc-duo-card" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
    <div style="display: flex; align-items: center; gap: 16px; min-width: 0;">
        <x-sc-avatar :student="$child" :size="60" class="sc-child-avatar sc-child-avatar--lg" />
        <div style="min-width: 0;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <h1 class="sc-portal-header__title">{{ $child->name }}</h1>
                <span class="sc-xp-pill">
                    <x-sc-icon name="xp-kilat" :size="16" />
                    <span>{{ $child->stars }} XP</span>
                </span>
                @if($isInactive)
                    <span class="sc-danger-pill">{{ $inactiveDays }} hari tidak aktif</span>
                @endif
            </div>
            <div style="color: var(--sc-muted); font-size: 0.92rem; margin-top: 5px;">
                Kod murid: <strong class="sc-num-pixel" style="color: var(--sc-navy);">{{ $child->student_code }}</strong> &bull;
                Umur: <strong>{{ $child->age ?? '-' }} tahun</strong>
                @if($child->creator)
                    &bull; Didaftar oleh: <strong>{{ $child->creator->name }}</strong>
                @endif
            </div>

            <div style="display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap; align-items: center;">
                <span style="font-size: 0.8rem; font-weight: 700; color: var(--sc-muted);">Akses bersama:</span>
                @foreach($child->guardians as $g)
                    <span class="{{ $g->role === 'teacher' ? 'sc-sky-pill' : 'sc-green-pill' }}">
                        <i class="fa-solid fa-user-check" aria-hidden="true"></i> {{ $g->name }} ({{ $g->role === 'teacher' ? 'Guru' : 'Ibu Bapa' }})
                    </span>
                @endforeach
            </div>
        </div>
    </div>

    <div class="no-print" style="display: flex; gap: 8px; flex-wrap: wrap;">
        <form action="{{ route('guardian.child.start', $child) }}" method="POST" style="margin: 0;">
            @csrf
            <button type="submit" class="sc-btn-green">
                <i class="fa-solid fa-play" aria-hidden="true"></i> Buka Mod Murid
            </button>
        </form>

        @if($canEditProfile)
            <button type="button" id="urus-profil" class="sc-btn-sky" onclick="document.getElementById('modal-edit-child').style.display='flex'">
                <i class="fa-solid fa-key" aria-hidden="true"></i> Urus Profil / Reset PIN
            </button>
        @endif

        <form action="{{ route('guardian.child.unlink', $child) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Nyahpautkan murid ini dari akaun anda? (Profil murid kekal disimpan)')">
            @csrf
            @method('DELETE')
            <button type="submit" class="sc-btn-gold-outline" title="Nyahpautkan dari akaun anda">
                <i class="fa-solid fa-unlink" aria-hidden="true"></i> Nyahpaut
            </button>
        </form>

        @if($isCreator)
            <form action="{{ route('guardian.child.destroy', $child) }}" method="POST" style="margin: 0;" onsubmit="return confirm('AMARAN: Padam profil {{ $child->name }} dan semua rekod kemajuannya secara kekal?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="sc-btn-danger-outline" title="Padam profil murid sepenuhnya">
                    <i class="fa-solid fa-trash" aria-hidden="true"></i> Padam Profil
                </button>
            </form>
        @endif
    </div>
</section>

{{-- 3 TOP KPI CARDS (Figma Ibu Bapa 02 · 217:261) --}}
<section class="sc-kpi-grid--3" aria-label="Ringkasan pencapaian utama">
    <div class="sc-kpi-card--figma">
        <div class="sc-kpi-card__top">
            <span class="sc-kpi-card__label">Penguasaan BIM</span>
            <span class="sc-kpi-card__tile sc-kpi-card__tile--green"><x-sc-icon name="buku" :size="22" /></span>
        </div>
        <div class="sc-kpi-card__value {{ $overallDone ? 'sc-kpi-card__value--green' : 'sc-kpi-card__value--blue' }}">
            {{ $overallPct }}%
        </div>
        <div class="sc-progress-bar" style="height: 10px;">
            <div class="sc-progress-bar__fill {{ $overallDone ? 'sc-progress-bar__fill--done' : '' }}" style="width: {{ $overallPct }}%;"></div>
        </div>
    </div>

    <div class="sc-kpi-card--figma">
        <div class="sc-kpi-card__top">
            <span class="sc-kpi-card__label">Jumlah XP &amp; Bintang</span>
            <span class="sc-kpi-card__tile sc-kpi-card__tile--gold"><x-sc-icon name="xp-kilat" :size="22" /></span>
        </div>
        <div class="sc-kpi-card__value sc-kpi-card__value--warn">
            <x-sc-icon name="xp-kilat" :size="24" />
            <span>{{ $child->stars }}</span>
        </div>
        <div class="sc-kpi-card__sub">Ganjaran latihan, kuiz &amp; arked</div>
    </div>

    <div class="sc-kpi-card--figma">
        <div class="sc-kpi-card__top">
            <span class="sc-kpi-card__label">Purata Kuiz</span>
            <span class="sc-kpi-card__tile"><x-sc-icon name="bintang-kuiz" :size="22" /></span>
        </div>
        <div class="sc-kpi-card__value sc-kpi-card__value--blue">
            {{ $quizAvgPct !== null ? $quizAvgPct.'%' : '-' }}
        </div>
        <div class="sc-kpi-card__sub">{{ $attempts->count() }} percubaan kuiz direkodkan</div>
    </div>
</section>

{{-- ROLE-SPECIFIC PANEL: TEACHER FEEDBACK FORM (NO-PRINT) --}}
@if($isTeacher)
    <section id="ulasan-guru" class="sc-duo-card no-print" style="margin-bottom: 22px; background: #f0f9ff; border-color: #7dd3fc;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 14px; flex-wrap: wrap; gap: 8px;">
            <div>
                <h2 class="sc-section-heading" style="margin-bottom: 4px; color: var(--sc-sky);">
                    <x-sc-icon name="guru" :size="24" />
                    <span>Ulasan Guru &amp; Tugasan Mingguan</span>
                </h2>
                <p style="font-size: 0.88rem; color: var(--sc-muted); margin: 0; max-width: 62ch;">
                    Ulasan dan modul fokus di bawah akan dipaparkan terus di Dashboard Penjaga, Pusat Belajar {{ $child->name }}, dan cetakan laporan rasmi.
                </p>
            </div>
            @if($child->teacher_note_updated_at)
                <span class="sc-sky-pill">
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

            <button type="submit" class="sc-btn-green">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Simpan Ulasan &amp; Hantar ke Ibu Bapa
            </button>
        </form>
    </section>
@endif

{{-- READ-ONLY TEACHER REVIEW CARD (VISIBLE TO PARENTS ON SCREEN + ALWAYS VISIBLE ON PRINT) --}}
<section class="sc-duo-card {{ $isTeacher ? 'print-only' : '' }}" style="margin-bottom: 22px; background: #f0f9ff; border-color: #7dd3fc;">
    <h2 class="sc-section-heading" style="color: var(--sc-sky); margin-bottom: 12px;">
        <x-sc-icon name="guru" :size="22" />
        <span>Pesanan Cikgu &amp; Fokus Latihan</span>
    </h2>
    @if($child->teacher_note || $child->assignedCategory)
        @if($child->assignedCategory)
            <div class="sc-gold-pill" style="margin-bottom: 10px;">
                <x-sc-category-icon :category="$child->assignedCategory" :size="18" />
                <span>Fokus minggu ini: {{ $child->assignedCategory->name }}</span>
            </div>
        @endif
        @if($child->teacher_note)
            <p style="font-size: 0.96rem; background: #ffffff; padding: 13px 16px; border-radius: 12px; border: 2px solid #bae6fd; margin: 0 0 8px; color: var(--sc-ink);">
                &ldquo;{{ $child->teacher_note }}&rdquo;
            </p>
        @endif
        <div style="font-size: 0.82rem; color: var(--sc-muted);">
            Daripada: <strong>{{ $child->teacherReviewer->name ?? 'Guru Sekolah' }}</strong>
            @if($child->teacher_note_updated_at)
                &bull; {{ $child->teacher_note_updated_at->format('d/m/Y, h:i A') }}
            @endif
        </div>
    @else
        <p style="color: var(--sc-muted); margin: 0; font-size: 0.92rem;">
            Tiada pesanan khusus daripada guru direkodkan buat masa ini.
        </p>
    @endif
</section>

{{-- 14-DAY ACTIVITY CHART + PRINT-READY CODE SLIP CARD --}}
<div class="sc-report-metrics print-metrics-row">
    <section class="sc-duo-card">
        <h2 class="sc-section-heading" style="margin-bottom: 10px;">
            <x-sc-icon name="pelajar-cemerlang" :size="22" />
            <span>Aktiviti Latihan (14 Hari Lepas)</span>
        </h2>
        <div style="height: 175px; width: 100%;">
            <canvas id="activityChart"></canvas>
        </div>
    </section>

    <section class="sc-duo-card" style="background: #fffdf7; border-style: dashed; border-color: #94a3b8; display: flex; flex-direction: column; justify-content: space-between; gap: 12px;">
        <div>
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px;">
                <h2 class="sc-section-heading" style="margin: 0; font-size: 1.1rem;">
                    <x-sc-icon name="kod-pin" :size="20" />
                    <span>Slip Kod Murid</span>
                </h2>
                <span class="sc-sky-pill">Sedia Cetak</span>
            </div>
            <p style="font-size: 0.84rem; color: var(--sc-muted); margin: 0 0 12px;">
                Gunakan kod di bawah bersama PIN 4 digit pada halaman <strong>Log Masuk Pelajar</strong> atau kongsi bersama guru/pasangan.
            </p>
            <div class="sc-code-strip">
                <div>
                    <div class="sc-code-strip__label">{{ $child->name }}</div>
                    <div class="sc-code-strip__value" style="font-size: 1.35rem;">{{ $child->student_code }}</div>
                </div>
                <button
                    type="button"
                    class="btn sc-btn-white btn-sm no-print"
                    data-copy-code="{{ $child->student_code }}"
                    onclick="scCopyReportCode(this)"
                    aria-label="Salin kod murid {{ $child->student_code }}"
                >
                    <i class="fa-regular fa-copy" aria-hidden="true"></i> <span>Salin</span>
                </button>
            </div>
        </div>
        <div style="font-size: 0.78rem; color: var(--sc-muted); font-weight: 700;">
            URL Log Masuk Murid: <span>{{ route('student.login') }}</span>
        </div>
    </section>
</div>

{{-- UNIT MASTERY PROGRESS BARS --}}
<section class="sc-duo-card" style="margin-bottom: 22px;">
    <h2 class="sc-section-heading">
        <x-sc-icon name="buku" :size="22" />
        <span>Penguasaan Mengikut Unit BIM</span>
    </h2>

    <div class="sc-category-grid print-grid-2">
        @foreach($summary['categories'] as $cat)
            @php
                $catPct = (int) ($cat['percent'] ?? 0);
                $catDone = $catPct >= 100;
            @endphp
            <div class="sc-category-tile">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px;">
                    <div style="font-weight: 800; font-size: 0.96rem; color: var(--sc-navy);">
                        {{ $cat['name'] }}
                    </div>
                    <div class="sc-progress-pct {{ $catDone ? 'sc-progress-pct--done' : '' }}">
                        {{ $catPct }}%
                    </div>
                </div>

                <div class="sc-progress-bar" style="margin-bottom: 6px;">
                    <div class="sc-progress-bar__fill {{ $catDone ? 'sc-progress-bar__fill--done' : '' }}" style="width: {{ $catPct }}%;"></div>
                </div>

                <div style="font-size: 0.8rem; color: var(--sc-muted); text-align: right; font-weight: 700; font-variant-numeric: tabular-nums;">
                    {{ $cat['done'] }} / {{ $cat['total'] }} isyarat dikuasai
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- QUIZ RESULTS TABLE + SIGNS NEEDING PRACTICE --}}
<div class="sc-report-two-col print-grid-2">
    <section class="sc-table-card" style="margin-bottom: 0;">
        <div class="sc-table-card__head">
            <h2 class="sc-section-heading" style="margin: 0;">
                <x-sc-icon name="bintang-kuiz" :size="22" />
                <span>Keputusan Kuiz</span>
            </h2>
            <span class="sc-sky-pill">{{ $attempts->count() }} rekod</span>
        </div>

        @if($attempts->isEmpty())
            <div style="padding: 24px; color: var(--sc-muted); font-size: 0.92rem;">
                Belum ada kuiz diselesaikan oleh {{ $child->name }}.
            </div>
        @else
            <div style="overflow-x: auto;">
                <table class="sc-data-table">
                    <thead>
                        <tr>
                            <th>Unit</th>
                            <th>Skor</th>
                            <th>Bintang</th>
                            <th>Tarikh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($attempts as $att)
                            <tr>
                                <td style="font-weight: 800; color: var(--sc-navy);">{{ $att->category->name }}</td>
                                <td class="sc-num-pixel">{{ $att->score }} / {{ $att->total }}</td>
                                <td>
                                    @if($att->stars > 0)
                                        <span style="display: inline-flex; align-items: center; gap: 2px;" aria-label="{{ $att->stars }} bintang">
                                            @for($i = 0; $i < $att->stars; $i++)
                                                <x-sc-icon name="bintang-kuiz" :size="15" />
                                            @endfor
                                        </span>
                                    @else
                                        <span style="color: var(--sc-muted);">-</span>
                                    @endif
                                </td>
                                <td style="font-size: 0.82rem; color: var(--sc-muted);">{{ $att->created_at->format('d/m/Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="sc-duo-card">
        <h2 class="sc-section-heading">
            <x-sc-icon name="soalan" :size="22" />
            <span>Perlu Latihan Tambahan</span>
        </h2>
        @if($needsPractice->isEmpty())
            <div style="text-align: center; padding: 24px 12px; color: var(--sc-muted);">
                <div style="display: flex; justify-content: center; margin-bottom: 10px;">
                    <x-sc-icon name="trofi" :size="44" />
                </div>
                <p style="margin: 0; font-size: 0.92rem;">Semua isyarat yang dilatih telah berjaya dikuasai dengan cemerlang.</p>
            </div>
        @else
            <div style="display: flex; flex-direction: column; gap: 8px;">
                @foreach($needsPractice as $p)
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 11px 14px; background: var(--sc-danger-soft); border-radius: 12px; border: 2px solid #fca5a5;">
                        <div>
                            <strong style="color: var(--sc-navy);">{{ $p->sign->word }}</strong> ({{ $p->sign->meaning_en }})
                            <div style="font-size: 0.78rem; color: var(--sc-muted);">
                                Dilatih {{ $p->practice_count }} kali
                            </div>
                        </div>
                        <span class="sc-danger-pill">Ketepatan {{ (int) $p->best_confidence }}%</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>

{{-- ARCADE GAME HISTORY (PENEMBAK BUIH BINTANG) --}}
<section class="sc-table-card" style="margin-top: 22px;">
    <div class="sc-table-card__head">
        <h2 class="sc-section-heading" style="margin: 0;">
            <x-sc-icon name="permainan" :size="22" />
            <span>Sejarah Permainan Arked BIM</span>
        </h2>
    </div>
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
                        <th>Kombo Maks</th>
                        <th>Tarikh</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($gameAttempts as $ga)
                        <tr>
                            <td style="font-weight: 800; color: var(--sc-navy);">{{ $stageLabels[$ga->stage] ?? ucfirst($ga->stage) }}</td>
                            <td class="sc-num-pixel">+{{ $ga->score }} XP</td>
                            <td class="sc-num-pixel">{{ $ga->stars }} / 3</td>
                            <td class="sc-num-pixel">{{ $ga->max_combo }}x</td>
                            <td style="color: var(--sc-muted);">{{ $ga->created_at?->format('d/m/Y, h:i A') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div style="padding: 20px 22px; color: var(--sc-muted); font-size: 0.92rem;">
            Belum ada rekod permainan Penembak Buih Bintang lagi.
        </div>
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
        <p style="color: var(--sc-muted); font-size: 0.88rem; margin: 0 0 16px;">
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

            <button type="submit" class="sc-btn-green btn-block">
                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Perubahan
            </button>
        </form>
    </div>
</div>
@endif
@endsection
