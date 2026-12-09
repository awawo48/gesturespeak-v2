@extends('layouts.app', ['title' => 'Daftar Akaun Baru - Sign Cilik'])

@section('content')
@php
    $selectedRole = $teacherQuotaFull ? 'parent' : old('role', 'parent');
    $quotaPct = $maxTeachers > 0 ? min(100, (int) round(($teacherCount / $maxTeachers) * 100)) : 100;
@endphp

<div class="duo-register-split">
    {{-- LEFT COLUMN: DUOLINGO REGISTRATION FORM --}}
    <div class="auth-card duo-card">
        <div class="duo-auth-header">
            <div class="duo-auth-kicker">
                <x-sc-icon name="keluarga-guru" :size="18" />
                <span>Pendaftaran dewasa</span>
            </div>
            <h1 style="font-size: 1.85rem; margin: 0 0 0.35rem;">Daftar akaun baru</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem; margin: 0;">
                Daftar sebagai ibu bapa untuk mencipta profil anak, atau sebagai guru sekolah untuk memantau kelas BIM.
            </p>
        </div>

        <form action="{{ route('register') }}" method="POST" enctype="multipart/form-data">
            @csrf

            {{-- ROLE SELECTOR + LIVE TEACHER QUOTA BAR --}}
            <div class="form-group">
                <span class="form-label" id="role-group-label" style="display: block;">Pilih peranan anda</span>
                <div class="duo-role-grid" role="radiogroup" aria-labelledby="role-group-label">
                    <label class="duo-role-label" for="role-parent">
                        <input
                            type="radio"
                            name="role"
                            value="parent"
                            {{ $selectedRole === 'parent' ? 'checked' : '' }}
                            class="visually-hidden"
                            id="role-parent"
                        >
                        <div class="duo-role-card {{ $selectedRole === 'parent' ? 'is-selected' : '' }}" id="role-box-parent">
                            <x-sc-icon name="ibu-bapa" :size="38" />
                            <div class="duo-role-card__title">Ibu Bapa / Penjaga</div>
                            <span class="duo-role-pill duo-role-pill--ok">Aktif serta-merta</span>
                        </div>
                    </label>

                    <label class="duo-role-label {{ $teacherQuotaFull ? 'is-disabled' : '' }}" for="role-teacher">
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
                            class="duo-role-card {{ $selectedRole === 'teacher' ? 'is-selected' : '' }} {{ $teacherQuotaFull ? 'is-disabled' : '' }}"
                            id="role-box-teacher"
                        >
                            <x-sc-icon name="guru" :size="38" />
                            <div class="duo-role-card__title">Guru Sekolah</div>
                            @if($teacherQuotaFull)
                                <span class="duo-role-pill duo-role-pill--danger">Kuota guru penuh</span>
                            @else
                                <span class="duo-role-pill duo-role-pill--warn">Perlu kelulusan Admin</span>
                            @endif
                        </div>
                    </label>
                </div>

                {{-- LIVE TEACHER QUOTA BAR --}}
                <div class="duo-quota-box {{ $teacherQuotaFull ? 'duo-quota-box--full' : '' }}" aria-live="polite">
                    <div class="duo-quota-head">
                        <span>Kuota Guru Aktif</span>
                        <span class="duo-quota-count">{{ $teacherCount }} / {{ $maxTeachers }}</span>
                    </div>
                    <div
                        class="duo-quota-track"
                        role="progressbar"
                        aria-valuenow="{{ $teacherCount }}"
                        aria-valuemin="0"
                        aria-valuemax="{{ $maxTeachers }}"
                        aria-label="Kuota guru aktif {{ $teacherCount }} daripada {{ $maxTeachers }}"
                    >
                        <div class="duo-quota-fill" style="width: {{ $quotaPct }}%;"></div>
                    </div>
                    <p class="duo-quota-note">
                        @if($teacherQuotaFull)
                            Kuota guru penuh buat masa ini. Pendaftaran Ibu Bapa / Penjaga tetap dibuka seperti biasa.
                        @else
                            Masih terdapat {{ max(0, $maxTeachers - $teacherCount) }} kekosongan slot guru. Permohonan guru akan disemak oleh Admin.
                        @endif
                    </p>
                </div>

                @error('role')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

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

            {{-- CONDITIONAL TEACHER VERIFICATION FIELDS --}}
            <div
                id="teacher-verification-fields"
                class="duo-teacher-panel"
                @if($selectedRole !== 'teacher' || $teacherQuotaFull) hidden @endif
            >
                <div class="duo-teacher-panel__title">
                    <i class="fa-solid fa-id-card-clip" aria-hidden="true"></i>
                    <span>Maklumat Pengesahan Guru Sekolah</span>
                </div>

                <div class="form-group">
                    <label for="school_name" class="form-label">Nama Sekolah</label>
                    <input
                        type="text"
                        id="school_name"
                        name="school_name"
                        class="form-input"
                        value="{{ old('school_name') }}"
                        maxlength="150"
                        placeholder="Contoh: SK Taman Melawati, Kuala Lumpur"
                        autocomplete="organization"
                        enterkeyhint="next"
                    >
                    @error('school_name')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="teacher_card" class="form-label">Bukti Kad Guru / Pengesahan Sekolah</label>
                    <label for="teacher_card" class="duo-upload-zone">
                        <input
                            type="file"
                            id="teacher_card"
                            name="teacher_card"
                            class="duo-upload-input"
                            accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                            aria-describedby="teacher-card-help"
                        >
                        <i class="fa-solid fa-cloud-arrow-up" style="font-size: 1.5rem;" aria-hidden="true"></i>
                        <span class="duo-upload-zone__title">Klik untuk muat naik Kad Guru / Surat Pengesahan</span>
                        <span id="teacher-card-help" class="duo-upload-zone__meta">Format JPG, PNG atau PDF (maks. 5MB)</span>
                        <span id="teacher-card-filename" class="duo-upload-zone__file" hidden></span>
                    </label>
                    @error('teacher_card')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>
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

            <button type="submit" class="btn btn-primary btn-kid btn-block" style="margin-top: 8px;">
                <i class="fa-solid fa-user-check" aria-hidden="true"></i>
                <span>Cipta akaun</span>
            </button>
        </form>

        <div style="text-align: center; margin-top: 1.25rem; font-size: 0.94rem;">
            Sudah ada akaun?
            <a href="{{ route('login') }}" style="color: var(--sky-accent); font-weight: 800;">Log masuk di sini</a>
        </div>
    </div>

    {{-- RIGHT COLUMN: DUOLINGO REGISTRATION GUIDE --}}
    <aside class="auth-showcase duo-card" aria-label="Panduan pendaftaran akaun dewasa">
        <div>
            <h2 style="font-size: 1.45rem; margin: 0 0 0.25rem;">Selepas Akaun Didaftarkan</h2>
            <p style="font-size: 0.94rem; color: var(--text-muted); margin: 0;">
                Aliran pengaktifan akaun mengikut peranan yang dipilih supaya ekosistem kelas kekal selamat.
            </p>
        </div>

        <div class="duo-guide-step">
            <span class="duo-guide-step__num" aria-hidden="true">1</span>
            <div>
                <h3 style="font-size: 1rem; margin: 0 0 0.25rem;">Ibu Bapa / Penjaga — Aktif Serta-Merta</h3>
                <p style="font-size: 0.88rem; color: var(--text-muted); margin: 0;">
                    Terus masuk ke Portal Ibu Bapa, cipta profil anak dengan Kod + PIN 4 digit, dan anak dipautkan kepada guru aktif secara automatik.
                </p>
            </div>
        </div>

        <div class="duo-guide-step">
            <span class="duo-guide-step__num" aria-hidden="true">2</span>
            <div>
                <h3 style="font-size: 1rem; margin: 0 0 0.25rem;">Guru Sekolah — Semakan Pantas Admin</h3>
                <p style="font-size: 0.88rem; color: var(--text-muted); margin: 0;">
                    Admin akan menyemak nama sekolah, bukti kad guru yang dimuat naik, serta kekosongan kuota guru aktif sebelum meluluskan akaun.
                </p>
            </div>
        </div>

        <div class="duo-guide-step">
            <span class="duo-guide-step__num" aria-hidden="true">3</span>
            <div>
                <h3 style="font-size: 1rem; margin: 0 0 0.25rem;">Mula Pantau Kelas &amp; Latihan BIM</h3>
                <p style="font-size: 0.88rem; color: var(--text-muted); margin: 0;">
                    Setelah diluluskan, guru menerima agihan murid seimbang, membina latihan khas kamera AI, dan menghantar nota kemajuan kepada ibu bapa.
                </p>
            </div>
        </div>

        <div class="duo-doc-card">
            <h3>
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                Dokumen Pengesahan Diterima
            </h3>
            <ul class="duo-doc-list">
                <li>Kad Guru / Pas Rasmi Guru Sekolah atau KPM</li>
                <li>Surat pengesahan lantikan atau surat rasmi pentadbir sekolah</li>
                <li>Fail gambar jelas (JPG / PNG) atau dokumen PDF sehingga 5MB</li>
                <li>Dokumen disimpan secara selamat dan hanya diakses oleh Admin untuk pengesahan</li>
            </ul>
        </div>
    </aside>
