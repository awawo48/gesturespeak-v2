@extends('layouts.admin', ['title' => 'Pengguna & guru — Sign Cilik'])

@section('content')
@php
    $parentsCount = $totalParentsCount ?? \App\Models\User::where('role', \App\Models\User::ROLE_PARENT)->count();
    $studentsCount = $totalStudentsCount ?? \App\Models\Student::count();
    $quotaPct = $maxTeachers > 0 ? min(100, (int) round(($approvedTeachersCount / $maxTeachers) * 100)) : 0;
    $activeRole = (string) ($role ?? '');
    $activeStatus = (string) ($status ?? '');
@endphp

<div class="adm-page-head">
    <div>
        <div class="adm-eyebrow">Pengurusan akaun</div>
        <h1>Pengguna &amp; guru</h1>
        <p class="adm-page-sub">Semakan kad guru, kelulusan akaun guru baharu serta direktori ibu bapa &amp; guru berdaftar</p>
    </div>
    <a href="{{ route('admin.quota') }}" class="adm-duo-btn-sky-soft">
        Kuota &amp; Pertukaran &rarr;
    </a>
</div>

@if($pendingCount > 0)
    <div class="adm-notice" role="status">
        <div class="adm-notice-main">
            <span class="adm-dot adm-dot--warn" aria-hidden="true"></span>
            <span><strong>{{ $pendingCount }} akaun guru</strong> sedang menunggu semakan kad guru &amp; kelulusan anda</span>
        </div>
        <a href="{{ route('admin.users', ['role' => 'teacher', 'status' => 'pending']) }}" class="btn btn-primary btn-sm">
            Lihat guru menunggu &rarr;
        </a>
    </div>
@endif

{{-- Role Filter Pills + Search Bar --}}
<div class="adm-filter-bar">
    <nav class="adm-filter-pills" aria-label="Tapis peranan pengguna">
        <a href="{{ route('admin.users', ['search' => $search]) }}" class="adm-filter-pill {{ $activeRole === '' && $activeStatus === '' ? 'active' : '' }}" @if($activeRole === '' && $activeStatus === '') aria-current="page" @endif>
            Semua
        </a>
        <a href="{{ route('admin.users', ['role' => 'teacher', 'search' => $search]) }}" class="adm-filter-pill {{ $activeRole === 'teacher' && $activeStatus === '' ? 'active' : '' }}" @if($activeRole === 'teacher' && $activeStatus === '') aria-current="page" @endif>
            Guru
        </a>
        <a href="{{ route('admin.users', ['role' => 'parent', 'search' => $search]) }}" class="adm-filter-pill {{ $activeRole === 'parent' ? 'active' : '' }}" @if($activeRole === 'parent') aria-current="page" @endif>
            Ibu Bapa
        </a>
        <a href="{{ route('admin.users', ['role' => 'teacher', 'status' => 'pending', 'search' => $search]) }}" class="adm-filter-pill {{ $activeStatus === 'pending' ? 'active' : '' }}" @if($activeStatus === 'pending') aria-current="page" @endif>
            <span>Menunggu</span>
            @if($pendingCount > 0)
                <span class="adm-filter-pill-badge">{{ $pendingCount }}</span>
            @endif
        </a>
    </nav>

    <form method="GET" action="{{ route('admin.users') }}" style="display: flex; gap: 8px; flex-wrap: wrap;">
        <input type="hidden" name="role" value="{{ $activeRole }}">
        <input type="hidden" name="status" value="{{ $activeStatus }}">
        <input
            type="text"
            name="search"
            value="{{ $search }}"
            class="form-input"
            placeholder="Cari nama, emel atau sekolah"
            style="width: 240px;"
        >
        <button type="submit" class="btn btn-primary btn-sm">Cari</button>
    </form>
</div>

{{-- Pengguna & Kelulusan Guru Table --}}
<div class="adm-card adm-card-flush" tabindex="0" role="region" aria-label="Pengguna dan kelulusan guru">
    <div class="adm-card-head" style="padding: 16px 20px 12px; margin-bottom: 0; border-bottom: 2px solid var(--adm-hairline);">
        <h2 class="adm-card-title">Pengguna &amp; Kelulusan Guru</h2>
        <span class="adm-mono" style="font-size: 0.82rem; color: var(--adm-text-muted);">{{ $users->total() }} rekod</span>
    </div>

    <table class="adm-table">
        <thead>
            <tr>
                <th>Nama, emel &amp; sekolah</th>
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
                        <div style="font-weight: 800; color: var(--adm-ink);">{{ $user->name }}</div>
                        <div style="font-size: 0.78rem; color: var(--adm-text-muted);">{{ $user->email }}</div>
                        @if($user->isTeacher() && filled($schoolName))
                            <div class="adm-school-meta">
                                <i class="fa-solid fa-school" aria-hidden="true"></i>
                                <span>{{ $schoolName }}</span>
                            </div>
                        @endif
                    </td>
                    <td>
                        <span class="adm-type-tag {{ $user->isTeacher() ? 'adm-type-tag--dynamic' : '' }}">
                            {{ $user->isTeacher() ? 'Guru' : 'Ibu Bapa' }}
                        </span>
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
                    <td class="adm-mono" style="color: var(--adm-text-muted); font-size: 0.82rem;">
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
                                >
                                    <i class="fa-solid fa-id-card" aria-hidden="true"></i>
                                    <span>Lihat Kad Guru</span>
                                </a>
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
