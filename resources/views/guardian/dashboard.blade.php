@extends('layouts.app', ['title' => (Auth::user()->isTeacher() ? 'Portal Guru' : 'Portal Ibu Bapa').' - Sign Cilik'])

@section('content')
@php
    $isTeacher = Auth::user()->isTeacher();
    $accent = $isTeacher ? 'var(--secondary-text)' : 'var(--primary)';
@endphp
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <x-sc-icon :name="$isTeacher ? 'guru' : 'ibu-bapa'" :size="36" />
            <h1 style="font-size: 2rem; margin: 0;">Selamat Kembali, {{ Auth::user()->name }}</h1>
            <span class="role-badge {{ Auth::user()->role }}">
                {{ $isTeacher ? 'Guru Sekolah' : 'Ibu Bapa / Penjaga' }}
            </span>
        </div>
        <p style="color: var(--text-muted); margin-top: 0.3rem;">
            @if($isTeacher)
                <strong style="color: {{ $accent }};">Portal Pengurusan Kelas BIM</strong> &bull; Murid diagihkan secara automatik &amp; seimbang, atau pautkan secara manual menggunakan Kod Murid.
            @else
                <strong style="color: {{ $accent }};">Portal Pantauan Anak di Rumah</strong> &bull; Daftar anak (dipautkan guru secara automatik), lihat pesanan cikgu &amp; mulakan latihan bersama.
            @endif
        </p>
    </div>

    <div style="display: flex; gap: 0.8rem; flex-wrap: wrap;">
        @if($isTeacher)
            <a href="{{ route('guardian.exercises.index') }}" class="btn btn-outline" style="border-color: {{ $accent }}; color: {{ $accent }};">
                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Latihan &amp; Kuiz Kelas
            </a>
        @else
            <button type="button" class="btn btn-primary" style="background: {{ $accent }};" onclick="document.getElementById('modal-new-child').style.display='flex'">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Anak
            </button>
        @endif
        <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-link-child').style.display='flex'">
            <i class="fa-solid fa-link" aria-hidden="true"></i> Pautkan Kod Murid
        </button>
    </div>
</div>

{{-- TEACHER: CLASS ANALYTICS + SEARCH --}}
@if($isTeacher && $classStats)
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.2rem; margin-bottom: 1.5rem;">
        <div class="card">
            <div style="font-size: 0.8rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase;">🏫 Jumlah Murid</div>
            <div style="font-size: 2.2rem; font-weight: 900; color: {{ $accent }};">{{ $classStats['total'] }}</div>
            <div style="font-size: 0.8rem; color: var(--text-muted);">{{ $classStats['without_parent'] }} belum dipautkan ibu bapa</div>
        </div>
        <div class="card">
            <div style="font-size: 0.8rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase;">📊 Purata Penguasaan</div>
            <div style="font-size: 2.2rem; font-weight: 900; color: var(--secondary);">{{ $classStats['average'] }}%</div>
            <div style="font-size: 0.8rem; color: var(--text-muted);">Keseluruhan kelas</div>
        </div>
        <div class="card">
            <div style="font-size: 0.8rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase;">🏆 Murid Teratas</div>
            <div style="font-size: 1.3rem; font-weight: 900; color: #e67e22; margin: 0.4rem 0;">
                {{ $classStats['top'] ? $classStats['top']->name : '-' }}
            </div>
            <div style="font-size: 0.8rem; color: var(--text-muted);">
                {{ $classStats['top'] ? $classStats['top']->summary['overall'].'% dikuasai' : 'Belum ada data' }}
            </div>
        </div>
        <div class="card">
            <div style="font-size: 0.8rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase;">⚠️ Perlu Bimbingan</div>
            <div style="font-size: 2.2rem; font-weight: 900; color: var(--danger);">{{ $classStats['needs_help'] }}</div>
            <div style="font-size: 0.8rem; color: var(--text-muted);">Penguasaan bawah 30%</div>
        </div>
    </div>

    <form method="GET" action="{{ route('guardian.dashboard') }}" class="card" style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center; padding: 0.9rem 1.2rem; margin-bottom: 1.5rem;">
        <i class="fa-solid fa-magnifying-glass" style="color: var(--text-muted);"></i>
        <input type="text" name="search" value="{{ $search }}" class="form-input" placeholder="Cari nama atau kod murid..." style="flex: 1; min-width: 200px; padding: 0.5rem 0.8rem;">
        <select name="sort" class="form-select" style="width: 200px; padding: 0.5rem 0.8rem;">
            <option value="name" {{ $sort === 'name' ? 'selected' : '' }}>Susun: Nama (A-Z)</option>
            <option value="progress" {{ $sort === 'progress' ? 'selected' : '' }}>Kemajuan Tertinggi</option>
            <option value="progress_low" {{ $sort === 'progress_low' ? 'selected' : '' }}>Kemajuan Terendah</option>
            <option value="stars" {{ $sort === 'stars' ? 'selected' : '' }}>Bintang Terbanyak</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm" style="background: {{ $accent }};">Tapis</button>
        @if($search !== '' || $sort !== 'name')
            <a href="{{ route('guardian.dashboard') }}" class="btn btn-outline btn-sm">Set Semula</a>
        @endif
    </form>
