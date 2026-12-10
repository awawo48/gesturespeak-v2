@extends('layouts.app', ['title' => 'Notifikasi Murid Tidak Aktif - Portal Guru'])

@section('content')
@php
    $leadInactive = $inactiveStudents->first();
@endphp

<div class="sc-parent-page">
    <header class="sc-parent-head">
        <div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <h1 class="sc-parent-head__title">Notifikasi Murid Tidak Aktif</h1>
                <span class="sc-status-tag sc-status-tag--red">&gt; 7 HARI</span>
            </div>
            <p class="sc-parent-head__sub">
                Pantau murid yang tidak log masuk melebihi 7 hari dan hantar peringatan mesra kepada ibu bapa &amp; murid.
            </p>
        </div>

        <div class="sc-parent-head__actions">
            <span class="duo-pill-green">&#9679; Noti Auto 7 Hari: AKTIF</span>
            @if($leadInactive)
                <a href="{{ route('guardian.teacher.results', ['student' => $leadInactive->id]) }}" class="duo-btn-danger">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    <span>HANTAR PERINGATAN ({{ $inactiveStudents->count() }})</span>
                </a>
            @endif
        </div>
    </header>

    {{-- 3 KPI Cards (Figma Guru 06 · 251:30) --}}
    <section class="sc-parent-kpi-3" aria-label="Ringkasan notifikasi kelas">
        <article class="sc-parent-kpi">
            <span class="sc-parent-kpi__icon sc-parent-kpi__icon--orange" style="background: #fef2f2; border-color: #fca5a5; color: #dc2626;" aria-hidden="true">
                <i class="fa-solid fa-bell"></i>
            </span>
            <div>
                <div class="sc-parent-kpi__val" style="color: #b91c1c;">{{ $inactiveStudents->count() }} Murid</div>
                <div class="sc-parent-kpi__lbl">Tidak Aktif &gt; 7 Hari</div>
            </div>
        </article>

        <article class="sc-parent-kpi">
            <span class="sc-parent-kpi__icon sc-parent-kpi__icon--sky" aria-hidden="true">
                <i class="fa-solid fa-paper-plane"></i>
            </span>
            <div>
                <div class="sc-parent-kpi__val">{{ $students->count() }} Jumlah</div>
                <div class="sc-parent-kpi__lbl">Murid Dipantau Kelas</div>
            </div>
        </article>

        <article class="sc-parent-kpi">
            <span class="sc-parent-kpi__icon sc-parent-kpi__icon--green" aria-hidden="true">
                <i class="fa-solid fa-circle-check"></i>
            </span>
            <div>
                <div class="sc-parent-kpi__val" style="color: #15803d;">{{ $activeThisWeek }} Murid</div>
                <div class="sc-parent-kpi__lbl">Aktif Minggu Ini</div>
            </div>
        </article>
    </section>

    <div class="sc-parent-grid-2">
        {{-- LEFT: Senarai Murid Tidak Aktif (> 7 Hari) --}}
        <section class="sc-parent-card" aria-labelledby="senarai-tidak-aktif-heading">
            <div class="sc-parent-card__head">
                <h2 id="senarai-tidak-aktif-heading" class="sc-parent-card__title">Senarai Murid Tidak Aktif (&gt; 7 Hari)</h2>
                <span class="sc-status-tag sc-status-tag--slate">Ambang: &ge; 7 Hari</span>
            </div>

            @forelse($inactiveStudents as $inChild)
                @php
                    $parentObj = $inChild->guardians->first(fn ($g) => $g->role === \App\Models\User::ROLE_PARENT);
                    $pct = (int) ($inChild->summary['overall'] ?? 0);
                @endphp
                <article class="sc-guru-inactive-card">
                    <div class="sc-guru-inactive-card__top">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <x-sc-avatar :student="$inChild" :size="44" />
                            <div>
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <strong style="color: #0f2942; font-size: 0.96rem;">{{ $inChild->name }}</strong>
                                    <span class="sc-status-tag sc-status-tag--slate">{{ $inChild->student_code }}</span>
                                </div>
                                <p class="sc-parent-card__sub">
                                    Aktiviti terakhir: {{ $inChild->last_active ? $inChild->last_active->format('d M Y') : 'Belum pernah berlatih' }} &middot; Penguasaan {{ $pct }}%
                                </p>
                            </div>
                        </div>

                        <span class="sc-status-tag sc-status-tag--red">
                            <i class="fa-regular fa-clock" aria-hidden="true"></i> {{ $inChild->inactive_days }} Hari Tidak Aktif
                        </span>
                    </div>

                    <div class="sc-guru-inactive-card__foot">
                        <span class="sc-parent-card__sub">
                            Ibu Bapa: <strong>{{ $parentObj ? $parentObj->name : 'Belum dipautkan' }}</strong>
                        </span>
                        <a href="{{ route('guardian.teacher.results', ['student' => $inChild->id]) }}" class="duo-btn-sky" style="min-height: 38px; padding: 6px 16px; font-size: 0.82rem;">
                            Hantar Nota
                        </a>
                    </div>
                </article>
            @empty
                <div class="sc-parent-empty-inline">
                    <img src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}" alt="Kiko" width="60" height="56">
                    <h3 style="margin: 0; color: #15803d;">Semua Murid Aktif!</h3>
                    <p class="sc-parent-card__sub">Tiada murid yang tidak aktif melebihi 7 hari dalam kelas anda minggu ini.</p>
                </div>
            @endforelse
        </section>

        {{-- RIGHT: Pratonton Portal Ibu Bapa & Peringatan Murid (Figma Guru 06 · 251:30) --}}
        <div class="sc-parent-col">
            <section class="sc-parent-card">
                <span class="sc-status-tag sc-status-tag--red" style="align-self: flex-start;">PRATONTON &middot; PORTAL IBU BAPA</span>
                <div class="sc-guru-preview-red">
                    <strong>{{ $leadInactive ? $leadInactive->name . ' tidak aktif selama ' . $leadInactive->inactive_days . ' hari' : 'Contoh Peringatan Ibu Bapa' }}</strong>
                    <p>
                        Assalamualaikum, {{ $leadInactive ? $leadInactive->name : 'anak anda' }} belum melengkapkan latihan BIM lebih 7 hari. Luangkan 5 minit bersama hari ini untuk menyambung latihan!
                    </p>
                </div>
            </section>

            <section class="sc-privacy-card">
                <span class="duo-pill-amber" style="margin-bottom: 10px;">
                    <x-sc-icon name="xp-kilat" :size="14" /> PRATONTON &middot; PERINGATAN MURID
                </span>
                <div class="sc-privacy-card__head">
                    <img src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}" alt="Kiko" width="48" height="44">
                    <div>
                        <h3>Kiko rindu anda, {{ $leadInactive ? $leadInactive->name : 'Kawan' }}!</h3>
                        <p>Jom buat 1 latihan pantas 3 minit hari ini untuk kutip +20 Kilat XP bersama Kiko!</p>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
