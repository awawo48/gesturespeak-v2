@extends('layouts.app', ['title' => 'Daftar Akaun Baru - Sign Cilik'])

@section('content')
<div style="max-width: 520px; margin: 1.5rem auto;">
    <div class="card pixel-card" style="padding: 2.25rem 2rem;">

        <div style="text-align: center; margin-bottom: 1.75rem;">
            <div style="display: flex; justify-content: center; margin-bottom: 0.75rem;">
                <x-sc-icon name="keluarga-guru" :size="62" />
            </div>
            <h1 style="font-size: 1.8rem; margin-bottom: 0.3rem;">Daftar Akaun Dewasa</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">
                Daftar sebagai Ibu Bapa untuk mendaftar anak, atau sebagai Guru untuk memantau kelas
            </p>
        </div>

        <form action="{{ route('register') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="name" class="form-label">Nama Penuh:</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-input"
                    value="{{ old('name') }}"
                    placeholder="Contoh: Puan Siti / Cikgu Tan"
                    required
                    autofocus
                >
                @error('name')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Alamat Emel:</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-input"
                    value="{{ old('email') }}"
                    placeholder="nama@contoh.com"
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
                <label class="form-label">Peranan Anda:</label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <label style="cursor: pointer;">
                        <input type="radio" name="role" value="parent" {{ $selectedRole === 'parent' ? 'checked' : '' }} style="display: none;" id="role-parent">
                        <div class="card" style="text-align: center; padding: 1rem; border: 2px solid var(--border-quiet);" id="role-box-parent">
                            <div style="display: flex; justify-content: center; margin-bottom: 0.25rem;">
                                <x-sc-icon name="ibu-bapa" :size="36" />
                            </div>
                            <div style="font-weight: 700; margin-top: 0.25rem;">Ibu Bapa / Penjaga</div>
                            <div style="font-size: 0.78rem; color: var(--success-text, #047857); font-weight: 700; margin-top: 0.2rem;">Aktif serta-merta</div>
                        </div>
                    </label>

                    <label style="cursor: {{ $teacherQuotaFull ? 'not-allowed' : 'pointer' }};">
                        <input
                            type="radio"
                            name="role"
                            value="teacher"
                            {{ $selectedRole === 'teacher' ? 'checked' : '' }}
                            {{ $teacherQuotaFull ? 'disabled' : '' }}
                            style="display: none;"
                            id="role-teacher"
                        >
                        <div
                            class="card"
                            style="text-align: center; padding: 1rem; border: 2px solid var(--border-quiet); {{ $teacherQuotaFull ? 'opacity: 0.6; background: #f8fafc;' : '' }}"
                            id="role-box-teacher"
                        >
                            <div style="display: flex; justify-content: center; margin-bottom: 0.25rem;">
                                <x-sc-icon name="guru" :size="36" />
                            </div>
                            <div style="font-weight: 700; margin-top: 0.25rem;">Guru Sekolah</div>
                            @if($teacherQuotaFull)
                                <div style="font-size: 0.78rem; color: var(--danger); font-weight: 700; margin-top: 0.2rem;">
                                    Kuota guru penuh (<span style="font-family: var(--font-pixel); font-variant-numeric: tabular-nums;">{{ $teacherCount }}/{{ $maxTeachers }}</span>)
                                </div>
                            @else
                                <div style="font-size: 0.78rem; color: #92400e; font-weight: 700; margin-top: 0.2rem;">
                                    Perlu kelulusan Admin (<span style="font-family: var(--font-pixel); font-variant-numeric: tabular-nums;">{{ $teacherCount }}/{{ $maxTeachers }}</span>)
                                </div>
                            @endif
                        </div>
                    </label>
                </div>
                @if($teacherQuotaFull)
                    <p style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.5rem;">
                        Had maksimum bilangan guru dalam sistem telah dipenuhi buat masa ini. Pendaftaran Ibu Bapa dibuka seperti biasa.
                    </p>
                @endif
                @error('role')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Laluan (Minima 8 aksara):</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-input"
                    placeholder="••••••••"
                    required
                >
                @error('password')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation" class="form-label">Sahkan Kata Laluan:</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    class="form-input"
                    placeholder="••••••••"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 0.5rem;">
                <i class="fa-solid fa-user-check"></i> Cipta Akaun
            </button>
        </form>

        <div style="text-align: center; margin-top: 1.5rem; font-size: 0.95rem;">
            Sudah ada akaun?
            <a href="{{ route('login') }}" style="color: var(--primary); font-weight: 800;">Log masuk di sini</a>
        </div>
    </div>
</div>

<script>
    // Visual styling for role selector
    function updateRoleBoxes() {
        const parentInput = document.getElementById('role-parent');
        const teacherInput = document.getElementById('role-teacher');
        const boxParent = document.getElementById('role-box-parent');
        const boxTeacher = document.getElementById('role-box-teacher');
        const isParent = parentInput.checked || teacherInput.disabled;

        if (isParent) {
            boxParent.style.borderColor = 'var(--primary)';
            boxParent.style.background = '#f0f8fd';
            boxTeacher.style.borderColor = 'var(--border-quiet)';
            boxTeacher.style.background = teacherInput.disabled ? '#f8fafc' : '#fff';
        } else {
            boxTeacher.style.borderColor = 'var(--primary)';
            boxTeacher.style.background = '#f0f8fd';
            boxParent.style.borderColor = 'var(--border-quiet)';
            boxParent.style.background = '#fff';
        }
    }

    document.getElementById('role-parent').addEventListener('change', updateRoleBoxes);
    document.getElementById('role-teacher').addEventListener('change', updateRoleBoxes);
    updateRoleBoxes();
</script>
@endsection
