@extends('layouts.app', ['title' => 'Daftar Akaun Baru - Sign Cilik'])

@section('content')
<div class="sc-auth-single-wrap">
    <div class="sc-auth-single-card">

        <div style="text-align: center; margin-bottom: 1.5rem;">
            <div style="display: flex; justify-content: center; margin-bottom: 0.75rem;">
                <x-sc-icon name="keluarga-guru" :size="56" />
            </div>
            <h1 style="font-size: 1.75rem; margin: 0 0 0.35rem;">Daftar akaun dewasa</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem; margin: 0;">
                Daftar sebagai ibu bapa untuk mendaftar anak, atau sebagai guru untuk memantau kelas
            </p>
        </div>

        <form action="{{ route('register') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="name" class="form-label">Nama penuh</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-input"
                    value="{{ old('name') }}"
                    placeholder="Contoh: Puan Siti / Cikgu Tan"
                    autocomplete="name"
                    enterkeyhint="next"
                    required
                    autofocus
                >
                @error('name')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Alamat emel</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-input"
                    value="{{ old('email') }}"
                    placeholder="nama@contoh.com"
                    inputmode="email"
                    autocomplete="email"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    enterkeyhint="next"
                    required
                >
                @error('email')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            {{-- ROLE SELECTOR --}}
            @php
                $selectedRole = $teacherQuotaFull ? 'parent' : old('role', 'parent');
            @endphp
            <div class="form-group">
                <span class="form-label" id="role-group-label" style="display: block;">Peranan anda</span>
                <div class="sc-role-grid" role="radiogroup" aria-labelledby="role-group-label">
                    <label style="cursor: pointer;">
                        <input type="radio" name="role" value="parent" {{ $selectedRole === 'parent' ? 'checked' : '' }} class="visually-hidden" id="role-parent">
                        <div class="sc-role-option" id="role-box-parent">
                            <x-sc-icon name="ibu-bapa" :size="36" />
                            <div class="sc-role-option__title">Ibu Bapa / Penjaga</div>
                            <div class="sc-role-option__meta sc-role-option__meta--ok">Aktif serta-merta</div>
                        </div>
                    </label>

                    <label style="cursor: {{ $teacherQuotaFull ? 'not-allowed' : 'pointer' }};">
                        <input
                            type="radio"
                            name="role"
                            value="teacher"
                            {{ $selectedRole === 'teacher' ? 'checked' : '' }}
                            {{ $teacherQuotaFull ? 'disabled' : '' }}
                            class="visually-hidden"
                            id="role-teacher"
                        >
                        <div
                            class="sc-role-option {{ $teacherQuotaFull ? 'is-disabled' : '' }}"
                            id="role-box-teacher"
                        >
                            <x-sc-icon name="guru" :size="36" />
                            <div class="sc-role-option__title">Guru Sekolah</div>
                            @if($teacherQuotaFull)
                                <div class="sc-role-option__meta sc-role-option__meta--danger">
                                    Kuota guru penuh (<span class="sc-num-pixel">{{ $teacherCount }}/{{ $maxTeachers }}</span>)
                                </div>
                            @else
                                <div class="sc-role-option__meta sc-role-option__meta--warn">
                                    Perlu kelulusan Admin (<span class="sc-num-pixel">{{ $teacherCount }}/{{ $maxTeachers }}</span>)
                                </div>
                            @endif
                        </div>
                    </label>
                </div>
                @if($teacherQuotaFull)
                    <p style="font-size: 0.84rem; color: var(--text-muted); margin-top: 8px; margin-bottom: 0;">
                        Had maksimum bilangan guru dalam sistem telah dipenuhi buat masa ini. Pendaftaran Ibu Bapa dibuka seperti biasa.
                    </p>
                @endif
                @error('role')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata laluan</label>
                <p id="register-password-help" class="sc-form-hint">Minimum 8 aksara</p>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-input"
                    placeholder="••••••••"
                    autocomplete="new-password"
                    enterkeyhint="next"
                    aria-describedby="register-password-help"
                    required
                >
                @error('password')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation" class="form-label">Sahkan kata laluan</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    class="form-input"
                    placeholder="••••••••"
                    autocomplete="new-password"
                    enterkeyhint="done"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top: 8px;">
                <i class="fa-solid fa-user-check" aria-hidden="true"></i> Cipta akaun
            </button>
        </form>

        <div style="text-align: center; margin-top: 1.25rem; font-size: 0.94rem;">
            Sudah ada akaun?
            <a href="{{ route('login') }}" style="color: var(--secondary-text); font-weight: 700;">Log masuk di sini</a>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (() => {
        const parentInput = document.getElementById('role-parent');
        const teacherInput = document.getElementById('role-teacher');
        const boxParent = document.getElementById('role-box-parent');
        const boxTeacher = document.getElementById('role-box-teacher');

        function updateRoleBoxes() {
            const isParent = parentInput.checked || teacherInput.disabled;
            boxParent.classList.toggle('is-selected', isParent);
            boxTeacher.classList.toggle('is-selected', !isParent);
        }

        parentInput?.addEventListener('change', updateRoleBoxes);
        teacherInput?.addEventListener('change', updateRoleBoxes);
        updateRoleBoxes();
    })();
</script>
@endpush
@endsection
