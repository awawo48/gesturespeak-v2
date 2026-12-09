@extends('layouts.admin', ['title' => 'Pengguna & guru — Sign Cilik'])

@section('content')
@php
    $totalParentsCount = \App\Models\User::where('role', \App\Models\User::ROLE_PARENT)->count();
    $totalStudentsCount = \App\Models\Student::count();
@endphp
<div class="adm-page-head">
    <div>
        <div class="adm-eyebrow">Pengurusan akaun</div>
        <h1>Pengguna &amp; guru</h1>
        <p class="adm-page-sub">Senarai akaun ibu bapa dan guru berdaftar serta kelulusan guru baharu</p>
    </div>
</div>

@if($pendingCount > 0)
    <div class="adm-notice" role="status">
        <span><strong>{{ $pendingCount }} akaun guru</strong> sedang menunggu kelulusan anda</span>
        <a href="{{ route('admin.users', ['role' => 'teacher', 'status' => 'pending']) }}" class="btn btn-outline btn-sm">
            Lihat guru menunggu
        </a>
    </div>
@endif

{{-- Top 3 KPI Cards (Figma 1:2550) --}}
<div class="adm-kpi-grid adm-kpi-grid--3">
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Guru aktif</span>
            <span class="dash-metric-icon" aria-hidden="true"><x-sc-icon name="guru" size="20" /></span>
        </div>
        <div class="adm-kpi-val">{{ $approvedTeachersCount }} / {{ $maxTeachers }}<span class="adm-kpi-unit">guru</span></div>
        <div class="dash-metric-sub {{ $teacherQuotaFull ? 'dash-metric-sub--warn' : 'dash-metric-sub--pos' }}">
            {{ $teacherQuotaFull ? 'Kuota guru penuh' : ($maxTeachers - $approvedTeachersCount).' slot guru tersedia' }}
        </div>
    </div>
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Ibu bapa berdaftar</span>
            <span class="dash-metric-icon" aria-hidden="true"><x-sc-icon name="ibu-bapa" size="20" /></span>
        </div>
        <div class="adm-kpi-val">{{ number_format($totalParentsCount) }}</div>
        <div class="dash-metric-sub dash-metric-sub--accent">Penjaga utama akaun murid</div>
    </div>
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Pelajar</span>
            <span class="dash-metric-icon" aria-hidden="true"><x-sc-icon name="pelajar" size="20" /></span>
        </div>
        <div class="adm-kpi-val">{{ number_format($totalStudentsCount) }}</div>
        <div class="dash-metric-sub {{ $unassignedStudentsCount > 0 ? 'dash-metric-sub--warn' : 'dash-metric-sub--pos' }}">
            {{ $unassignedStudentsCount > 0 ? $unassignedStudentsCount.' belum berpaut guru' : 'Diagih seimbang merentas guru' }}
        </div>
    </div>
</div>

{{-- Teacher Quota & Balanced Student Distribution Panel --}}
@php
    $quotaPct = $maxTeachers > 0 ? min(100, (int) round(($approvedTeachersCount / $maxTeachers) * 100)) : 0;
