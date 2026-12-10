@extends('layouts.admin', ['title' => $student->name.' — Profil pelajar'])

@section('content')
<div style="margin-bottom: 14px;">
    <a href="{{ route('admin.students') }}" class="adm-filter-pill" style="min-block-size: 36px; padding: 4px 12px;">
        &larr; Senarai pelajar
    </a>
</div>

{{-- Student Hero Card with Pixel Avatar --}}
<div class="adm-card" style="margin-bottom: 20px;">
    <div class="adm-page-head" style="margin-bottom: 0; align-items: center;">
        <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
            <span class="adm-student-avatar adm-student-avatar--lg" style="background: {{ $student->avatarBg() }};" aria-hidden="true">
                <img src="{{ $student->avatarUrl() }}" alt="{{ $student->name }}">
            </span>
            <div>
                <div class="adm-eyebrow">Profil pelajar BIM</div>
                <h1>{{ $student->name }}</h1>
                <p class="adm-page-sub" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 6px;">
                    <span class="adm-code-pill">{{ $student->student_code }}</span>
                    <span>&middot; {{ $student->age ? $student->age.' tahun' : 'Umur tidak dinyatakan' }}</span>
                    <span>&middot; Didaftar {{ $student->created_at->format('d M Y') }}</span>
                    @if($student->creator) <span>&middot; oleh {{ $student->creator->name }}</span> @endif
                </p>
            </div>
        </div>

        <form action="{{ route('admin.students.delete', $student) }}" method="POST" onsubmit="return confirm('Padam profil murid ini? Semua rekod kemajuan akan turut dipadam.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">
                Padam murid
            </button>
        </form>
    </div>
</div>

