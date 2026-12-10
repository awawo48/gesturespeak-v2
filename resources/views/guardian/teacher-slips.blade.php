@extends('layouts.app', ['title' => 'Slip Kod Log Masuk Murid - Portal Guru'])

@section('content')
<div class="sc-parent-page">
    <header class="sc-parent-head">
        <div>
            <h1 class="sc-parent-head__title">Slip Kod Log Masuk Murid</h1>
            <p class="sc-parent-head__sub">Gunting mengikut garisan putus-putus untuk edaran kelas.</p>
        </div>

        <button type="button" onclick="window.print()" class="duo-btn-green no-print">
            <i class="fa-solid fa-print" aria-hidden="true"></i>
            <span>Cetak Semua Slip</span>
        </button>
    </header>

    <div class="sc-parent-grid-2">
        {{-- LEFT: 2-Column Dashed Printable Login Slips Grid (Figma Guru 05 · 220:811) --}}
        <div class="sc-parent-col">
            @if($students->isEmpty())
                <section class="sc-parent-card sc-parent-empty-inline">
                    <h2>Tiada Murid untuk Dicetak</h2>
                    <p class="sc-parent-card__sub">Slip kod akan muncul secara automatik sebaik murid dipautkan ke kelas anda.</p>
                </section>
            @else
                <div class="sc-slip-grid">
                    @foreach($students as $st)
                        <article class="sc-login-slip">
                            <div class="sc-login-slip__top">
                                <span class="sc-login-slip__brand">Sign Cilik</span>
                                <span class="sc-status-tag sc-status-tag--green">{{ $user->school_name ?: 'KELAS BIM' }}</span>
                            </div>

                            <div class="sc-login-slip__who">
                                <x-sc-avatar :student="$st" :size="44" />
                                <div>
                                    <strong>{{ $st->name }}</strong>
                                    <span>Kad Log Masuk Murid</span>
                                </div>
                            </div>

                            <div class="sc-login-slip__code-box">
                                <small>KOD MURID</small>
                                <div>{{ $st->student_code }}</div>
                            </div>

                            <div class="sc-login-slip__foot">
                                <span class="duo-pill-sky">PIN: 4 digit (dari ibu bapa)</span>
                                <span><i class="fa-solid fa-scissors" aria-hidden="true"></i> Gunting di sini</span>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="sc-slip-summary-bar no-print">
                    <span>{{ $students->count() }} slip kod murid sedia dicetak &middot; Susunan A4</span>
                    <button type="button" onclick="window.print()" class="sc-text-link" style="background: none; border: 0; cursor: pointer;">
                        Cetak / Simpan PDF &rarr;
                    </button>
                </div>
            @endif
        </div>

        {{-- RIGHT: Compact Teacher Summary Card (Figma Guru 05 · 220:811) --}}
        <aside class="sc-parent-col no-print">
            <section class="sc-parent-card sc-parent-id-card">
                <span class="sc-parent-id-card__badge" style="background: #dcfce7; border-color: #86efac; color: #15803d;">
                    <i class="fa-solid fa-user-graduate" aria-hidden="true"></i>
                </span>
                <h2 class="sc-parent-id-card__name">{{ $user->name }}</h2>
                <span class="duo-pill-green">GURU BIM &middot; {{ $user->school_name ?: 'SEKOLAH' }}</span>

                <div class="sc-family-rows" style="width: 100%; text-align: left;">
                    <div class="sc-family-row">
                        <span>E-mel Sekolah</span>
                        <strong>{{ $user->email }}</strong>
                    </div>
                    <div class="sc-family-row">
                        <span>Kelas Diselia</span>
                        <strong>{{ $students->count() }} Murid</strong>
                    </div>
                    <div class="sc-family-row">
                        <span>Mod Agihan Murid</span>
                        <strong class="sc-family-row__green">Auto-Seimbang</strong>
                    </div>
                </div>

                <div class="sc-parent-id-card__stats">
                    <div class="sc-parent-id-card__stat">
                        <strong>{{ $exerciseCount }}</strong>
                        <span>Tugasan Dicipta</span>
                    </div>
                    <div class="sc-parent-id-card__stat sc-parent-id-card__stat--amber">
                        <strong>{{ $avgScore }}%</strong>
                        <span>Purata Kelas</span>
                    </div>
                </div>

                <a href="{{ route('guardian.teacher.profile') }}" class="duo-btn-white duo-btn-block">Kemaskini Profil</a>
            </section>
        </aside>
    </div>
</div>
@endsection
