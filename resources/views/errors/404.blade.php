@extends('layouts.app', ['title' => '404 Halaman Tidak Dijumpai - Sign Cilik'])

@section('content')
<section class="error-page-wrap" aria-labelledby="error-404-title">
    <div class="error-card">
        <div class="error-kiko-stage" aria-hidden="true">
            <img
                src="{{ asset('media/brand/mascot/kiko-pixel-poke.svg') }}"
                alt=""
                width="84"
                height="77"
                class="error-kiko-img"
            >
        </div>

        <div class="error-code-pill">
            <x-sc-icon name="soalan" :size="18" />
            <span>Ralat 404</span>
        </div>

        <h1 id="error-404-title" class="error-title">Halaman tidak dijumpai</h1>

        <p class="error-desc">
            Maaf, halaman yang anda cari tiada atau telah dipindahkan. Mari kembali ke dunia pembelajaran Sign Cilik.
        </p>

        <div class="error-actions">
            @if(Auth::guard('student')->check())
                <a href="{{ route('learn.hub') }}" class="btn btn-accent">
                    <x-sc-icon name="abjad-nombor" :size="20" />
                    <span>Pusat Belajar &rarr;</span>
                </a>
                <a href="{{ route('home') }}" class="btn btn-outline">
                    <span>Laman Utama</span>
                </a>
            @else
                <a href="{{ route('home') }}" class="btn btn-primary">
                    <span>Kembali ke Laman Utama &rarr;</span>
                </a>
                <a href="{{ route('student.login') }}" class="btn btn-soft">
                    <x-sc-icon name="kod-pin" :size="18" />
                    <span>Masuk Pelajar</span>
                </a>
            @endif
        </div>
    </div>
</section>
@endsection
