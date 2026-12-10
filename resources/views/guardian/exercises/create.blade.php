@extends('layouts.app', ['title' => 'Cipta Latihan Baharu - Sign Cilik'])

@section('content')
<header class="sc-portal-header" style="margin-bottom: 18px;">
    <div>
        <a href="{{ route('guardian.exercises.index') }}" class="sc-back-link">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Senarai Tugasan
        </a>
        <div class="sc-portal-header__title-row" style="margin-top: 6px;">
            <x-sc-icon name="buku" :size="30" />
            <h1 class="sc-portal-header__title">Cipta Latihan Baharu</h1>
        </div>
        <p class="sc-portal-header__subtitle">
            Pilih format latihan, tandakan isyarat BIM sasaran dan semak pratonton langsung di sebelah kanan sebelum diterbitkan.
        </p>
    </div>
</header>

@if($errors->any())
    <div class="sc-duo-card" style="border-color: var(--sc-danger); background: var(--sc-danger-soft); margin-bottom: 16px; color: var(--sc-danger-dark);">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

@php
    $oldSignIds = array_map('intval', old('sign_ids', []));
    $oldCameraIds = array_map('intval', old('camera_sign_ids', []));
@endphp

<div class="sc-builder-layout">
    <form method="POST" action="{{ route('guardian.exercises.store') }}" class="sc-duo-card">
        @csrf

        <div class="form-group">
            <label for="exercise-title" class="form-label">Tajuk latihan</label>
            <input
                id="exercise-title"
                type="text"
                name="title"
                class="form-input"
                value="{{ old('title') }}"
                maxlength="120"
                required
                placeholder="Contoh: Kuiz Minggu 3 - Keluarga"
                autocomplete="off"
                oninput="updateLivePreview()"
            >
        </div>

        <div class="form-group">
            <span class="form-label" style="display: block; margin-bottom: 8px;">Jenis latihan</span>
            <div class="sc-ex-type-grid">
                <label class="sc-ex-type-pill">
                    <input type="radio" name="type" value="choice" {{ old('type', 'choice') === 'choice' ? 'checked' : '' }} onchange="toggleType()">
                    <div>
                        <div style="font-weight: 800;">Pilihan Jawapan &amp; Kamera AI</div>
                        <div style="font-size: 0.78rem; font-weight: 600; color: var(--sc-muted); margin-top: 2px;">Murid pilih jawapan atau tunjuk isyarat di kamera.</div>
                    </div>
                </label>
                <label class="sc-ex-type-pill">
                    <input type="radio" name="type" value="spelling" {{ old('type') === 'spelling' ? 'checked' : '' }} onchange="toggleType()">
                    <div>
                        <div style="font-weight: 800;">Mengeja Perkataan</div>
                        <div style="font-size: 0.78rem; font-weight: 600; color: var(--sc-muted); margin-top: 2px;">Murid susun huruf A-Z mengikut video petunjuk.</div>
                    </div>
                </label>
            </div>
        </div>

        <div id="box-choice">
            <div class="ex-summary-bar">
                <div style="font-size: 0.86rem; color: var(--sc-muted); max-width: 54ch;">
                    Pilih sekurang-kurangnya 2 isyarat. Untuk isyarat bertanda <strong>Kamera</strong>, aktifkan suis kamera supaya murid menjawab dengan melakonkan isyarat di hadapan kamera AI.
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
                    <details style="margin-bottom: 12px; border: 2px solid var(--sc-surface-border); border-radius: 14px; padding: 12px 16px; background: #fffdf7;" @if($loop->first) open @endif>
                        <summary style="cursor: pointer; font-weight: 800; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                            <span style="display: inline-flex; align-items: center; gap: 8px; color: var(--sc-navy);">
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
                            <button type="button" class="btn sc-btn-white btn-sm" onclick="pickAll(this, true)">Pilih semua</button>
                            <button type="button" class="btn sc-btn-white btn-sm" onclick="pickAll(this, false)">Kosongkan</button>
                            @if($camReadyInCat > 0)
                                <button type="button" class="btn sc-btn-sky btn-sm" onclick="pickCameraAll(this, true)">
                                    <i class="fa-solid fa-video" aria-hidden="true"></i> Aktifkan kamera AI
                                </button>
                                <button type="button" class="btn sc-btn-white btn-sm" onclick="pickCameraAll(this, false)">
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
                                <div class="ex-sign-row {{ $isPicked ? 'is-selected' : '' }}" data-sign-row data-sign-word="{{ $s->word }}">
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
            <textarea
                id="exercise-words"
                name="words"
                class="form-input"
                rows="6"
                aria-describedby="words-help"
                placeholder="BUKU&#10;AYAH&#10;SEKOLAH"
                oninput="updateLivePreview()"
            >{{ old('words') }}</textarea>
        </div>

        <button type="submit" class="sc-btn-green btn-lg" style="margin-top: 20px;">
            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan &amp; Terbitkan Latihan
        </button>
    </form>

    {{-- STICKY LIVE PREVIEW CARD --}}
    <aside class="sc-duo-card sc-builder-preview" aria-label="Pratonton langsung tugasan">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 12px;">
            <span class="sc-sky-pill" id="preview-type-pill">Pilihan Jawapan</span>
            <span class="sc-green-pill">Pratonton Langsung</span>
        </div>

        <h2 id="preview-title" style="font-family: var(--font-pixel); font-size: 1.3rem; font-weight: 500; color: var(--sc-navy); margin: 0 0 8px;">
            Tajuk Latihan Baharu
        </h2>

        <p style="font-size: 0.84rem; color: var(--sc-muted); margin: 0 0 14px;">
            Begini kad tugasan akan muncul di Pusat Kuiz semua murid dalam kelas anda.
        </p>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 14px;">
            <div style="background: #fffdf7; border: 2px solid var(--sc-surface-border); border-radius: 12px; padding: 10px 12px;">
                <div style="font-size: 0.76rem; font-weight: 800; color: var(--sc-muted);">JUMLAH SOALAN</div>
                <div id="preview-q-count" class="sc-num-pixel" style="font-size: 1.45rem; color: var(--sc-navy);">0</div>
            </div>
            <div style="background: var(--sc-green-soft); border: 2px solid var(--sc-green-border); border-radius: 12px; padding: 10px 12px;">
                <div style="font-size: 0.76rem; font-weight: 800; color: var(--sc-green);">SOALAN KAMERA AI</div>
                <div id="preview-cam-count" class="sc-num-pixel" style="font-size: 1.45rem; color: var(--sc-green);">0</div>
            </div>
        </div>

        <div style="font-size: 0.8rem; font-weight: 800; color: var(--sc-navy); margin-bottom: 8px;">Item Dipilih:</div>
        <div id="preview-chips" style="display: flex; flex-wrap: wrap; gap: 6px; min-height: 44px;">
            <span style="font-size: 0.82rem; color: var(--sc-muted);">Belum ada item dipilih.</span>
        </div>
    </aside>
