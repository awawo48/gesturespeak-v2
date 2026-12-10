@extends('layouts.app', ['title' => 'Urus Anak & PIN - Portal Ibu Bapa'])

@include('guardian.partials.parent-sidebar-alert')

@section('content')
@php
    $totalChildren = $children->count();
    $atChildLimit = $totalChildren >= $maxChildren;
@endphp

<div class="sc-parent-page">
    <header class="sc-parent-head">
        <div>
            <h1 class="sc-parent-head__title">Urus Anak &amp; PIN</h1>
            <p class="sc-parent-head__sub">Kemas kini profil murid, tukar watak piksel dan urus keselamatan PIN</p>
        </div>

        @if($atChildLimit)
            <span class="sc-quota-pill" role="status">
                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                <span>Had Maksimum {{ $totalChildren }} / {{ $maxChildren }} Anak</span>
            </span>
        @else
            <a href="{{ route('guardian.children.create') }}" class="duo-btn-green">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>TAMBAH ANAK</span>
            </a>
        @endif
    </header>

    <div class="sc-parent-grid-2">
        {{-- LEFT: List of Child Profile & PIN Management Cards (Figma Ibu Bapa 04 · 218:157) --}}
        <div class="sc-parent-col">
            @forelse($children as $child)
                @php
                    $overallPct = (int) ($child->summary['overall'] ?? 0);
                    $doneSigns = (int) collect($child->summary['categories'] ?? [])->sum('done');
                    $totalSigns = (int) collect($child->summary['categories'] ?? [])->sum('total');
                    $teacherName = $child->linked_teachers->first()?->name ?? 'Agihan Auto-Seimbang';
                    $childLevel = max(1, (int) floor(((int) $child->stars) / 30) + 1);
                    $avKey = $child->pixelAvatarKey();
                    $avMeta = $avatars[$avKey] ?? reset($avatars);
                @endphp

                <article class="sc-parent-card sc-child-manage-card" x-data="{ editing: false }">
                    <div class="sc-child-manage-card__top">
                        <div class="sc-child-manage-card__who">
                            <span class="sc-child-manage-card__avatar" style="background: {{ $avMeta['bg'] ?? '#e0f2fe' }};">
                                <img src="{{ asset($avMeta['full'] ?? $avMeta['head']) }}" alt="{{ $child->name }}" width="52" height="56">
                            </span>
                            <div>
                                <div class="sc-child-manage-card__name-row">
                                    <h2 class="sc-child-manage-card__name">{{ $child->name }}</h2>
                                    @if($child->is_inactive)
                                        <span class="sc-status-tag sc-status-tag--red">TIDAK AKTIF {{ $child->inactive_days }}H</span>
                                    @else
                                        <span class="sc-status-tag sc-status-tag--green">AKTIF</span>
                                    @endif
                                </div>
                                <p class="sc-child-manage-card__code">{{ $child->student_code }} &middot; {{ $child->age ? $child->age . ' Tahun' : 'Pelajar BIM' }}</p>
                                <p class="sc-child-manage-card__meta">Guru: {{ $teacherName }} &middot; Tahap {{ $childLevel }}</p>
                            </div>
                        </div>

                        <div class="sc-child-manage-card__badges">
                            <span class="duo-pill-amber">{{ $child->streak_days }} Hari</span>
                            <span class="duo-pill-amber">
                                <x-sc-icon name="xp-kilat" :size="14" />
                                <span>{{ $child->stars }} XP</span>
                            </span>
                        </div>
                    </div>

                    <div class="sc-child-pin-strip">
                        <div>
                            <div class="sc-child-pin-strip__lbl">PIN Log Masuk Murid</div>
                            <div class="sc-child-pin-strip__dots">
                                &bull; &bull; &bull; &bull;
                                <span>Dikemas kini {{ $child->updated_at?->format('d M') }}</span>
                            </div>
                        </div>
                        <div class="sc-child-pin-strip__prog">
                            <div class="sc-child-pin-strip__pct">{{ $doneSigns }}/{{ $totalSigns }} Isyarat ({{ $overallPct }}%)</div>
                            <div class="sc-bar-track sc-bar-track--sm">
                                <div class="sc-bar-fill sc-bar-fill--green" style="width: {{ max(4, min(100, $overallPct)) }}%;"></div>
                            </div>
                        </div>
                    </div>

                    <div class="sc-child-manage-card__actions">
                        <button type="button" class="sc-action-chip" @click="editing = !editing">
                            <i class="fa-solid fa-lock" aria-hidden="true"></i>
                            <span>Tukar PIN &amp; Watak</span>
                        </button>
                        <a href="{{ route('guardian.reports', ['child' => $child->id]) }}" class="sc-action-chip sc-action-chip--sky">
                            <span>Lihat Laporan</span>
                        </a>
                        <form action="{{ route('guardian.child.start', $child) }}" method="POST" style="margin-left: auto;">
                            @csrf
                            <button type="submit" class="sc-action-chip sc-action-chip--green">
                                <i class="fa-solid fa-play" aria-hidden="true"></i>
                                <span>Mod Murid</span>
                            </button>
                        </form>
                    </div>

                    {{-- Inline Edit Drawer (Update Name, Age, PIN, Pixel Avatar, Unlink/Delete) --}}
                    <div x-show="editing" x-cloak class="sc-child-edit-drawer">
                        <form action="{{ route('guardian.child.update', $child) }}" method="POST" class="sc-child-edit-form">
                            @csrf
                            @method('PUT')

                            <div class="sc-form-grid-3">
                                <div>
                                    <label class="sc-field-lbl" for="edit-name-{{ $child->id }}">Nama Penuh</label>
                                    <input id="edit-name-{{ $child->id }}" type="text" name="name" value="{{ $child->name }}" class="sc-field-input" required>
                                </div>
                                <div>
                                    <label class="sc-field-lbl" for="edit-age-{{ $child->id }}">Umur</label>
                                    <input id="edit-age-{{ $child->id }}" type="number" name="age" min="2" max="18" value="{{ $child->age }}" class="sc-field-input">
                                </div>
                                <div>
                                    <label class="sc-field-lbl" for="edit-pin-{{ $child->id }}">PIN Baharu (4 digit)</label>
                                    <input id="edit-pin-{{ $child->id }}" type="password" name="pin" inputmode="numeric" maxlength="4" pattern="\d{4}" placeholder="Kosong jika kekal" class="sc-field-input">
                                </div>
                            </div>

                            <div>
                                <span class="sc-field-lbl">Pilih Watak Piksel</span>
                                <div class="sc-avatar-mini-grid">
                                    @foreach(['adam', 'aisyah', 'mei', 'kavya', 'elvin', 'elena'] as $k)
                                        @php $m = $avatars[$k]; @endphp
                                        <label class="sc-avatar-mini-opt">
                                            <input type="radio" name="avatar" value="{{ $k }}" {{ $avKey === $k ? 'checked' : '' }}>
                                            <span>
                                                <img src="{{ asset($m['full']) }}" alt="{{ $m['name'] }}" width="36" height="40">
                                                <small>{{ $m['name'] }}</small>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="sc-child-edit-form__foot">
                                <button type="submit" class="duo-btn-green">Simpan Perubahan</button>
                                <button type="button" class="duo-btn-white" @click="editing = false">Batal</button>
                            </div>
                        </form>

                        <div class="sc-child-danger-row">
                            <form action="{{ route('guardian.child.unlink', $child) }}" method="POST" onsubmit="return confirm('Nyahpaut {{ addslashes($child->name) }} daripada akaun anda?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="sc-danger-link">Nyahpaut Anak</button>
                            </form>

                            @if($child->isCreatedBy(Auth::user()))
                                <form action="{{ route('guardian.child.destroy', $child) }}" method="POST" onsubmit="return confirm('Padam profil {{ addslashes($child->name) }} secara kekal?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="sc-danger-link">Padam Profil Kekal</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <section class="sc-parent-card sc-parent-empty-inline">
                    <img src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}" alt="Kiko" width="68" height="62">
                    <h2>Belum Ada Anak Dipautkan</h2>
                    <p>Cipta profil anak pertama anda atau pautkan Kod Murid sedia ada.</p>
                    <a href="{{ route('guardian.children.create') }}" class="duo-btn-green">+ Daftar Anak Baharu</a>
                </section>
            @endforelse

            {{-- Bottom Child Safety Notice Card (Figma 218:157) --}}
            <section class="sc-parent-card sc-safety-card" aria-label="Keselamatan Profil Kanak-Kanak">
                <span class="sc-parent-kpi__icon sc-parent-kpi__icon--sky" aria-hidden="true">
                    <i class="fa-solid fa-lock"></i>
                </span>
                <div>
                    <h3 class="sc-safety-card__title">Keselamatan Profil Kanak-Kanak</h3>
                    <p class="sc-safety-card__desc">
                        Setiap profil anak dilindungi PIN 4 digit supaya rekod XP, lencana dan laporan kelas tidak bercampur antara adik-beradik.
                    </p>
                </div>
            </section>
        </div>

        {{-- RIGHT RAIL: Quick Add / Link Card + Ringkasan Keluarga (Figma Ibu Bapa 04 · 218:157) --}}
        <div class="sc-parent-col">
            <section class="sc-parent-card sc-quick-link-card">
                <span class="sc-quick-link-card__pill">{{ $atChildLimit ? 'KUOTA PENUH' : 'TAMBAH PROFIL' }}</span>
                <div class="sc-quick-link-card__art" aria-hidden="true">
                    <img src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}" alt="Kiko" width="64" height="60">
                </div>
                <h2 class="sc-quick-link-card__title">
                    {{ $atChildLimit ? 'Had Maksimum 5 / 5 Anak' : 'Tambah atau Pautkan Anak?' }}
                </h2>
                <p class="sc-quick-link-card__sub">
                    Cipta profil anak (auto-paut guru seimbang) atau masukkan Kod Murid sedia ada untuk memantau kemajuan anak anda.
                </p>

                @if(! $atChildLimit)
                    <a href="{{ route('guardian.children.create', ['tab' => 'link']) }}" class="duo-btn-sky duo-btn-block">
                        PAUTKAN KOD MURID
                    </a>
                    <a href="{{ route('guardian.children.create') }}" class="duo-btn-white duo-btn-block">
                        Cipta Profil Baharu
                    </a>
                @endif
            </section>

            <section class="sc-parent-card" aria-labelledby="family-summary-heading">
                <h2 id="family-summary-heading" class="sc-parent-card__title">Ringkasan Keluarga</h2>

                <div class="sc-family-rows">
                    <div class="sc-family-row">
                        <span>Anak Dipautkan</span>
                        <strong>{{ $totalChildren }} / {{ $maxChildren }} Murid Aktif</strong>
                    </div>
                    <div class="sc-family-row">
                        <span>Jumlah XP Keluarga</span>
                        <strong class="sc-family-row__amber">
                            <x-sc-icon name="xp-kilat" :size="15" /> {{ $totalFamilyXp }} XP
                        </strong>
                    </div>
                    <div class="sc-family-row">
                        <span>Pautan Sekolah</span>
                        <strong class="sc-family-row__green">Auto-Paut Guru Aktif</strong>
                    </div>
                </div>

                <p class="sc-family-note">Semua data disegerakkan secara langsung dengan guru kelas.</p>
            </section>
        </div>
    </div>
</div>
@endsection
