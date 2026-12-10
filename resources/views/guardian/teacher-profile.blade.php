@extends('layouts.app', ['title' => 'Profil Guru - Portal Guru'])

@section('content')
<div class="sc-parent-page">
    <header class="sc-parent-head">
        <div>
            <h1 class="sc-parent-head__title">Profil Guru &amp; Sekolah</h1>
            <p class="sc-parent-head__sub">Kemas kini maklumat guru, nama sekolah dan keselamatan kata laluan.</p>
        </div>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="sc-btn-logout-soft">Log Keluar</button>
        </form>
    </header>

    <div class="sc-parent-grid-2">
        <form action="{{ route('guardian.teacher.profile.update') }}" method="POST" class="sc-parent-col">
            @csrf
            @method('PATCH')

            <section class="sc-parent-card" aria-labelledby="guru-info-heading">
                <h2 id="guru-info-heading" class="sc-parent-card__title">Maklumat Guru</h2>

                <div class="sc-form-grid-2">
                    <div>
                        <label for="teacher_name" class="sc-field-lbl">Nama Penuh</label>
                        <input id="teacher_name" type="text" name="name" value="{{ old('name', $user->name) }}" class="sc-field-input" required>
                        @error('name') <p class="sc-field-err">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="teacher_email" class="sc-field-lbl">E-mel Sekolah</label>
                        <input id="teacher_email" type="email" name="email" value="{{ old('email', $user->email) }}" class="sc-field-input" required>
                        @error('email') <p class="sc-field-err">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="teacher_school" class="sc-field-lbl">Nama Sekolah</label>
                    <input id="teacher_school" type="text" name="school_name" value="{{ old('school_name', $user->school_name) }}" placeholder="Contoh: SK Taman Melati" class="sc-field-input">
                    @error('school_name') <p class="sc-field-err">{{ $message }}</p> @enderror
                </div>
            </section>

            <section class="sc-parent-card" aria-labelledby="guru-pass-heading">
                <h2 id="guru-pass-heading" class="sc-parent-card__title">Kata Laluan</h2>

                <div class="sc-form-grid-2">
                    <div>
                        <label for="teacher_current_pw" class="sc-field-lbl">Kata Laluan Semasa</label>
                        <input id="teacher_current_pw" type="password" name="current_password" placeholder="Masukkan kata laluan semasa" class="sc-field-input">
                        @error('current_password') <p class="sc-field-err">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="teacher_new_pw" class="sc-field-lbl">Kata Laluan Baharu</label>
                        <input id="teacher_new_pw" type="password" name="new_password" placeholder="Masukkan kata laluan baharu" class="sc-field-input">
                        @error('new_password') <p class="sc-field-err">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="sc-field-hint">Kosongkan ruangan kata laluan jika tidak mahu menukar kata laluan.</p>
            </section>

            <div class="sc-profile-save-bar">
                <button type="submit" class="duo-btn-green">SIMPAN PERUBAHAN</button>
                <a href="{{ route('guardian.dashboard') }}" class="duo-btn-white">Batal</a>
            </div>
        </form>

        <aside class="sc-parent-col">
            <section class="sc-parent-card sc-parent-id-card">
                <span class="sc-parent-id-card__badge" style="background: #dcfce7; border-color: #86efac; color: #15803d;">
                    <i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i>
                </span>
                <h2 class="sc-parent-id-card__name">{{ $user->name }}</h2>
                <span class="duo-pill-green">GURU DISAHKAN</span>

                <div class="sc-parent-id-card__stats">
                    <div class="sc-parent-id-card__stat">
                        <strong>{{ $students->count() }} Murid</strong>
                        <span>Kelas Aktif</span>
                    </div>
                    <div class="sc-parent-id-card__stat sc-parent-id-card__stat--amber">
                        <strong>{{ $exerciseCount }} Tugasan</strong>
                        <span>Purata {{ $avgScore }}%</span>
                    </div>
                </div>

                <p class="sc-parent-id-card__since">{{ $user->school_name ?: 'Sekolah Rendah / PPKI' }}</p>
            </section>
        </aside>
    </div>
</div>
@endsection