@endif

{{-- SECTION: LIST OF CHILDREN --}}
@if($children->isEmpty())
    <div class="card" style="text-align: center; padding: 3rem 2rem; border: 2px solid var(--border-quiet);">
        <div style="display: flex; justify-content: center; margin-bottom: 1rem;">
            <x-sc-icon :name="$isTeacher ? 'guru' : 'keluarga'" :size="56" />
        </div>
        <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem;">
            {{ $search !== '' ? 'Tiada murid sepadan dengan carian' : ($isTeacher ? 'Belum Ada Murid Dalam Kelas' : 'Belum Ada Anak Dipautkan') }}
        </h2>
        <p style="color: var(--text-muted); max-width: 52ch; margin: 0 auto 1.5rem;">
            @if($isTeacher)
                Murid baharu yang didaftarkan oleh ibu bapa akan diagihkan kepada anda secara automatik dan seimbang. Sebagai alternatif, anda boleh <strong>masukkan Kod Murid</strong> untuk mengambil alih murid dan menjadi guru baharunya.
            @else
                Anda boleh <strong>cipta profil untuk anak anda</strong> (sistem akan memautkan guru secara automatik), atau <strong>masukkan Kod Murid</strong> anak sedia ada.
            @endif
        </p>
        <div style="display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap;">
            @if(! $isTeacher)
                <button type="button" class="btn btn-primary" style="background: {{ $accent }};" onclick="document.getElementById('modal-new-child').style.display='flex'">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Anak
                </button>
            @endif
            <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-link-child').style.display='flex'">
                <i class="fa-solid fa-link" aria-hidden="true"></i> Masukkan Kod Murid Sedia Ada
            </button>
        </div>
    </div>
