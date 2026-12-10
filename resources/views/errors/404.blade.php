@extends('layouts.app', ['title' => '404 Halaman Tidak Dijumpai - Sign Cilik'])

@section('content')
<section class="duo-center-wrap duo-center-wrap--narrow" aria-labelledby="error-404-title">
    <div class="duo-card duo-status-card">
        <div class="duo-404-halo" aria-hidden="true">
            <img
                src="{{ asset('media/brand/mascot/kiko-pixel-poke.svg') }}"
                alt=""
                width="88"
                height="80"
            >
        </div>

        <span class="duo-pill-sky">RALAT 404</span>

        <div class="duo-404-code" aria-hidden="true">404</div>

        <h1 id="error-404-title" class="duo-status-title">Alamak! Halaman tidak dijumpai</h1>

        <p class="duo-status-desc">
            Maaf, halaman yang anda cari tiada atau telah dipindahkan. Mari kembali ke laluan pembelajaran Sign Cilik bersama Kiko.
        </p>

        <div class="duo-status-actions">
            @if(Auth::guard('student')->check())
                <a href="{{ route('learn.hub') }}" class="duo-btn-green">
                    <x-sc-icon name="abjad-nombor" :size="20" />
                    <span>PUSAT BELAJAR</span>
                </a>
                <a href="{{ route('home') }}" class="duo-btn-white">
                    <span>LAMAN UTAMA</span>
                </a>
            @else
                <a href="{{ route('home') }}" class="duo-btn-green">
                    <span>KEMBALI KE LAMAN UTAMA</span>
                </a>
                <a href="{{ route('student.login') }}" class="duo-btn-white">
                    <x-sc-icon name="kod-pin" :size="18" />
                    <span>MASUK PELAJAR</span>
                </a>
            @endif
        </div>
    </div>
</section>
@endsection