</div>

@push('scripts')
<script>
    (() => {
        const parentInput = document.getElementById('role-parent');
        const teacherInput = document.getElementById('role-teacher');
        const boxParent = document.getElementById('role-box-parent');
        const boxTeacher = document.getElementById('role-box-teacher');
        const teacherPanel = document.getElementById('teacher-verification-fields');
        const cardInput = document.getElementById('teacher_card');
        const cardFilename = document.getElementById('teacher-card-filename');

        function updateRoleState() {
            const isTeacher = Boolean(teacherInput && teacherInput.checked && !teacherInput.disabled);
            boxParent?.classList.toggle('is-selected', !isTeacher);
            boxTeacher?.classList.toggle('is-selected', isTeacher);
            if (teacherPanel) {
                teacherPanel.hidden = !isTeacher;
            }
        }

        parentInput?.addEventListener('change', updateRoleState);
        teacherInput?.addEventListener('change', updateRoleState);
        updateRoleState();

        cardInput?.addEventListener('change', () => {
            const file = cardInput.files?.[0];
            if (!cardFilename) return;
            if (file) {
                cardFilename.textContent = `Fail dipilih: ${file.name}`;
                cardFilename.hidden = false;
            } else {
                cardFilename.textContent = '';
                cardFilename.hidden = true;
            }
        });
    })();
</script>
@endpush
@endsection