@else
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        @foreach($children as $child)
            <div class="card card-hover" style="border-top: 5px solid {{ $accent }}; display: flex; flex-direction: column;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                    <div style="display: flex; align-items: center; gap: 0.8rem;">
                        <span style="font-size: 3rem; background: #f0edff; width: 64px; height: 64px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            {{ $child->avatarEmoji() }}
                        </span>
                        <div>
                            <h3 style="font-size: 1.3rem; margin: 0;">{{ $child->name }}</h3>
                            <div style="font-size: 0.85rem; color: var(--text-muted);">
                                {{ $child->age ? $child->age.' tahun' : 'Umur tidak dinyatakan' }}
                            </div>
                        </div>
                    </div>

                    <div class="star-pill" title="Bintang Terkumpul">
                        ⭐ {{ $child->stars }}
                    </div>
                </div>

                {{-- LINK STATUS (teacher sees parent link, parent sees teacher link) --}}
                <div style="margin-bottom: 0.8rem; font-size: 0.8rem; font-weight: 800;">
                    @if($isTeacher)
                        @if($child->has_parent)
                            <span style="color: #389e0d;"><i class="fa-solid fa-house-circle-check"></i> Ibu bapa sudah dipautkan</span>
                        @else
                            <span style="color: #d46b08;"><i class="fa-solid fa-house-circle-exclamation"></i> Ibu bapa belum dipautkan</span>
                        @endif
                    @else
                        @if($child->has_teacher)
                            @php
                                $teacherNames = $child->linked_teachers->pluck('name')->implode(', ');
                            @endphp
                            <span style="color: var(--secondary-text);"><i class="fa-solid fa-school-circle-check" aria-hidden="true"></i> Guru: {{ $teacherNames }}</span>
                        @else
                            <span style="color: var(--text-muted);"><i class="fa-solid fa-school" aria-hidden="true"></i> Menunggu agihan guru</span>
                        @endif
                    @endif
                </div>

                {{-- PARENT: TEACHER NOTE / HOMEWORK HIGHLIGHT --}}
                @if(! $isTeacher && ($child->teacher_note || $child->assignedCategory))
                    <div style="background: #e8f4fd; border: 1px solid rgba(9, 132, 227, 0.24); border-radius: var(--radius-sm); padding: 0.7rem 0.9rem; margin-bottom: 1rem; font-size: 0.85rem;">
                        <div style="font-weight: 900; color: #0984e3; margin-bottom: 0.3rem;">
                            <i class="fa-solid fa-chalkboard-user"></i> Pesanan daripada {{ $child->teacherReviewer->name ?? 'Cikgu' }}
                        </div>
                        @if($child->assignedCategory)
                            <div style="margin-bottom: 0.2rem;">📌 <strong>Kerja rumah:</strong> {{ $child->assignedCategory->icon }} {{ $child->assignedCategory->name }}</div>
                        @endif
                        @if($child->teacher_note)
                            <div style="color: #2d3436;">“{{ \Illuminate\Support\Str::limit($child->teacher_note, 120) }}”</div>
                        @endif
                    </div>
                @endif

                {{-- TEACHER: CURRENT HOMEWORK --}}
                @if($isTeacher && $child->assignedCategory)
                    <div style="font-size: 0.8rem; color: #0984e3; font-weight: 800; margin-bottom: 0.8rem;">
                        📌 Tugasan semasa: {{ $child->assignedCategory->icon }} {{ $child->assignedCategory->name }}
                    </div>
                @endif

                {{-- STUDENT CODE (HOME-SCHOOL LINK PILL) --}}
                <div style="background: #f8fafc; border-radius: var(--radius-md); padding: 0.75rem 1rem; border: 1px dashed rgba(108, 92, 231, 0.3); margin-bottom: 1.2rem; display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div style="font-size: 0.75rem; text-transform: uppercase; font-weight: 800; color: var(--text-muted);">
                            Kod Murid (Kongsi Bersama {{ $isTeacher ? 'Ibu Bapa' : 'Guru' }}):
                        </div>
                        <div style="font-size: 1.15rem; font-weight: 900; color: var(--primary); letter-spacing: 1px;">
                            {{ $child->student_code }}
                        </div>
                    </div>
                    <button
                        type="button"
                        class="btn btn-outline btn-sm"
                        onclick="navigator.clipboard.writeText('{{ $child->student_code }}'); alert('Kod Murid {{ $child->student_code }} disalin!')"
                        title="Salin Kod Murid"
                    >
                        <i class="fa-regular fa-copy"></i> Salin
                    </button>
                </div>

                {{-- PROGRESS BAR --}}
                <div style="margin-bottom: 1.5rem;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; font-weight: 800; margin-bottom: 0.4rem;">
                        <span>Kemajuan BIM Keseluruhan</span>
                        <span style="color: var(--primary);">{{ $child->summary['overall'] }}%</span>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill" style="width: {{ $child->summary['overall'] }}%;"></div>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--text-muted); margin-top: 0.4rem;">
                        <span>{{ $child->mastered_count }} Isyarat Dikuasai</span>
                        <span>{{ $child->quiz_attempts_count }} Percubaan Kuiz</span>
                    </div>
                </div>

                {{-- ACTION BUTTONS --}}
                <div style="margin-top: auto; display: grid; grid-template-columns: 1.3fr 1fr; gap: 0.6rem;">
                    <form action="{{ route('guardian.child.start', $child) }}" method="POST" style="margin: 0;">
                        @csrf
                        <button type="submit" class="btn btn-accent btn-sm" style="width: 100%;">
                            <i class="fa-solid fa-play"></i> Buka Mod Murid
                        </button>
                    </form>

                    <a href="{{ route('guardian.child.show', $child) }}" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-chart-line"></i> Laporan
                    </a>
                </div>
            </div>
        @endforeach
    </div>
