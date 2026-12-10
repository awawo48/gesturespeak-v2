@extends('layouts.app', ['title' => 'Daftar & Pautkan Anak - Portal Ibu Bapa'])

@include('guardian.partials.parent-sidebar-alert')

@section('content')
<div class="sc-parent-page">
    <header class="sc-parent-head">
        <div>
            <h1 class="sc-parent-head__title">Daftar &amp; Pautkan Anak</h1>
            <p class="sc-parent-head__sub">
                Cipta profil anak (dipautkan guru secara automatik) atau pautkan akaun sedia ada guna Kod Murid
            </p>
        </div>

        <a href="{{ route('guardian.children.index') }}" class="duo-btn-white">
            Kembali ke Senarai
        </a>
    </header>

    @if($atChildLimit)
        <div class="sc-parent-card sc-parent-empty-inline">
            <h2>Had Maksimum {{ $maxChildren }} / {{ $maxChildren }} Anak Dicapai</h2>
            <p>Akaun penjaga telah mencapai had maksimum {{ $maxChildren }} profil anak. Urus profil sedia ada di halaman Anak-anak.</p>
            <a href="{{ route('guardian.children.index') }}" class="duo-btn-sky">Ke Halaman Anak-anak</a>
        </div>
    @else
        {{-- 2-Column Side-by-Side Layout (Figma Ibu Bapa 03 · 218:2) --}}
        <div class="sc-parent-grid-create">
            {{-- LEFT CARD: Cipta Profil Anak Baharu --}}
            <section class="sc-parent-card" aria-labelledby="create-child-heading">
                <div class="sc-create-card__head">
                    <span class="sc-parent-kpi__icon sc-parent-kpi__icon--green" aria-hidden="true">
                        <i class="fa-solid fa-user-plus"></i>
                    </span>
                    <div>
                        <h2 id="create-child-heading" class="sc-parent-card__title">Cipta Profil Anak Baharu</h2>
                        <p class="sc-parent-card__sub">Hanya ibu bapa mencipta profil &middot; Sistem auto-pautkan kepada guru secara seimbang</p>
                    </div>
                </div>

                <form action="{{ route('guardian.child.store') }}" method="POST" class="sc-create-form">
                    @csrf

                    <div>
                        <label for="child_name" class="sc-field-lbl">Nama Penuh Anak</label>
                        <input
                            id="child_name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Contoh: Muhammad Danial"
                            class="sc-field-input"
                            required
                        >
                        @error('name') <p class="sc-field-err">{{ $message }}</p> @enderror
                    </div>

                    <div class="sc-form-grid-2">
                        <div>
                            <label for="child_age" class="sc-field-lbl">Umur</label>
                            <select id="child_age" name="age" class="sc-field-input">
                                @for($a = 5; $a <= 12; $a++)
                                    <option value="{{ $a }}" {{ (int) old('age', 7) === $a ? 'selected' : '' }}>{{ $a }} Tahun</option>
                                @endfor
                            </select>
                        </div>
                        <div>
                            <span class="sc-field-lbl">Agihan Guru Automatik</span>
                            <div class="sc-field-readonly">Auto-paut guru seimbang</div>
                        </div>
                    </div>

                    <div>
                        <div class="sc-field-row-head">
                            <span class="sc-field-lbl">Pilih Watak Piksel</span>
                            <span class="sc-field-hint-sky">6 watak tersedia</span>
                        </div>
                        <div class="sc-avatar-create-grid">
                            @foreach($showcaseAvatarKeys as $idx => $key)
                                @php $meta = $avatars[$key]; @endphp
                                <label class="sc-avatar-create-opt">
                                    <input type="radio" name="avatar" value="{{ $key }}" {{ old('avatar', 'adam') === $key ? 'checked' : '' }}>
                                    <span>
                                        <img src="{{ asset($meta['full']) }}" alt="{{ $meta['name'] }}" width="48" height="54">
                                        <strong>{{ $meta['name'] }}</strong>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('avatar') <p class="sc-field-err">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="child_pin" class="sc-field-lbl">Tetapkan PIN Log Masuk (4 Digit)</label>
                        <div class="sc-pin-row">
                            <input
                                id="child_pin"
                                type="text"
                                name="pin"
                                inputmode="numeric"
                                maxlength="4"
                                pattern="\d{4}"
                                value="{{ old('pin') }}"
                                placeholder="2486"
                                class="sc-pin-input"
                                required
                            >
                            <span class="duo-pill-green">&#10003; PIN Selamat</span>
                        </div>
                        @error('pin') <p class="sc-field-err">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="duo-btn-green duo-btn-block">
                        CIPTA PROFIL
                    </button>
                </form>
            </section>

            {{-- RIGHT CARD: Pautkan Kod Murid --}}
            <section class="sc-parent-card" aria-labelledby="link-child-heading">
                <div class="sc-create-card__head">
                    <span class="sc-parent-kpi__icon sc-parent-kpi__icon--sky" aria-hidden="true">
                        <i class="fa-solid fa-link"></i>
                    </span>
                    <div>
                        <h2 id="link-child-heading" class="sc-parent-card__title">Pautkan Kod Murid</h2>
                        <p class="sc-parent-card__sub">Pautkan akaun anak sedia ada (cth. dari penjaga lain)</p>
                    </div>
                </div>

                <div class="sc-link-info-box">
                    <x-sc-avatar avatar-key="adam" :size="40" />
                    <div>
                        <strong>Sudah ada Kod Murid anak?</strong>
                        <p>Masukkan Kod Murid 8 aksara untuk melihat kemajuan, XP &amp; pesanan guru yang sama.</p>
                    </div>
                </div>

                <form action="{{ route('guardian.child.link') }}" method="POST" class="sc-create-form">
                    @csrf

                    <div>
                        <label for="link_student_code" class="sc-field-lbl">Kod Murid</label>
                        <input
                            id="link_student_code"
                            type="text"
                            name="student_code"
                            value="{{ old('student_code') }}"
                            placeholder="ADAM-1234"
                            class="sc-code-input"
                            required
                        >
                        @error('student_code') <p class="sc-field-err">{{ $message }}</p> @enderror
                    </div>

                    <ul class="sc-link-bullets">
                        <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Rekod XP &amp; lencana disegerakkan secara automatik</li>
                        <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Terima pesanan dan cadangan latihan terus daripada guru</li>
                        <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Sokong pautan sehingga {{ $maxChildren }} anak dalam satu akaun</li>
                    </ul>

                    <div class="sc-kiko-tip-box">
                        <img src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}" alt="Kiko" width="36" height="34">
                        <p><strong>Tip Kiko:</strong> Profil baharu akan dipautkan secara automatik kepada guru aktif dengan beban murid paling seimbang.</p>
                    </div>

                    <button type="submit" class="duo-btn-sky duo-btn-block">
                        PAUTKAN AKAUN
                    </button>
                </form>
            </section>
        </div>
    @endif
</div>
@endsection
