@extends('layouts.app', ['title' => 'Log Masuk Murid - Sign Cilik'])

@section('content')
<div class="duo-auth-wrap">
    <div class="duo-card duo-auth-card">
        <div class="duo-auth-mascot-head">
            <span class="duo-kiko-badge" aria-hidden="true">
                <img src="{{ asset('media/brand/mascot/kiko-pixel-celebrate.svg') }}" alt="" width="56" height="52">
            </span>
            <h1 class="duo-auth-title">Log Masuk Murid</h1>
            <p class="duo-auth-sub">Masukkan Kod Pelajar dan PIN 4 digit untuk mula belajar</p>
        </div>

        {{-- ROLE SWITCH TABS --}}
        <nav class="duo-auth-tabs" aria-label="Pilih portal log masuk">
            <span class="duo-auth-tab is-active" aria-current="page">
                <x-sc-icon name="kod-pin" :size="18" />
                <span>Murid</span>
            </span>
            <a href="{{ route('login') }}" class="duo-auth-tab">
                <x-sc-icon name="keluarga-guru" :size="18" />
                <span>Ibu Bapa &amp; Guru</span>
            </a>
        </nav>

        <form action="{{ route('student.login') }}" method="POST">
            @csrf

            <div class="duo-field">
                <label for="student_code" class="duo-field__label">Kod Pelajar</label>
                <div class="input-icon-wrap">
                    <span class="input-leading-icon">
                        <x-sc-icon name="kod-pin" :size="20" />
                    </span>
                    <input
                        type="text"
                        id="student_code"
                        name="student_code"
                        class="duo-input duo-input--with-icon"
                        value="{{ old('student_code') }}"
                        placeholder="Contoh: ADAM-1234"
                        autocomplete="username"
                        autocorrect="off"
                        autocapitalize="characters"
                        spellcheck="false"
                        enterkeyhint="next"
                        required
                        autofocus
                    >
                </div>
                @error('student_code')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="duo-field">
                <div class="duo-field__label-row">
                    <label for="pin" class="duo-field__label">Nombor PIN</label>
                    <div class="duo-topbar__right">
                        <span id="pin-help" class="duo-field__hint">4 digit angka</span>
                        <button type="button" id="toggle-pin" class="pin-toggle-btn" aria-pressed="false" aria-controls="pin">
                            Tunjuk
                        </button>
                    </div>
                </div>

                <div class="pin-field-wrap" id="pin-field-wrap">
                    <input
                        type="password"
                        id="pin"
                        name="pin"
                        maxlength="4"
                        minlength="4"
                        pattern="\d{4}"
                        inputmode="numeric"
                        autocomplete="current-password"
                        enterkeyhint="done"
                        aria-describedby="pin-help"
                        class="pin-native-input"
                        required
                    >
                    <div class="pin-boxes" aria-hidden="true">
                        <div class="pin-box is-active" data-pin-slot="0">|</div>
                        <div class="pin-box" data-pin-slot="1">-</div>
                        <div class="pin-box" data-pin-slot="2">-</div>
                        <div class="pin-box" data-pin-slot="3">-</div>
                    </div>
                </div>
                @error('pin')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="duo-btn-green duo-btn-block">
                <x-sc-icon name="mascot" :size="22" />
                <span>MASUK SEKARANG</span>
            </button>
        </form>

        <div class="duo-demo-strip duo-demo-strip--row">
            <div>
                <div class="duo-field__hint">Akaun demo murid</div>
                <div>
                    <code class="pixel-code">DEMO-1234</code> &bull; PIN <code class="pixel-code">1234</code>
                </div>
            </div>
            <button type="button" id="btn-fill-demo" class="duo-btn-white" style="min-height: 40px; padding: 6px 14px; font-size: 0.82rem;">
                Isi Automatik
            </button>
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
        const codeInput = document.getElementById('student_code');
        const pinInput = document.getElementById('pin');
        const toggleBtn = document.getElementById('toggle-pin');
        const fillBtn = document.getElementById('btn-fill-demo');
        const slots = Array.from(document.querySelectorAll('[data-pin-slot]'));
        let revealPin = false;

        function renderPinSlots() {
            const val = (pinInput?.value || '').replace(/\D/g, '').slice(0, 4);
            if (pinInput && pinInput.value !== val) pinInput.value = val;

            slots.forEach((slot, idx) => {
                const char = val[idx];
                slot.classList.toggle('is-active', idx === Math.min(val.length, 3));
                if (char) {
                    slot.textContent = revealPin ? char : '*';
                } else {
                    slot.textContent = idx === val.length ? '|' : '-';
                }
            });
        }

        pinInput?.addEventListener('input', renderPinSlots);
        pinInput?.addEventListener('focus', renderPinSlots);

        toggleBtn?.addEventListener('click', () => {
            revealPin = !revealPin;
            pinInput.type = revealPin ? 'text' : 'password';
            toggleBtn.setAttribute('aria-pressed', String(revealPin));
            toggleBtn.textContent = revealPin ? 'Sorok' : 'Tunjuk';
            renderPinSlots();
        });

        fillBtn?.addEventListener('click', () => {
            if (codeInput) codeInput.value = 'DEMO-1234';
            if (pinInput) {
                pinInput.value = '1234';
                renderPinSlots();
                pinInput.focus();
            }
        });

        renderPinSlots();
    })();
</script>
@endpush
@endsection
