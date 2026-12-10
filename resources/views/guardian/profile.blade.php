@extends('layouts.app', ['title' => 'Profil & Tetapan - Portal Ibu Bapa'])

@include('guardian.partials.parent-sidebar-alert')

@section('content')
@php
    $initials = collect(preg_split('/\s+/', trim((string) $user->name)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
        ->implode('') ?: 'IB';
@endphp

<div class="sc-parent-page">
    <header class="sc-parent-head">
        <div>
            <h1 class="sc-parent-head__title">Profil &amp; Tetapan</h1>
            <p class="sc-parent-head__sub">Urus maklumat penjaga, peringatan latihan harian dan keselamatan kata laluan</p>
        </div>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="sc-btn-logout-soft">Log Keluar</button>
        </form>
    </header>

    <div class="sc-parent-grid-2">
        {{-- LEFT: Maklumat Penjaga + Peringatan Harian + Kata Laluan (Figma Ibu Bapa 05 · 218:344) --}}
        <form action="{{ route('guardian.profile.update') }}" method="POST" class="sc-parent-col">
            @csrf
            @method('PATCH')

            <section class="sc-parent-card" aria-labelledby="guardian-info-heading">
                <h2 id="guardian-info-heading" class="sc-parent-card__title">Maklumat Penjaga</h2>

                <div class="sc-form-grid-2">
                    <div>
                        <label for="guardian_name" class="sc-field-lbl">Nama Penuh</label>
                        <input id="guardian_name" type="text" name="name" value="{{ old('name', $user->name) }}" class="sc-field-input" required>
                        @error('name') <p class="sc-field-err">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="guardian_email" class="sc-field-lbl">Alamat E-mel</label>
                        <input id="guardian_email" type="email" name="email" value="{{ old('email', $user->email) }}" class="sc-field-input" required>
                        @error('email') <p class="sc-field-err">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="sc-form-grid-2">
                    <div>
                        <label for="guardian_lang" class="sc-field-lbl">Bahasa Paparan</label>
                        <input id="guardian_lang" type="text" value="Bahasa Melayu (MY)" class="sc-field-input" readonly>
                    </div>
                    <div>
                        <span class="sc-field-lbl">Peranan Akaun</span>
                        <div class="sc-field-readonly">Ibu Bapa / Penjaga Disahkan</div>
                    </div>
                </div>
            </section>

            <section class="sc-parent-card" aria-labelledby="reminders-heading">
                <h2 id="reminders-heading" class="sc-parent-card__title">Peringatan Harian</h2>

                <div class="sc-toggle-list">
                    <label class="sc-toggle-row">
                        <div>
                            <strong>Peringatan Latihan 8:00 Malam</strong>
                            <span>Notifikasi lembut jika anak belum lengkapkan sasaran harian</span>
                        </div>
                        <input type="checkbox" checked class="sc-toggle-input">
                    </label>

                    <label class="sc-toggle-row">
                        <div>
                            <strong>Ringkasan Kemajuan Mingguan (Ahad)</strong>
                            <span>Laporan XP, ketepatan AI dan unit baharu terus ke e-mel anda</span>
                        </div>
                        <input type="checkbox" checked class="sc-toggle-input">
                    </label>

                    <label class="sc-toggle-row">
                        <div>
                            <strong>Makluman Pesanan Cikgu Kelas</strong>
                            <span>Pemberitahuan segera apabila guru meninggalkan nota latihan</span>
                        </div>
                        <input type="checkbox" checked class="sc-toggle-input">
                    </label>
                </div>
            </section>

            <section class="sc-parent-card" aria-labelledby="password-heading">
                <h2 id="password-heading" class="sc-parent-card__title">Kata Laluan</h2>

                <div class="sc-form-grid-2">
                    <div>
                        <label for="current_password" class="sc-field-lbl">Kata Laluan Semasa</label>
                        <input id="current_password" type="password" name="current_password" placeholder="Masukkan kata laluan semasa" class="sc-field-input">
                        @error('current_password') <p class="sc-field-err">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="new_password" class="sc-field-lbl">Kata Laluan Baharu</label>
                        <input id="new_password" type="password" name="new_password" placeholder="Masukkan kata laluan baharu" class="sc-field-input">
                        @error('new_password') <p class="sc-field-err">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="sc-field-hint">Gunakan sekurang-kurangnya 8 aksara dengan gabungan huruf dan nombor (kosongkan jika tidak mahu tukar).</p>
            </section>

            <div class="sc-profile-save-bar">
                <button type="submit" class="duo-btn-green">SIMPAN PERUBAHAN</button>
                <a href="{{ route('guardian.dashboard') }}" class="duo-btn-white">Batal</a>
            </div>
        </form>

        {{-- RIGHT: Parent Summary + Linked Children + Privasi & Sokongan (Figma Ibu Bapa 05 · 218:344) --}}
        <div class="sc-parent-col">
            <section class="sc-parent-card sc-parent-id-card">
                <span class="sc-parent-id-card__badge">{{ $initials }}</span>
                <h2 class="sc-parent-id-card__name">{{ $user->name }}</h2>
                <span class="duo-pill-green">IBU BAPA DISAHKAN</span>

                <div class="sc-parent-id-card__stats">
                    <div class="sc-parent-id-card__stat">
                        <strong>{{ $children->count() }} Anak</strong>
                        <span>Dipautkan</span>
                    </div>
                    <div class="sc-parent-id-card__stat sc-parent-id-card__stat--amber">
                        <strong><x-sc-icon name="xp-kilat" :size="15" /> {{ $totalFamilyXp }} XP</strong>
                        <span>XP Keluarga</span>
                    </div>
                </div>

                <p class="sc-parent-id-card__since">Ahli sejak {{ $user->created_at?->format('M Y') ?? now()->format('M Y') }}</p>
            </section>

            <section class="sc-parent-card">
                <div class="sc-parent-card__head">
                    <h2 class="sc-parent-card__title">Anak-anak Dipautkan</h2>
                    <a href="{{ route('guardian.children.index') }}" class="sc-text-link">Urus</a>
                </div>

                <div class="sc-linked-kids-mini">
                    @forelse($children as $child)
                        <a href="{{ route('guardian.reports', ['child' => $child->id]) }}" class="sc-linked-kids-mini__row">
                            <x-sc-avatar :student="$child" :size="36" />
                            <div>
                                <strong>{{ $child->name }}</strong>
                                <span>{{ $child->student_code }}</span>
                            </div>
                            <span class="sc-status-tag sc-status-tag--{{ $child->is_inactive ? 'red' : 'green' }}">
                                {{ $child->is_inactive ? $child->inactive_days . 'h' : 'Aktif' }}
                            </span>
                        </a>
                    @empty
                        <p class="sc-parent-card__sub">Belum ada anak dipautkan.</p>
                    @endforelse
                </div>
            </section>

            <section class="sc-privacy-card">
                <div class="sc-privacy-card__head">
                    <img src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}" alt="Kiko" width="42" height="38">
                    <div>
                        <h3>Privasi &amp; Sokongan</h3>
                        <p>Data pembelajaran anak disulitkan (PDPA 2010) dan hanya dikongsi bersama guru berdaftar.</p>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
