@extends('layouts.app', ['title' => 'Log Masuk Ibu Bapa & Guru - Sign Cilik'])

@section('content')
<div class="duo-auth-wrap">
    <div class="duo-card duo-auth-card">
        <div class="duo-auth-mascot-head">
            <span class="duo-kiko-badge" aria-hidden="true">
                <img src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}" alt="" width="56" height="52">
            </span>
            <h1 class="duo-auth-title">Log Masuk Akaun</h1>
            <p class="duo-auth-sub">Pantau kemajuan anak, urus kelas dan bina latihan mingguan</p>
        </div>

        {{-- ROLE SWITCH TABS --}}
        <nav class="duo-auth-tabs" aria-label="Pilih portal log masuk">
            <a href="{{ route('student.login') }}" class="duo-auth-tab">
                <x-sc-icon name="kod-pin" :size="18" />
                <span>Murid</span>
            </a>
            <span class="duo-auth-tab is-active" aria-current="page">
                <x-sc-icon name="keluarga-guru" :size="18" />
                <span>Ibu Bapa &amp; Guru</span>
            </span>
        </nav>

        <form action="{{ route('login') }}" method="POST">
            @csrf

            <div class="duo-field">
                <label for="email" class="duo-field__label">Alamat E-mel</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="duo-input"
                    value="{{ old('email') }}"
                    placeholder="nama@contoh.com"
                    inputmode="email"
                    autocomplete="username"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    enterkeyhint="next"
                    required
                    autofocus
                >
                @error('email')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="duo-field">
                <label for="password" class="duo-field__label">Kata Laluan</label>
                <div class="password-wrap">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="duo-input duo-input--password"
                        placeholder="••••••••"
                        autocomplete="current-password"
                        enterkeyhint="done"
                        required
                    >
                    <button
                        type="button"
                        id="toggle-password"
                        class="password-toggle-btn"
                        aria-pressed="false"
                        aria-controls="password"
                    >
                        Tunjuk
                    </button>
                </div>
                @error('password')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="duo-auth-row">
                <label class="duo-check-label">
                    <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit" class="duo-btn-green duo-btn-block">
                LOG MASUK
            </button>
        </form>

        <div class="duo-auth-footer-link">
            Belum mempunyai akaun?
            <a href="{{ route('register') }}">Daftar di sini</a>
        </div>

        <div class="duo-demo-strip">
            <div class="duo-demo-strip__head">
                <span>Akaun Ujian Pantas</span>
                <span>Kata laluan: <code class="pixel-code">password</code></span>
            </div>
            <ul class="duo-demo-strip__list">
                <li><strong>Ibu bapa:</strong> <code>parent@gesturespeak.com</code></li>
                <li><strong>Guru:</strong> <code>teacher@gesturespeak.com</code></li>
                <li><strong>Admin:</strong> <code>admin@gesturespeak.com</code></li>
            </ul>
        </div>

        <div style="text-align: center;">
            <a href="{{ route('home') }}" class="duo-back-link">
                &larr; Kembali ke laman utama
            </a>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (() => {
        const pwd = document.getElementById('password');
        const btn = document.getElementById('toggle-password');
        btn?.addEventListener('click', () => {
            const visible = pwd.type === 'text';
            pwd.type = visible ? 'password' : 'text';
            btn.setAttribute('aria-pressed', String(!visible));
            btn.textContent = visible ? 'Tunjuk' : 'Sorok';
        });
    })();
</script>
@endpush
@endsection