@endphp
<div class="adm-card adm-quota-card">
    <div class="adm-card-head" style="margin-bottom: 12px;">
        <div>
            <h2 class="adm-card-title">Had guru &amp; agihan murid seimbang</h2>
            <div style="font-size: 0.8rem; color: var(--adm-text-muted); margin-top: 2px;">
                Hanya ibu bapa mencipta akaun murid. Setiap murid dipautkan secara automatik dan diseimbangkan merentas semua guru aktif.
            </div>
        </div>
        <span class="adm-pill {{ $teacherQuotaFull ? 'adm-pill--warn' : 'adm-pill--ok' }}">
            <span class="adm-dot {{ $teacherQuotaFull ? 'adm-dot--warn' : 'adm-dot--ok' }}"></span>
            <span class="adm-mono">{{ $approvedTeachersCount }}/{{ $maxTeachers }}</span>
            <span>guru aktif{{ $teacherQuotaFull ? ' (kuota penuh)' : '' }}</span>
        </span>
    </div>

    <div class="adm-pixel-track" style="margin-bottom: 14px;" title="Pengisian kuota guru: {{ $approvedTeachersCount }}/{{ $maxTeachers }} ({{ $quotaPct }}%)">
        <div class="adm-pixel-fill {{ $teacherQuotaFull ? 'adm-pixel-fill--warn' : 'adm-pixel-fill--active' }}" style="width: {{ $quotaPct }}%;"></div>
    </div>

    <div class="adm-quota-grid">
        {{-- Teacher Limit Form --}}
        <form action="{{ route('admin.settings.teacher_limit') }}" method="POST" class="adm-quota-box" style="display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap;">
            @csrf
            @method('PATCH')
            <div style="min-width: 150px; flex: 1;">
                <label for="max_teachers" class="form-label" style="display: block;">Had maksimum guru</label>
                <input
                    type="number"
                    id="max_teachers"
                    name="max_teachers"
                    min="1"
                    max="500"
                    value="{{ old('max_teachers', $maxTeachers) }}"
                    class="form-input adm-mono"
                    style="width: 100%;"
                    required
                >
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Simpan had</button>
        </form>

        {{-- Teacher Load Distribution & Rebalance Action --}}
        <div class="adm-quota-box">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 10px;">
                <span style="font-size: 0.8125rem; font-weight: 700; color: var(--adm-ink);">Agihan murid semasa</span>
                <form action="{{ route('admin.teachers.rebalance') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm" {{ $teacherDistribution->isEmpty() ? 'disabled' : '' }}>
                        Seimbangkan murid
                    </button>
                </form>
            </div>

            @if($teacherDistribution->isEmpty())
                <div style="font-size: 0.8rem; color: var(--adm-text-muted);">
                    Tiada guru aktif buat masa ini
                </div>
            @else
                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    @foreach($teacherDistribution as $t)
                        <span class="adm-teacher-chip">
                            <span>{{ $t->name }}</span>
                            <strong class="adm-teacher-chip-count">{{ $t->students_count }}</strong>
                        </span>
                    @endforeach
                </div>
            @endif

            @if($unassignedStudentsCount > 0)
                <div style="font-size: 0.78rem; font-weight: 600; color: var(--adm-warn); margin-top: 8px;">
                    {{ $unassignedStudentsCount }} murid belum mempunyai guru aktif
                </div>
            @endif
        </div>
    </div>
</div>

