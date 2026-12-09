@extends('layouts.app', ['title' => 'Cipta Latihan - Sign Cilik'])

@section('content')
{{-- UNIFIED PORTAL GURU NAVIGATION --}}
<nav class="sc-guru-nav" aria-label="Navigasi Portal Guru">
    <a href="{{ route('guardian.dashboard') }}" class="sc-guru-nav__item">
        <i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i> Kelas Saya
    </a>
    <a href="{{ route('guardian.exercises.index') }}" class="sc-guru-nav__item is-active" aria-current="page">
        <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i> Tugasan
    </a>
    <a href="{{ route('guardian.exercises.index') }}#keputusan" class="sc-guru-nav__item">
        <i class="fa-solid fa-chart-simple" aria-hidden="true"></i> Keputusan
    </a>
    <a href="{{ route('guardian.dashboard') }}#notifikasi-guru" class="sc-guru-nav__item">
        <i class="fa-solid fa-bell" aria-hidden="true"></i> Notifikasi
    </a>
    <a href="{{ route('guardian.dashboard') }}?modal=link" class="sc-guru-nav__item">
        <i class="fa-solid fa-link" aria-hidden="true"></i> Pautkan Murid
    </a>
    <a href="{{ route('guardian.dashboard') }}#slip-kod" class="sc-guru-nav__item">
        <i class="fa-solid fa-id-card" aria-hidden="true"></i> Slip Kod
    </a>
    <a href="{{ route('guardian.dashboard') }}#profil-guru" class="sc-guru-nav__item">
        <i class="fa-solid fa-user-tie" aria-hidden="true"></i> Profil
    </a>
</nav>

<header class="sc-portal-header" style="margin-bottom: 20px;">
    <div>
        <a href="{{ route('guardian.exercises.index') }}" class="sc-back-link">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Senarai Latihan
        </a>
        <div class="sc-portal-header__title-row" style="margin-top: 6px;">
            <x-sc-icon name="buku" :size="30" />
            <h1 class="sc-portal-header__title">Cipta latihan baharu</h1>
        </div>
    </div>
</header>

@if($errors->any())
    <div class="sc-quiet-card" style="border-color: var(--sc-danger); background: var(--sc-danger-soft); margin-bottom: 16px; color: var(--sc-danger-dark); max-width: 920px;">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

@php
    $oldSignIds = array_map('intval', old('sign_ids', []));
    $oldCameraIds = array_map('intval', old('camera_sign_ids', []));
@endphp

<form method="POST" action="{{ route('guardian.exercises.store') }}" class="sc-quiet-card" style="max-width: 920px;">
    @csrf

    <div class="form-group">
        <label for="exercise-title" class="form-label">Tajuk latihan</label>
        <input id="exercise-title" type="text" name="title" class="form-input" value="{{ old('title') }}" maxlength="120" required placeholder="Contoh: Kuiz Minggu 3 - Keluarga" autocomplete="off">
    </div>

    <div class="form-group">
        <span class="form-label" style="display: block;">Jenis latihan</span>
        <div class="sc-ex-type-grid">
            <label class="sc-ex-type-pill">
                <input type="radio" name="type" value="choice" {{ old('type', 'choice') === 'choice' ? 'checked' : '' }} onchange="toggleType()">
                <span>Pilihan Jawapan &amp; Kamera AI</span>
            </label>
            <label class="sc-ex-type-pill">
                <input type="radio" name="type" value="spelling" {{ old('type') === 'spelling' ? 'checked' : '' }} onchange="toggleType()">
                <span>Mengeja Perkataan</span>
            </label>
        </div>
    </div>

    <div id="box-choice">
        <div class="ex-summary-bar">
            <div style="font-size: 0.88rem; color: var(--text-muted); max-width: 56ch;">
                Pilih sekurang-kurangnya 2 isyarat. Untuk isyarat bertanda <strong>Kamera</strong>, anda boleh tandakan suis kamera supaya murid menjawab dengan melakonkan isyarat di hadapan kamera AI.
            </div>
            <div class="ex-summary-counts" id="ex-selection-summary" aria-live="polite">
                Dipilih: 0 soalan · 0 kamera
            </div>
        </div>

        @foreach($categories as $cat)
            @if($cat->signs->isNotEmpty())
                @php
                    $camReadyInCat = $cat->signs->where('camera_ready', true)->count();
                @endphp
                <details style="margin-bottom: 12px; border: 2px solid var(--border-quiet, #cbd9e8); border-radius: 10px; padding: 12px 16px; background: #ffffff;">
                    <summary style="cursor: pointer; font-weight: 700; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                        <span style="display: inline-flex; align-items: center; gap: 8px; color: var(--primary);">
                            <x-sc-category-icon :category="$cat" :size="24" />
                            <span>{{ $cat->name }} ({{ $cat->signs->count() }})</span>
                        </span>
                        @if($camReadyInCat > 0)
                            <span class="sc-sky-pill">
                                {{ $camReadyInCat }} sedia kamera AI
                            </span>
                        @endif
                    </summary>

                    <div style="margin: 12px 0; display: flex; gap: 8px; flex-wrap: wrap;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="pickAll(this, true)">Pilih semua</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="pickAll(this, false)">Kosongkan</button>
                        @if($camReadyInCat > 0)
                            <button type="button" class="btn btn-outline btn-sm" onclick="pickCameraAll(this, true)">
                                <i class="fa-solid fa-video" aria-hidden="true"></i> Aktifkan kamera AI
                            </button>
                            <button type="button" class="btn btn-outline btn-sm" onclick="pickCameraAll(this, false)">
                                Nyahaktif kamera
                            </button>
                        @endif
                    </div>

                    <div class="ex-sign-grid">
                        @foreach($cat->signs as $s)
                            @php
                                $isPicked = in_array($s->id, $oldSignIds, true);
                                $isCam = $s->camera_ready && in_array($s->id, $oldCameraIds, true);
                            @endphp
                            <div class="ex-sign-row {{ $isPicked ? 'is-selected' : '' }}" data-sign-row>
                                <label class="ex-sign-row__pick">
                                    <input
                                        type="checkbox"
                                        name="sign_ids[]"
                                        value="{{ $s->id }}"
                                        data-sign-check
                                        {{ $isPicked ? 'checked' : '' }}
                                        onchange="onSignToggle(this)"
                                    >
                                    <span>{{ $s->word }}</span>
                                </label>

                                @if($s->camera_ready)
                                    <label class="ex-sign-row__cam {{ $isCam ? 'is-on' : '' }}" title="Jadikan soalan ini dijawab menggunakan kamera AI">
                                        <input
                                            type="checkbox"
                                            name="camera_sign_ids[]"
                                            value="{{ $s->id }}"
                                            data-camera-check
                                            {{ $isCam ? 'checked' : '' }}
                                            onchange="onCameraToggle(this)"
                                        >
                                        <i class="fa-solid fa-video" aria-hidden="true"></i>
                                        <span>Kamera</span>
                                    </label>
                                @else
                                    <span class="ex-sign-row__na" title="Belum mempunyai sampel AI dalam Studio AI">Pilihan sahaja</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        @endforeach
    </div>

    <div id="box-spelling" style="display: none;">
        <label for="exercise-words" class="form-label">Senarai perkataan (satu setiap baris atau asingkan dengan koma)</label>
        <p id="words-help" class="sc-form-hint">
            Huruf A-Z sahaja, 2-12 huruf. Jika perkataan wujud dalam senarai isyarat, video isyarat akan dipaparkan sebagai petunjuk.
        </p>
        <textarea id="exercise-words" name="words" class="form-input" rows="6" aria-describedby="words-help" placeholder="BUKU&#10;AYAH&#10;SEKOLAH">{{ old('words') }}</textarea>
    </div>

    <button type="submit" class="btn sc-btn-green" style="margin-top: 20px;">
        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan latihan
    </button>