{{-- 4 KPI Cards --}}
<div class="adm-kpi-grid">
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Penguasaan BIM</span>
            <span class="dash-metric-icon dash-metric-icon--emerald" aria-hidden="true"><x-sc-icon name="trofi" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ $summary['overall'] }}%</div>
        <div class="adm-progress-track adm-progress-track--sm" style="margin-top: 6px;">
            <div class="adm-progress-fill {{ $summary['overall'] >= 80 ? 'adm-progress-fill--ok' : 'adm-progress-fill--sky' }}" style="width: {{ $summary['overall'] }}%;"></div>
        </div>
    </div>
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Isyarat dikuasai</span>
            <span class="dash-metric-icon" aria-hidden="true"><x-sc-icon name="buku" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ $stats['mastered'] }}</div>
        <div class="dash-metric-sub dash-metric-sub--pos">Isyarat lengkap dikuasai</div>
    </div>
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Jumlah latihan</span>
            <span class="dash-metric-icon" aria-hidden="true"><x-sc-icon name="kamera-ai" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ $stats['practices'] }}</div>
        <div class="dash-metric-sub dash-metric-sub--accent">{{ $stats['quizzes'] }} sesi kuiz &amp; latihan</div>
    </div>
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Bintang dikumpul</span>
            <span class="dash-metric-icon dash-metric-icon--amber" aria-hidden="true"><x-sc-icon name="bintang-kuiz" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ $student->stars }}</div>
        <div class="dash-metric-sub dash-metric-sub--warn">Rekod terbaik {{ $stats['best_stars'] }} bintang</div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 20px;">
    <div class="adm-card">
        <div class="adm-card-head">
            <h2 class="adm-card-title">Penjaga &amp; guru dipautkan</h2>
            <span class="adm-pill adm-pill--info">{{ $student->guardians->count() }} pautan</span>
        </div>
        @forelse($student->guardians as $g)
            <div class="adm-list-row">
                <div>
                    <div style="font-weight: 800; color: var(--adm-ink); font-size: 0.88rem;">{{ $g->name }}</div>
                    <div style="font-size: 0.78rem; color: var(--adm-text-muted);">{{ $g->email }}</div>
                </div>
                <span class="adm-type-tag {{ $g->isTeacher() ? 'adm-type-tag--dynamic' : '' }}">{{ $g->pivot->relationship }}</span>
            </div>
        @empty
            <p style="color: var(--adm-text-muted); font-size: 0.85rem; margin: 0;">Tiada penjaga dipautkan</p>
        @endforelse

        <h3 style="font-size: 0.88rem; font-weight: 800; color: var(--adm-ink); margin: 20px 0 8px;">Ulasan guru</h3>
        @if($student->teacher_note)
            <div style="background: var(--adm-canvas); border: 2px solid var(--adm-border-quiet); padding: 12px 16px; border-radius: 12px; font-size: 0.86rem;">
                {{ $student->teacher_note }}
                <div style="font-size: 0.75rem; color: var(--adm-text-muted); margin-top: 6px; font-weight: 700;">
                    {{ $student->teacherReviewer?->name }} &middot; {{ $student->teacher_note_updated_at?->diffForHumans() }}
                </div>
            </div>
        @else
            <p style="color: var(--adm-text-muted); font-size: 0.84rem; margin: 0;">Belum ada ulasan guru</p>
        @endif
        @if($student->assignedCategory)
            <div style="margin-top: 12px;">
                <span class="adm-pill adm-pill--info">Tugasan minggu ini: {{ $student->assignedCategory->name }}</span>
            </div>
        @endif
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <h2 class="adm-card-title">Kemajuan mengikut modul</h2>
            <span class="adm-mono" style="color: var(--adm-accent);">{{ $summary['overall'] }}%</span>
        </div>
        @foreach($summary['categories'] as $row)
            <div style="margin-bottom: 14px;">
                <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 6px;">
                    <span style="color: var(--adm-ink); font-weight: 800;">{{ $row['name'] }}</span>
                    <span class="adm-mono" style="color: var(--adm-text-muted);">{{ $row['done'] }}/{{ $row['total'] }} ({{ $row['percent'] }}%)</span>
                </div>
                <div class="adm-progress-track">
                    <div class="adm-progress-fill {{ $row['percent'] >= 100 ? 'adm-progress-fill--ok' : ($row['percent'] >= 40 ? 'adm-progress-fill--sky' : 'adm-progress-fill--warn') }}" style="width: {{ $row['percent'] }}%;"></div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px;">
    <div class="adm-card">
        <div class="adm-card-head">
            <h2 class="adm-card-title">Sejarah kuiz</h2>
            <span class="adm-mono" style="font-size: 0.82rem; color: var(--adm-text-muted);">{{ $attempts->count() }} rekod</span>
        </div>
        @forelse($attempts as $a)
            @php
                $aPct = $a->total > 0 ? round(($a->score / $a->total) * 100) : 0;
            @endphp
            <div class="adm-list-row">
                <div>
                    <div style="font-weight: 800; color: var(--adm-ink); font-size: 0.88rem;">
                        {{ $a->category->name ?? '-' }}
                        <span style="font-weight: 600; color: var(--adm-text-muted); font-size: 0.78rem;">({{ ($a->mode ?? 'choice') === 'spelling' ? 'Mengeja' : 'Pilihan' }})</span>
                    </div>
                    <div style="font-size: 0.75rem; color: var(--adm-text-muted);">{{ $a->created_at->diffForHumans() }}</div>
                </div>
                <span class="adm-pill {{ $aPct >= 75 ? 'adm-pill--ok' : 'adm-pill--warn' }}">
                    <span class="adm-mono">{{ $a->score }}/{{ $a->total }}</span>
                </span>
            </div>
        @empty
            <p style="color: var(--adm-text-muted); font-size: 0.84rem; margin: 0;">Belum ada sejarah kuiz</p>
        @endforelse
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <h2 class="adm-card-title">Aktiviti terkini</h2>
        </div>
        @forelse($recent as $p)
            <div class="adm-list-row">
                <div>
                    <span style="font-weight: 800; color: var(--adm-ink); font-size: 0.88rem;">{{ $p->sign->word ?? '-' }}</span>
                    <span style="color: var(--adm-text-muted); font-size: 0.78rem;">({{ $p->sign->category->name ?? '' }})</span>
                </div>
                <span class="adm-pill {{ $p->mastered ? 'adm-pill--ok' : 'adm-pill--muted' }}">
                    <span class="adm-dot {{ $p->mastered ? 'adm-dot--ok' : 'adm-dot--muted' }}"></span>
                    {{ $p->mastered ? 'Dikuasai' : $p->practice_count.'x latihan' }}
                </span>
            </div>
        @empty
            <p style="color: var(--adm-text-muted); font-size: 0.84rem; margin: 0;">Belum ada aktiviti</p>
        @endforelse
    </div>
</div>
@endsection
