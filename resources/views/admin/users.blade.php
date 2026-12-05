@extends('layouts.admin', ['title' => 'Pengguna & guru — Sign Cilik'])

@section('content')
<div class="adm-page-head">
    <div>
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

{{-- Teacher Quota & Balanced Student Distribution Panel --}}
<div class="adm-card" style="margin-bottom: 20px;">
    <div class="adm-card-head" style="margin-bottom: 12px;">
        <div>
            <h2 class="adm-card-title">Had guru &amp; agihan murid seimbang</h2>
            <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-top: 2px;">
                Hanya ibu bapa mencipta akaun murid. Setiap murid dipautkan secara automatik dan diseimbangkan merentas semua guru aktif.
            </div>
        </div>
        <span class="adm-status">
            <span class="adm-dot {{ $teacherQuotaFull ? 'adm-dot--warn' : 'adm-dot--ok' }}"></span>
            <span class="adm-mono" style="color: var(--adm-ink);">{{ $approvedTeachersCount }}/{{ $maxTeachers }}</span>
            <span>guru aktif{{ $teacherQuotaFull ? ' (kuota penuh)' : '' }}</span>
        </span>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; align-items: start;">
        {{-- Teacher Limit Form --}}
        <form action="{{ route('admin.settings.teacher_limit') }}" method="POST" style="display: flex; align-items: flex-end; gap: 8px; flex-wrap: wrap; padding: 12px; background: var(--adm-canvas); border: 1px solid var(--adm-hairline); border-radius: 4px;">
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
        <div style="padding: 12px; background: var(--adm-canvas); border: 1px solid var(--adm-hairline); border-radius: 4px;">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 8px;">
                <span style="font-size: 0.8125rem; font-weight: 600; color: var(--adm-ink);">Agihan murid semasa</span>
                <form action="{{ route('admin.teachers.rebalance') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm" {{ $teacherDistribution->isEmpty() ? 'disabled' : '' }}>
                        Seimbangkan murid
                    </button>
                </form>
            </div>

            @if($teacherDistribution->isEmpty())
                <div style="font-size: 0.8rem; color: var(--adm-text-muted);">
                    Tiada guru aktif buat masa ini.
                </div>
            @else
                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    @foreach($teacherDistribution as $t)
                        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; background: var(--adm-surface); border: 1px solid var(--adm-hairline-strong); border-radius: 4px; font-size: 0.8rem; color: var(--adm-ink);">
                            <span>{{ $t->name }}</span>
                            <strong class="adm-mono" style="color: var(--adm-accent);">{{ $t->students_count }}</strong>
                        </span>
                    @endforeach
                </div>
            @endif

            @if($unassignedStudentsCount > 0)
                <div style="font-size: 0.78rem; color: var(--adm-warn); margin-top: 8px;">
                    {{ $unassignedStudentsCount }} murid belum mempunyai guru aktif.
                </div>
            @endif
        </div>
    </div>
</div>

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
                <tr>
                    <td>
                        <div style="font-weight: 500; color: var(--adm-ink);">{{ $user->name }}</div>
                        <div style="font-size: 0.78rem; color: var(--adm-text-muted);">{{ $user->email }}</div>
                    </td>
                    <td style="color: var(--adm-text-secondary);">
                        {{ $user->isTeacher() ? 'Guru' : 'Ibu bapa' }}
                    </td>
                    <td>
                        @if($user->isPending())
                            <span class="adm-status"><span class="adm-dot adm-dot--warn"></span>Menunggu</span>
                        @elseif($user->isRejected())
                            <span class="adm-status"><span class="adm-dot adm-dot--danger"></span>Ditolak</span>
                        @else
                            <span class="adm-status"><span class="adm-dot adm-dot--ok"></span>Diluluskan</span>
                        @endif
                    </td>
                    <td class="adm-mono" style="text-align: right; color: var(--adm-ink);">
                        {{ $user->students_count }}
                    </td>
                    <td class="adm-mono" style="color: var(--adm-text-muted); font-size: 0.78rem;">
                        {{ $user->created_at->format('d/m/Y') }}
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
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
