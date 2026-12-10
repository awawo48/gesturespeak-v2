@extends('layouts.app', ['title' => 'Menunggu Kelulusan Guru - Sign Cilik'])

@section('content')
<div class="duo-center-wrap">
    <div class="duo-card duo-status-card">
        <div class="duo-auth-mascot-head" style="margin-bottom: 12px;">
            <span class="duo-kiko-badge" aria-hidden="true">
                <img
                    src="{{ asset($user->isRejected() ? 'media/brand/mascot/kiko-pixel-poke.svg' : 'media/brand/mascot/kiko-pixel-thinking.svg') }}"
                    alt=""
                    width="56"
                    height="52"
                >
            </span>

            @if($user->isRejected())
                <span class="duo-pill-red">PERMOHONAN DITOLAK</span>
            @else
                <span class="duo-pill-amber">MENUNGGU KELULUSAN ADMIN</span>
            @endif
        </div>

        @if($user->isRejected())
            <h1 class="duo-status-title">Permohonan Akaun Guru Ditolak</h1>
            <p class="duo-status-desc">
                Maaf {{ $user->name }}, permohonan akaun guru anda tidak diluluskan oleh Admin selepas semakan maklumat sekolah, dokumen pengesahan atau kuota guru aktif.
                Sila hubungi pentadbir sekolah atau sistem jika anda rasa ini satu kesilapan.
            </p>
        @else
            <h1 class="duo-status-title">Akaun Guru Sedang Disemak Admin</h1>
            <p class="duo-status-desc">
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
                    <span>Butiran sedang disemak oleh Admin</span>
                </div>
                <ul class="duo-review-list">
                    <li>
                        <span>Nama Sekolah</span>
                        <strong>{{ $user->school_name ?: 'Belum dinyatakan' }}</strong>
                    </li>
                    <li>
                        <span>Bukti Kad Guru / Pengesahan</span>
                        @if($user->teacher_card_path)
                            <span class="duo-pill-green">Dimuat naik</span>
                        @else
                            <span class="duo-pill-amber">Tiada lampiran</span>
                        @endif
                    </li>
                    <li>
                        <span>Semakan Kuota Guru Aktif</span>
                        <span class="duo-pill-amber">Dalam giliran Admin</span>
                    </li>
                </ul>
            </div>

            <div class="duo-doc-card" style="text-align: left;">
                <h3>Selepas diluluskan, anda boleh:</h3>
                <ul class="duo-doc-list">
                    <li>Menerima agihan murid secara automatik dan seimbang, serta memohon pautan Kod Murid</li>
                    <li>Melihat analitik prestasi kelas dan kemajuan modul BIM murid</li>
                    <li>Menulis ulasan kemajuan dan menetapkan latihan kamera AI untuk ibu bapa</li>
                </ul>
            </div>
        @endif

        <div class="duo-status-actions">
            @unless($user->isRejected())
                <a href="{{ route('guardian.pending') }}" class="duo-btn-green">
                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                    <span>SEMAK STATUS SEMULA</span>
                </a>
            @endunless

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="duo-btn-white">
                    <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                    <span>LOG KELUAR</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
