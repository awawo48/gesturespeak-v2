@extends('layouts.admin', ['title' => 'Profil pelajar — Sign Cilik'])

@section('content')
@php
    $stStats = $studentStats ?? [
        'total_students' => $students->total(),
        'total_stars' => 0,
        'total_quizzes' => 0,
        'total_mastered' => 0,
    ];
    $signsDenom = max(1, (int) ($totalSignsCount ?? 1));
@endphp

<div class="adm-page-head">
    <div>
        <div class="adm-eyebrow">Pengurusan pelajar</div>
        <h1>Profil pelajar</h1>
        <p class="adm-page-sub">Senarai kanak-kanak berdaftar, avatar piksel, kod log masuk dan kemajuan penguasaan BIM</p>
    </div>

    <form method="GET" action="{{ route('admin.students') }}" style="display: flex; gap: 8px; flex-wrap: wrap;">
        <input
            type="text"
            name="search"
            value="{{ $search }}"
            class="form-input"
            placeholder="Cari nama atau kod murid"
            style="width: 240px;"
        >
        <button type="submit" class="btn btn-primary btn-sm">Cari</button>
    </form>
</div>

{{-- 4 KPI Cards --}}
<div class="adm-kpi-grid">
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Jumlah pelajar</span>
            <span class="dash-metric-icon" aria-hidden="true"><x-sc-icon name="pelajar" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ number_format($stStats['total_students']) }}</div>
        <div class="dash-metric-sub dash-metric-sub--accent">Profil kanak-kanak berdaftar</div>
    </div>
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Jumlah bintang</span>
            <span class="dash-metric-icon dash-metric-icon--amber" aria-hidden="true"><x-sc-icon name="bintang-kuiz" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ number_format($stStats['total_stars']) }}</div>
        <div class="dash-metric-sub dash-metric-sub--warn">Terkumpul daripada kuiz &amp; latihan</div>
    </div>
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Isyarat dikuasai</span>
            <span class="dash-metric-icon dash-metric-icon--emerald" aria-hidden="true"><x-sc-icon name="trofi" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ number_format($stStats['total_mastered']) }}</div>
        <div class="dash-metric-sub dash-metric-sub--pos">Pencapaian keseluruhan pelajar</div>
    </div>
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Sesi kuiz</span>
            <span class="dash-metric-icon" aria-hidden="true"><x-sc-icon name="buku" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ number_format($stStats['total_quizzes']) }}</div>
        <div class="dash-metric-sub">Jumlah percubaan kuiz direkod</div>
    </div>
</div>

<div class="adm-card adm-card-flush" tabindex="0" role="region" aria-label="Senarai profil pelajar">
    <div class="adm-card-head" style="padding: 16px 20px 12px; margin-bottom: 0; border-bottom: 2px solid var(--adm-hairline);">
        <h2 class="adm-card-title">Senarai Pelajar Berdaftar</h2>
        <span class="adm-mono" style="font-size: 0.82rem; color: var(--adm-text-muted);">{{ $students->total() }} pelajar</span>
    </div>

    <table class="adm-table">
        <thead>
            <tr>
                <th>Pelajar</th>
                <th>Kod murid</th>
                <th>Kemajuan BIM</th>
                <th style="text-align: right;">Bintang</th>
                <th>Penjaga / guru</th>
                <th style="text-align: right;">Kuiz</th>
                <th style="text-align: right;">Tindakan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($students as $st)
                @php
                    $masteredCount = $st->progress->where('mastered', true)->count();
                    $pct = min(100, (int) round(($masteredCount / $signsDenom) * 100));
                @endphp
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 11px;">
                            <span class="adm-student-avatar" style="background: {{ $st->avatarBg() }};" aria-hidden="true">
                                <img src="{{ $st->avatarUrl() }}" alt="" loading="lazy">
                            </span>
                            <div>
                                <a href="{{ route('admin.students.show', $st) }}" style="font-weight: 800; color: var(--adm-ink); text-decoration: none;">
                                    {{ $st->name }}
                                </a>
                                <div style="font-size: 0.78rem; color: var(--adm-text-muted);">
                                    {{ $st->age ? $st->age.' tahun' : 'Umur belum diisi' }}
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="adm-code-pill">{{ $st->student_code }}</span>
                    </td>
                    <td style="min-width: 150px;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.76rem; font-weight: 800; color: var(--adm-text-muted); margin-bottom: 4px;">
                            <span>{{ $masteredCount }} dikuasai</span>
                            <span class="adm-mono" style="color: var(--adm-ink);">{{ $pct }}%</span>
                        </div>
                        <div class="adm-progress-track adm-progress-track--sm">
                            <div class="adm-progress-fill {{ $pct >= 80 ? 'adm-progress-fill--ok' : ($pct >= 35 ? 'adm-progress-fill--sky' : 'adm-progress-fill--warn') }}" style="width: {{ $pct }}%;"></div>
                        </div>
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        <span class="adm-pill adm-pill--warn">
                            <span class="adm-mono">{{ $st->stars }}</span> ★
                        </span>
                    </td>
                    <td style="font-size: 0.82rem; color: var(--adm-text-secondary);">
                        @if($st->guardians->isNotEmpty())
                            {{ $st->guardians->map(fn ($g) => $g->name.' ('.$g->pivot->relationship.')')->implode(', ') }}
                        @else
                            <span style="color: var(--adm-text-muted);">Tiada</span>
                        @endif
                    </td>
                    <td class="adm-mono" style="text-align: right; color: var(--adm-text-secondary);">
                        {{ $st->quiz_attempts_count }}
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        <div class="adm-row-actions">
                            <a href="{{ route('admin.students.show', $st) }}" class="adm-row-action adm-row-action--sky">Butiran</a>
                            <form action="{{ route('admin.students.delete', $st) }}" method="POST" onsubmit="return confirm('Padam profil murid ini? Semua rekod kemajuan akan turut dipadam.')" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="adm-row-action adm-row-action--danger">Padam</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 2rem; color: var(--adm-text-muted);">
                        Tiada rekod murid dijumpai
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top: 20px;">
    {{ $students->links() }}
</div>
@endsection
