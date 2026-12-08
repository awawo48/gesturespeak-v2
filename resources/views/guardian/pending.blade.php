@extends('layouts.app', ['title' => 'Menunggu Kelulusan - Sign Cilik'])

@section('content')
<div class="sc-auth-single-wrap">
    <div class="sc-pending-card">
        <div style="display: flex; justify-content: center; margin-bottom: 12px;">
            <x-sc-icon name="guru" :size="56" />
        </div>

        <div style="margin-bottom: 12px;">
            @if($user->isRejected())
                <span class="sc-status-pill sc-status-pill--rejected">Permohonan ditolak</span>
            @else
                <span class="sc-status-pill sc-status-pill--pending">Menunggu kelulusan pentadbir</span>
            @endif
        </div>

        @if($user->isRejected())
            <h1 style="font-family: var(--font-pixel); font-size: 1.65rem; font-weight: 500; color: var(--primary); margin: 0 0 10px;">
                Permohonan akaun guru ditolak
            </h1>
            <p style="color: var(--text-muted); margin: 0 auto 24px; max-width: 48ch;">
                Maaf {{ $user->name }}, permohonan akaun guru anda tidak diluluskan oleh Admin.
                Sila hubungi pentadbir sekolah atau sistem jika anda rasa ini satu kesilapan.
            </p>
        @else
            <h1 style="font-family: var(--font-pixel); font-size: 1.65rem; font-weight: 500; color: var(--primary); margin: 0 0 10px;">
                Akaun guru menunggu kelulusan
            </h1>
            <p style="color: var(--text-muted); margin: 0 auto 20px; max-width: 50ch;">
                Terima kasih {{ $user->name }}. Akaun anda (<strong>{{ $user->email }}</strong>) telah didaftarkan.
                Admin perlu mengesahkan akaun guru sebelum Portal Guru dibuka.
            </p>

            <div class="sc-callout-amber" style="margin-bottom: 24px;">
                <strong>Selepas diluluskan, anda boleh:</strong>
                <ul style="margin: 8px 0 0 18px; display: grid; gap: 4px;">
                    <li>Menerima agihan murid secara automatik dan seimbang, serta memautkan murid dengan Kod Murid</li>
                    <li>Melihat analitik prestasi kelas</li>
                    <li>Menulis ulasan dan menetapkan kerja rumah BIM untuk ibu bapa</li>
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
