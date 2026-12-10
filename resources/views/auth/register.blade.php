@extends('layouts.app', ['title' => 'Daftar Akaun Baharu - Sign Cilik'])

@section('content')
@php
    $selectedRole = $teacherQuotaFull ? 'parent' : old('role', 'parent');
    $quotaPct = $maxTeachers > 0 ? min(100, (int) round(($teacherCount / $maxTeachers) * 100)) : 100;
@endphp

<div class="duo-reg-grid">
    {{-- LEFT COLUMN (680px): DUOLINGO REGISTRATION FORM --}}
    <div class="duo-card duo-reg-card">
        <div class="duo-reg-head">
            <span class="duo-pill-sky">PENDAFTARAN AKAUN</span>
            <h1 class="duo-auth-title">Daftar Akaun Baharu</h1>
            <p class="duo-auth-sub">
                Daftar sebagai ibu bapa untuk mencipta profil anak, atau sebagai guru sekolah untuk memantau kelas BIM.
            </p>
        </div>

        <form action="{{ route('register') }}" method="POST" enctype="multipart/form-data">
            @csrf

            {{-- SIDE-BY-SIDE 3D ROLE CARDS + LIVE TEACHER QUOTA BAR --}}
            <div class="duo-field">
                <span class="duo-field__label" id="role-group-label">Pilih Peranan Anda</span>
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
                            <span class="duo-pill-green">Aktif serta-merta</span>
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
                                <span class="duo-pill-red">Kuota guru penuh</span>
                            @else
                                <span class="duo-pill-amber">Perlu kelulusan Admin ({{ $teacherCount }}/{{ $maxTeachers }})</span>
                            @endif
                        </div>
                    </label>
                </div>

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
                            Masih terdapat {{ max(0, $maxTeachers - $teacherCount) }} kekosongan slot guru. Permohonan guru disemak oleh Admin.
                        @endif
                    </p>
                </div>

                @error('role')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="duo-field">
                <label for="name" class="duo-field__label">Nama Penuh</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    class="duo-input"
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

            {{-- CONDITIONAL TEACHER VERIFICATION PANEL --}}
            <div
                id="teacher-verification-fields"
                class="duo-teacher-panel"
                @if($selectedRole !== 'teacher' || $teacherQuotaFull) hidden @endif
            >
                <div class="duo-teacher-panel__title">
                    <i class="fa-solid fa-id-card-clip" aria-hidden="true"></i>
                    <span>Maklumat Pengesahan Guru Sekolah</span>
                </div>

                <div class="duo-field">
                    <label for="school_name" class="duo-field__label">Nama Sekolah</label>
                    <input
                        type="text"
                        id="school_name"
                        name="school_name"
                        class="duo-input"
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

                <div class="duo-field" style="margin-bottom: 0;">
                    <label for="teacher_card" class="duo-field__label">Bukti Kad Guru / Pengesahan Sekolah</label>
                    <label for="teacher_card" class="duo-upload-zone">
                        <input
                            type="file"
                            id="teacher_card"
                            name="teacher_card"
                            class="duo-upload-input"
                            accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                            aria-describedby="teacher-card-help"
                        >
                        <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true" style="font-size: 1.5rem;"></i>
                        <span class="duo-upload-zone__title">Klik untuk muat naik Kad Guru / Surat Pengesahan</span>
                        <span id="teacher-card-help" class="duo-upload-zone__meta">Format JPG, PNG atau PDF (maks. 5MB)</span>
                        <span id="teacher-card-filename" class="duo-upload-zone__file" hidden></span>
                    </label>
                    @error('teacher_card')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="duo-reg-passwords">
                <div class="duo-field">
                    <div class="duo-field__label-row">
                        <label for="password" class="duo-field__label">Kata Laluan</label>
                        <span id="register-password-help" class="duo-field__hint">Min. 8 aksara</span>
                    </div>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="duo-input"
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

                <div class="duo-field">
                    <label for="password_confirmation" class="duo-field__label">Sahkan Kata Laluan</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        class="duo-input"
                        placeholder="••••••••"
                        autocomplete="new-password"
                        enterkeyhint="done"
                        required
                    >
                </div>
            </div>

            <button type="submit" class="duo-btn-green duo-btn-block">
                <i class="fa-solid fa-user-check" aria-hidden="true"></i>
                <span>CIPTA AKAUN</span>
            </button>
        </form>

        <div class="duo-auth-footer-link">
            Sudah ada akaun?
            <a href="{{ route('login') }}">Log masuk di sini</a>
        </div>
    </div>

    {{-- RIGHT COLUMN (460px): INFO RAIL --}}
    <aside class="duo-reg-rail" aria-label="Panduan pendaftaran akaun dewasa">
        <div class="duo-card duo-rail-card">
            <div class="duo-rail-card__head">
                <span class="duo-rail-card__kiko" aria-hidden="true">
                    <img src="{{ asset('media/brand/mascot/kiko-pixel-coach.svg') }}" alt="" width="44" height="40">
                </span>
                <div>
                    <h2>Selepas Akaun Didaftarkan</h2>
                    <p class="duo-rail-card__sub">Aliran pengaktifan akaun mengikut peranan anda</p>
                </div>
            </div>

            <div class="duo-rail-steps">
                <div class="duo-guide-step">
                    <span class="duo-guide-step__num" aria-hidden="true">1</span>
                    <div>
                        <h3>Ibu Bapa / Penjaga &mdash; Aktif Serta-Merta</h3>
                        <p class="duo-rail-card__sub">
                            Terus masuk ke Portal Ibu Bapa, cipta profil anak dengan Kod + PIN 4 digit, dan anak dipautkan kepada guru aktif secara automatik.
                        </p>
                    </div>
                </div>

                <div class="duo-guide-step">
                    <span class="duo-guide-step__num" aria-hidden="true">2</span>
                    <div>
                        <h3>Guru Sekolah &mdash; Semakan Pantas Admin</h3>
                        <p class="duo-rail-card__sub">
                            Admin menyemak nama sekolah, bukti kad guru yang dimuat naik, serta kekosongan kuota guru aktif sebelum meluluskan akaun.
                        </p>
                    </div>
                </div>

                <div class="duo-guide-step">
                    <span class="duo-guide-step__num" aria-hidden="true">3</span>
                    <div>
                        <h3>Mula Pantau Kelas &amp; Latihan BIM</h3>
                        <p class="duo-rail-card__sub">
                            Setelah diluluskan, guru menerima agihan murid seimbang, membina latihan khas kamera AI dan menulis nota kemajuan.
                        </p>
                    </div>
                </div>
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

        @if($teacherQuotaFull)
            <div class="duo-quota-alert-card" role="status">
                <div class="duo-quota-alert-card__kicker">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    <span>KEADAAN: KUOTA GURU PENUH</span>
                </div>
                <p>
                    Semua {{ $maxTeachers }} slot guru aktif ({{ $teacherCount }}/{{ $maxTeachers }}) telah diisi buat masa ini. Pendaftaran Ibu Bapa / Penjaga masih dibuka seperti biasa.
                </p>
            </div>
        @endif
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
