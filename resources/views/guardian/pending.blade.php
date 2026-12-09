@extends('layouts.app', ['title' => 'Menunggu Kelulusan - Sign Cilik'])

@section('content')
<div class="sc-auth-single-wrap" style="max-width: 640px;">
    <div class="sc-pending-card duo-card">
        <div style="display: flex; justify-content: center; margin-bottom: 12px;">
            <x-sc-icon name="guru" :size="56" />
        </div>

        <div style="margin-bottom: 12px;">
            @if($user->isRejected())
                <span class="duo-role-pill duo-role-pill--danger">Permohonan ditolak</span>
            @else
                <span class="duo-role-pill duo-role-pill--warn">Menunggu kelulusan Admin</span>
            @endif
        </div>

        @if($user->isRejected())
            <h1 style="font-family: var(--font-pixel); font-size: 1.7rem; font-weight: 500; color: var(--primary); margin: 0 0 10px;">
                Permohonan akaun guru ditolak
            </h1>
            <p style="color: var(--text-muted); margin: 0 auto 24px; max-width: 50ch;">
                Maaf {{ $user->name }}, permohonan akaun guru anda tidak diluluskan oleh Admin selepas semakan maklumat sekolah, dokumen pengesahan, atau kuota guru aktif.
                Sila hubungi pentadbir sekolah atau sistem jika anda rasa ini satu kesilapan.
            </p>
        @else
            <h1 style="font-family: var(--font-pixel); font-size: 1.7rem; font-weight: 500; color: var(--primary); margin: 0 0 10px;">
                Akaun guru sedang disemak Admin
            </h1>
            <p style="color: var(--text-muted); margin: 0 auto 18px; max-width: 52ch;">
                Terima kasih {{ $user->name }}. Akaun anda (<strong>{{ $user->email }}</strong>) telah berjaya didaftarkan.
                Admin sedang menyemak <strong>nama sekolah</strong>, <strong>bukti kad guru</strong>, dan <strong>kuota guru aktif</strong> sebelum membuka Portal Guru anda.
            </p>

            {{-- 3-STEP PROGRESS STRIP --}}
            <div class="duo-pending-steps" aria-label="Status permohonan guru">
                <div class="duo-pending-step duo-pending-step--done">
                    <span class="duo-pending-step__label">1. Akaun Dicipta</span>
                    <span>Maklumat dihantar</span>
                </div>
                <div class="duo-pending-step duo-pending-step--active">
                    <span class="duo-pending-step__label">2. Semakan Admin</span>
                    <span>Sekolah, kad &amp; kuota</span>
                </div>
                <div class="duo-pending-step">
                    <span class="duo-pending-step__label">3. Portal Dibuka</span>
                    <span>Mula pantau kelas</span>
                </div>
            </div>

            {{-- SUBMITTED VERIFICATION SUMMARY --}}
            <div class="duo-review-summary">
                <div class="duo-review-summary__title">
                    <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                    Butiran sedang disemak oleh Admin
                </div>
                <ul class="duo-review-list">
                    <li>
                        <span>Nama Sekolah</span>
                        <strong>{{ $user->school_name ?: 'Belum dinyatakan' }}</strong>
                    </li>
                    <li>
                        <span>Bukti Kad Guru / Pengesahan</span>
                        @if($user->teacher_card_path)
                            <span class="duo-role-pill duo-role-pill--ok">Dimuat naik</span>
                        @else
                            <span class="duo-role-pill duo-role-pill--warn">Tiada lampiran</span>
                        @endif
                    </li>
                    <li>
                        <span>Semakan Kuota Guru Aktif</span>
                        <span class="duo-role-pill duo-role-pill--warn">Dalam giliran Admin</span>
                    </li>
                </ul>
            </div>

            <div class="duo-doc-card" style="text-align: left; margin-bottom: 24px;">
                <h3>Selepas diluluskan, anda boleh:</h3>
                <ul class="duo-doc-list">
                    <li>Menerima agihan murid secara automatik dan seimbang, serta memohon pautan Kod Murid</li>
                    <li>Melihat analitik prestasi kelas dan kemajuan modul BIM murid</li>
                    <li>Menulis ulasan kemajuan dan menetapkan latihan kamera AI untuk ibu bapa</li>
                </ul>
            </div>

            <div style="margin-bottom: 12px;">
                <a href="{{ route('guardian.pending') }}" class="btn btn-primary">
                    <i class="fa-solid fa-rotate" aria-hidden="true"></i> Semak status semula
                </a>
            </div>
        @endif

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Log keluar
            </button>
        </form>
    </div>
</div>
@endsection