@endif

@if(! $isTeacher)
{{-- MODAL 1: ADD NEW CHILD (PARENTS ONLY) --}}
<div id="modal-new-child" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 200; align-items: center; justify-content: center; padding: 1rem;">
    <div class="card" style="max-width: 500px; width: 100%; max-height: 90vh; overflow-y: auto; position: relative;">
        <button type="button" onclick="document.getElementById('modal-new-child').style.display='none'" aria-label="Tutup" style="position: absolute; top: 1.2rem; right: 1.2rem; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted);">
            &times;
        </button>

        <h2 style="font-size: 1.6rem; margin-bottom: 0.3rem;">Tambah Profil Anak Baru</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem;">
            Sistem akan menjana <strong>Kod Murid Unik</strong> dan memautkan anak anda kepada guru secara automatik dan seimbang.
        </p>

        <form action="{{ route('guardian.child.store') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="name" class="form-label">Nama Murid:</label>
                <input type="text" id="name" name="name" class="form-input" placeholder="Contoh: Adam / Sarah" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="age" class="form-label">Umur (Tahun):</label>
                    <input type="number" id="age" name="age" min="2" max="18" value="7" class="form-input">
                </div>

                <div class="form-group">
                    <label for="pin" class="form-label">PIN 4-Digit (Untuk Murid Log Masuk):</label>
                    <input type="password" id="pin" name="pin" maxlength="4" pattern="\d{4}" class="form-input" placeholder="1234" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Pilih Avatar Kegemaran:</label>
                <div class="avatar-selector">
                    @foreach($avatars as $key => $emoji)
                        <label>
                            <input type="radio" name="avatar" value="{{ $key }}" class="avatar-radio" {{ $loop->first ? 'checked' : '' }}>
                            <div class="avatar-box">{{ $emoji }}</div>
                        </label>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 0.5rem;">
                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan &amp; Jana Kod Murid
            </button>
        </form>
    </div>
</div>
@endif

{{-- MODAL 2: LINK EXISTING CHILD (HOME-SCHOOL COLLABORATION) --}}
<div id="modal-link-child" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 200; align-items: center; justify-content: center; padding: 1rem;">
    <div class="card" style="max-width: 480px; width: 100%; position: relative;">
        <button type="button" onclick="document.getElementById('modal-link-child').style.display='none'" aria-label="Tutup" style="position: absolute; top: 1.2rem; right: 1.2rem; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted);">
            &times;
        </button>

        <div style="margin-bottom: 0.75rem;">
            <x-sc-icon name="kod-pin" :size="40" />
        </div>
        <h2 style="font-size: 1.6rem; margin-bottom: 0.3rem;">Pautkan Kod Murid Sedia Ada</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem;">
            @if($isTeacher)
                Masukkan Kod Murid untuk menjadi guru baharu murid ini. Guru semasa (yang dipautkan secara automatik) akan digantikan dengan anda.
            @else
                Masukkan Kod Murid anak sedia ada untuk berkongsi akses pantauan bersama pasangan atau penjaga lain.
            @endif
        </p>

        <form action="{{ route('guardian.child.link') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="link_student_code" class="form-label">Kod Murid (Contoh: ADAM-4821):</label>
                <input
                    type="text"
                    id="link_student_code"
                    name="student_code"
                    class="form-input"
                    placeholder="ADAM-XXXX"
                    style="text-transform: uppercase; font-size: 1.2rem; font-weight: 700; letter-spacing: 2px; text-align: center; font-family: var(--font-pixel);"
                    required
                >
            </div>

            <button type="submit" class="btn btn-secondary btn-lg" style="width: 100%;">
                <i class="fa-solid fa-link" aria-hidden="true"></i> Pautkan Murid Ini
            </button>
        </form>
    </div>
</div>
@endsection