</form>

<script>
    function toggleType() {
        const checked = document.querySelector('input[name=type]:checked');
        const t = checked ? checked.value : 'choice';
        document.getElementById('box-choice').style.display = t === 'choice' ? '' : 'none';
        document.getElementById('box-spelling').style.display = t === 'spelling' ? '' : 'none';
    }

    function syncRowState(row) {
        const signCb = row.querySelector('[data-sign-check]');
        const camCb = row.querySelector('[data-camera-check]');
        row.classList.toggle('is-selected', Boolean(signCb && signCb.checked));
        if (camCb) {
            const camLabel = camCb.closest('.ex-sign-row__cam');
            if (camLabel) camLabel.classList.toggle('is-on', camCb.checked);
        }
    }

    function updateSummary() {
        const totalPicked = document.querySelectorAll('[data-sign-check]:checked').length;
        const totalCamera = document.querySelectorAll('[data-camera-check]:checked').length;
        const el = document.getElementById('ex-selection-summary');
        if (el) {
            el.textContent = 'Dipilih: ' + totalPicked + ' soalan · ' + totalCamera + ' kamera';
        }
    }

    function onSignToggle(signCb) {
        const row = signCb.closest('[data-sign-row]');
        const camCb = row ? row.querySelector('[data-camera-check]') : null;
        if (!signCb.checked && camCb) {
            camCb.checked = false;
        }
        if (row) syncRowState(row);
        updateSummary();
    }

    function onCameraToggle(camCb) {
        const row = camCb.closest('[data-sign-row]');
        const signCb = row ? row.querySelector('[data-sign-check]') : null;
        if (camCb.checked && signCb) {
            signCb.checked = true;
        }
        if (row) syncRowState(row);
        updateSummary();
    }

    function pickAll(btn, on) {
        const box = btn.closest('details');
        box.querySelectorAll('[data-sign-row]').forEach(row => {
            const signCb = row.querySelector('[data-sign-check]');
            const camCb = row.querySelector('[data-camera-check]');
            if (signCb) signCb.checked = on;
            if (!on && camCb) camCb.checked = false;
            syncRowState(row);
        });
        updateSummary();
    }

    function pickCameraAll(btn, on) {
        const box = btn.closest('details');
        box.querySelectorAll('[data-sign-row]').forEach(row => {
            const signCb = row.querySelector('[data-sign-check]');
            const camCb = row.querySelector('[data-camera-check]');
            if (!camCb) return;
            camCb.checked = on;
            if (on && signCb) signCb.checked = true;
            syncRowState(row);
        });
        updateSummary();
    }

    toggleType();
    updateSummary();
</script>
@endsection