@if($pendingTransferRequests->isNotEmpty())
    <div id="transfer-requests" class="adm-card adm-card-flush" style="margin-bottom: 20px;">
        <div class="adm-card-head" style="padding: 16px 18px 12px; margin-bottom: 0; border-bottom: 1px solid var(--adm-hairline);">
            <div>
                <h2 class="adm-card-title">Permohonan pertukaran guru ({{ $pendingTransferRequests->count() }})</h2>
                <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-top: 2px;">
                    Guru memohon untuk mengambil alih murid melalui Kod Murid. Kelulusan anda akan menggantikan guru semasa murid tersebut.
                </div>
            </div>
            <span class="adm-status">
                <span class="adm-dot adm-dot--warn"></span>
                <span>Menunggu kelulusan</span>
            </span>
        </div>
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Murid</th>
                    <th>Guru semasa</th>
                    <th>Guru pemohon</th>
                    <th>Tarikh mohon</th>
                    <th style="text-align: right;">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pendingTransferRequests as $req)
                    <tr>
                        <td>
                            <div style="font-weight: 500; color: var(--adm-ink);">{{ $req->student?->name ?? '-' }}</div>
                            <div class="adm-mono" style="font-size: 0.78rem; color: var(--adm-text-muted);">{{ $req->student?->student_code ?? '' }}</div>
                        </td>
                        <td style="color: var(--adm-text-secondary);">
                            {{ $req->fromTeacher?->name ?? 'Tiada guru' }}
                        </td>
                        <td>
                            <div style="font-weight: 500; color: var(--adm-ink);">{{ $req->toTeacher?->name ?? '-' }}</div>
                            <div style="font-size: 0.78rem; color: var(--adm-text-muted);">{{ $req->toTeacher?->email ?? '' }}</div>
                        </td>
                        <td class="adm-mono" style="color: var(--adm-text-muted); font-size: 0.78rem;">
                            {{ $req->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <form action="{{ route('admin.transfer_requests.approve', $req) }}" method="POST" style="display: inline-block;">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-primary btn-sm">Luluskan</button>
                            </form>
                            <form action="{{ route('admin.transfer_requests.reject', $req) }}" method="POST" style="display: inline-block; margin-left: 4px;">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline btn-sm">Tolak</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

<div class="adm-filter-bar">
    <nav class="adm-tabs" aria-label="Tapis pengguna">
        <a href="{{ route('admin.users', ['search' => $search]) }}" class="adm-tab {{ $role === '' && $status === '' ? 'active' : '' }}" @if($role === '' && $status === '') aria-current="page" @endif>Semua</a>
        <a href="{{ route('admin.users', ['role' => 'teacher', 'status' => 'pending', 'search' => $search]) }}" class="adm-tab {{ $status === 'pending' ? 'active' : '' }}" @if($status === 'pending') aria-current="page" @endif>
            Menunggu ({{ $pendingCount }})
        </a>
        <a href="{{ route('admin.users', ['role' => 'teacher', 'search' => $search]) }}" class="adm-tab {{ $role === 'teacher' && $status === '' ? 'active' : '' }}" @if($role === 'teacher' && $status === '') aria-current="page" @endif>Guru</a>
        <a href="{{ route('admin.users', ['role' => 'parent', 'search' => $search]) }}" class="adm-tab {{ $role === 'parent' ? 'active' : '' }}" @if($role === 'parent') aria-current="page" @endif>Ibu bapa</a>
    </nav>

    <form method="GET" action="{{ route('admin.users') }}" style="display: flex; gap: 8px; flex-wrap: wrap;">
        <input type="hidden" name="role" value="{{ $role }}">
        <input type="hidden" name="status" value="{{ $status }}">
        <input
            type="text"
            name="search"
            value="{{ $search }}"
            class="form-input"
            placeholder="Cari nama atau emel"
            style="width: 220px;"
        >
        <button type="submit" class="btn btn-primary btn-sm">Cari</button>
    </form>
</div>

<div class="adm-card adm-card-flush" tabindex="0" role="region" aria-label="Senarai pengguna dan guru">
    <table class="adm-table">
        <thead>
            <tr>
                <th>Nama &amp; emel</th>
                <th>Peranan</th>
                <th>Status</th>
                <th style="text-align: right;">Murid</th>
                <th>Tarikh daftar</th>
                <th style="text-align: right;">Tindakan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users as $user)
                @php
                    $schoolName = $user->school_name ?? null;
                    $teacherCardPath = $user->teacher_card_path ?? null;
                @endphp
                <tr>
                    <td>
                        <div style="font-weight: 700; color: var(--adm-ink);">{{ $user->name }}</div>
                        <div style="font-size: 0.78rem; color: var(--adm-text-muted);">{{ $user->email }}</div>
                        @if($user->isTeacher() && filled($schoolName))
                            <div class="adm-school-meta">
                                <i class="fa-solid fa-school" aria-hidden="true"></i>
                                <span>{{ $schoolName }}</span>
                            </div>
                        @endif
                    </td>
                    <td style="color: var(--adm-text-secondary);">
                        {{ $user->isTeacher() ? 'Guru' : 'Ibu bapa' }}
                    </td>
                    <td>
                        @if($user->isPending())
                            <span class="adm-pill adm-pill--warn"><span class="adm-dot adm-dot--warn"></span>Menunggu</span>
                        @elseif($user->isRejected())
                            <span class="adm-pill adm-pill--danger"><span class="adm-dot adm-dot--danger"></span>Ditolak</span>
                        @else
                            <span class="adm-pill adm-pill--ok"><span class="adm-dot adm-dot--ok"></span>Diluluskan</span>
                        @endif
                    </td>
                    <td class="adm-mono" style="text-align: right; color: var(--adm-ink);">
                        {{ $user->students_count }}
                    </td>
                    <td class="adm-mono" style="color: var(--adm-text-muted); font-size: 0.78rem;">
                        {{ $user->created_at->format('d/m/Y') }}
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        <div class="adm-row-actions">
                            @if($user->isTeacher() && filled($teacherCardPath))
                                <a
                                    href="{{ route('admin.teachers.card', $user) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="adm-row-action adm-row-action--sky"
                                >Lihat Kad Guru</a>
                            @endif
                            @if(! $user->isApproved())
                                @php
                                    $blockedByQuota = $user->isTeacher() && $teacherQuotaFull;
                                @endphp
                                <form action="{{ route('admin.users.approve', $user) }}" method="POST" style="display: inline;">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="adm-row-action adm-row-action--ok"
                                        @if($blockedByQuota) title="Kuota guru penuh — naikkan had guru terlebih dahulu" @endif
                                    >Luluskan</button>
                                </form>
                            @endif
                            @if($user->isTeacher() && ! $user->isRejected())
                                <form action="{{ route('admin.users.reject', $user) }}" method="POST" onsubmit="return confirm('Tolak atau gantung akaun guru ini?')" style="display: inline;">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="adm-row-action">Tolak</button>
                                </form>
                            @endif
                            <form action="{{ route('admin.users.delete', $user) }}" method="POST" onsubmit="return confirm('Adakah anda pasti mahu memadam pengguna ini?')" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="adm-row-action adm-row-action--danger">Padam</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 2rem; color: var(--adm-text-muted);">
                        Tiada pengguna dijumpai
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top: 20px;">
    {{ $users->links() }}
</div>
@endsection