</div>

<script>
    function toggleType() {
        const checked = document.querySelector('input[name=type]:checked');
        const t = checked ? checked.value : 'choice';
        document.getElementById('box-choice').style.display = t === 'choice' ? '' : 'none';
        document.getElementById('box-spelling').style.display = t === 'spelling' ? '' : 'none';
        updateLivePreview();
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

    function updateLivePreview() {
        const titleInput = document.getElementById('exercise-title');
        const typeChecked = document.querySelector('input[name=type]:checked');
        const mode = typeChecked ? typeChecked.value : 'choice';

        const titleEl = document.getElementById('preview-title');
        if (titleEl) {
            const val = titleInput ? titleInput.value.trim() : '';
            titleEl.textContent = val !== '' ? val : 'Tajuk Latihan Baharu';
        }

        const pillEl = document.getElementById('preview-type-pill');
        const qCountEl = document.getElementById('preview-q-count');
        const camCountEl = document.getElementById('preview-cam-count');
        const chipsEl = document.getElementById('preview-chips');

        if (mode === 'spelling') {
            if (pillEl) pillEl.textContent = 'Mengeja Perkataan';
            const raw = (document.getElementById('exercise-words')?.value || '');
            const words = raw.split(/[\r\n,]+/).map(w => w.trim().toUpperCase()).filter(w => w.length >= 2);
            if (qCountEl) qCountEl.textContent = String(words.length);
            if (camCountEl) camCountEl.textContent = '0';
            if (chipsEl) {
                chipsEl.replaceChildren();
                if (words.length === 0) {
                    const empty = document.createElement('span');
                    empty.style.fontSize = '0.82rem';
                    empty.style.color = 'var(--sc-muted)';
                    empty.textContent = 'Taip perkataan untuk melihat pratonton.';
                    chipsEl.appendChild(empty);
                } else {
                    words.slice(0, 12).forEach(w => {
                        const chip = document.createElement('span');
                        chip.className = 'ex-q-chip';
                        chip.textContent = w;
                        chipsEl.appendChild(chip);
                    });
                }
            }
            return;
        }

        const rows = Array.from(document.querySelectorAll('[data-sign-row]')).filter(r => r.querySelector('[data-sign-check]:checked'));
        const totalPicked = rows.length;
        const totalCamera = rows.filter(r => r.querySelector('[data-camera-check]:checked')).length;

        const summaryEl = document.getElementById('ex-selection-summary');
        if (summaryEl) {
            summaryEl.textContent = 'Dipilih: ' + totalPicked + ' soalan · ' + totalCamera + ' kamera';
        }
        if (pillEl) {
            pillEl.textContent = totalCamera > 0 ? 'Pilihan + Kamera' : 'Pilihan Jawapan';
        }
        if (qCountEl) qCountEl.textContent = String(totalPicked);
        if (camCountEl) camCountEl.textContent = String(totalCamera);

        if (chipsEl) {
            chipsEl.replaceChildren();
            if (rows.length === 0) {
                const empty = document.createElement('span');
                empty.style.fontSize = '0.82rem';
                empty.style.color = 'var(--sc-muted)';
                empty.textContent = 'Pilih sekurang-kurangnya 2 isyarat.';
                chipsEl.appendChild(empty);
            } else {
                rows.slice(0, 12).forEach(r => {
                    const isCam = Boolean(r.querySelector('[data-camera-check]:checked'));
                    const chip = document.createElement('span');
                    chip.className = isCam ? 'ex-q-chip ex-q-chip--cam' : 'ex-q-chip';
                    chip.textContent = (isCam ? 'Kamera: ' : '') + (r.getAttribute('data-sign-word') || '');
                    chipsEl.appendChild(chip);
                });
                if (rows.length > 12) {
                    const more = document.createElement('span');
                    more.className = 'ex-q-chip';
                    more.textContent = '+' + (rows.length - 12) + ' lagi';
                    chipsEl.appendChild(more);
                }
            }
        }
    }

    function onSignToggle(signCb) {
        const row = signCb.closest('[data-sign-row]');
        const camCb = row ? row.querySelector('[data-camera-check]') : null;
        if (!signCb.checked && camCb) {
            camCb.checked = false;
        }
        if (row) syncRowState(row);
        updateLivePreview();
    }

    function onCameraToggle(camCb) {
        const row = camCb.closest('[data-sign-row]');
        const signCb = row ? row.querySelector('[data-sign-check]') : null;
        if (camCb.checked && signCb) {
            signCb.checked = true;
        }
        if (row) syncRowState(row);
        updateLivePreview();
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
        updateLivePreview();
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
        updateLivePreview();
    }

    toggleType();
    updateLivePreview();
</script>
@endsection
