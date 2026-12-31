@extends('layouts.admin', ['title' => 'Katalog BIM — Sign Cilik'])

@section('content')
@php
    $sStats = $signStats ?? [
        'total' => $signs->total(),
        'static' => 0,
        'dynamic' => 0,
        'with_video' => 0,
    ];
    $sampleMap = $sampleCountsByLabel ?? [];
    $labelCounts = $labelSignCounts ?? [];
    $activeCat = (string) ($selectedCategory ?? '');
    $activeCategoriesCount = $categories->where('is_active', true)->count();
    $hiddenCategoriesCount = $categories->count() - $activeCategoriesCount;
@endphp

<div class="adm-page-head">
    <div>
        <div class="adm-eyebrow">Kurikulum BIM</div>
        <h1>Katalog &amp; isyarat BIM</h1>
        <p class="adm-page-sub">Senarai isyarat Bahasa Isyarat Malaysia merentasi modul pembelajaran, video rujukan dan panduan jari</p>
    </div>

    <div class="adm-page-actions">
        <a href="{{ route('admin.ai.studio') }}" class="btn btn-sky btn-sm">
            Latih di Studio AI &rarr;
        </a>
    </div>
</div>

@if($errors->any())
    <div class="adm-flash adm-flash--err" role="alert">
        <div>
            <strong>Kemaskini tidak berjaya:</strong>
            <ul style="margin: 4px 0 0; padding-left: 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" class="adm-flash-dismiss" aria-label="Tutup makluman" onclick="this.closest('.adm-flash').remove()">&times;</button>
    </div>
@endif

{{-- 4 KPI Summary Cards --}}
<div class="adm-kpi-grid">
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Jumlah isyarat</span>
            <span class="dash-metric-icon" aria-hidden="true"><x-sc-icon name="buku" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ number_format($sStats['total']) }}</div>
        <div class="dash-metric-sub dash-metric-sub--accent">
            {{ $activeCategoriesCount }}/{{ $categories->count() }} modul aktif
            @if($hiddenCategoriesCount > 0)
                &middot; {{ $hiddenCategoriesCount }} disembunyikan
            @endif
        </div>
    </div>
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Isyarat statik</span>
            <span class="dash-metric-icon dash-metric-icon--emerald" aria-hidden="true"><x-sc-icon name="abjad-nombor" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ number_format($sStats['static']) }}</div>
        <div class="dash-metric-sub dash-metric-sub--pos">Pengecaman bentuk jari KNN</div>
    </div>
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Isyarat dinamik</span>
            <span class="dash-metric-icon" aria-hidden="true"><x-sc-icon name="kamera-ai" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ number_format($sStats['dynamic']) }}</div>
        <div class="dash-metric-sub dash-metric-sub--accent">Pergerakan DTW &amp; urutan</div>
    </div>
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Video rujukan</span>
            <span class="dash-metric-icon dash-metric-icon--amber" aria-hidden="true"><x-sc-icon name="bintang-kuiz" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ number_format($sStats['with_video']) }}</div>
        <div class="dash-metric-sub">Daripada {{ number_format($sStats['total']) }} isyarat</div>
    </div>
</div>

{{-- Module Visibility Toggle Panel --}}
<section class="adm-card" style="margin-bottom: 20px;" aria-labelledby="module-visibility-title">
    <div class="adm-card-head" style="margin-bottom: 8px;">
        <h2 id="module-visibility-title" class="adm-card-title">Keterlihatan Modul Pelajar</h2>
        <span class="adm-mono" style="font-size: 0.82rem; color: var(--adm-text-muted);">{{ $activeCategoriesCount }}/{{ $categories->count() }} aktif</span>
    </div>
    <p style="margin: 0 0 16px; font-size: 0.85rem; color: var(--adm-text-muted); max-width: 72ch;">
        Sembunyikan modul yang belum sedia supaya pelajar tidak melihatnya di hab pembelajaran dan kuiz. Anda masih boleh mengedit isyarat dan memuat naik video di halaman ini.
    </p>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(260px, 100%), 1fr)); gap: 12px;">
        @foreach($categories as $cat)
            <div style="border: 2px solid var(--adm-border-quiet); border-radius: 10px; padding: 12px; display: flex; align-items: center; justify-content: space-between; gap: 12px; min-width: 0; background: {{ $cat->is_active ? 'var(--adm-surface)' : '#f8fafc' }};">
                <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                    <x-sc-category-icon :category="$cat" :size="28" />
                    <div style="min-width: 0;">
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span style="font-weight: 800; color: var(--adm-ink); font-size: 0.88rem;">{{ $cat->name }}</span>
                            @if($cat->is_active)
                                <span class="adm-pill adm-pill--ok"><span class="adm-dot adm-dot--ok"></span>Aktif</span>
                            @else
                                <span class="adm-pill adm-pill--muted"><span class="adm-dot adm-dot--muted"></span>Tersembunyi</span>
                            @endif
                        </div>
                        <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-top: 4px;">
                            <span class="adm-mono">{{ $cat->signs_count }}</span> isyarat &middot; <span class="adm-mono">{{ $cat->video_signs_count ?? 0 }}</span> video
                        </div>
                    </div>
                </div>

                <form action="{{ route('admin.categories.toggle', $cat) }}" method="POST" style="flex-shrink: 0;">
                    @csrf
                    @method('PATCH')
                    @if($cat->is_active)
                        <button type="submit" class="adm-row-action">
                            Sembunyikan <span class="visually-hidden">{{ $cat->name }}</span>
                        </button>
                    @else
                        <button type="submit" class="adm-row-action adm-row-action--ok">
                            Paparkan <span class="visually-hidden">{{ $cat->name }}</span>
                        </button>
                    @endif
                </form>
            </div>
        @endforeach
    </div>
</section>

{{-- Category Filter Pills & Search --}}
<div class="adm-filter-bar">
    <nav class="adm-filter-pills" aria-label="Tapis modul BIM">
        <a href="{{ route('admin.signs', ['search' => $search]) }}" class="adm-filter-pill {{ $activeCat === '' ? 'active' : '' }}" @if($activeCat === '') aria-current="page" @endif>
            Semua Modul
        </a>
        @foreach($categories as $cat)
            <a href="{{ route('admin.signs', ['category' => $cat->id, 'search' => $search]) }}" class="adm-filter-pill {{ $activeCat === (string) $cat->id ? 'active' : '' }}" @if($activeCat === (string) $cat->id) aria-current="page" @endif>
                <span>{{ $cat->name }}</span>
                @if(isset($cat->signs_count))
                    <span class="adm-mono" style="font-size: 0.78rem; opacity: 0.8;">{{ $cat->signs_count }}</span>
                @endif
                @if(! $cat->is_active)
                    <span style="font-size: 0.72rem; opacity: 0.75;">(Tersembunyi)</span>
                @endif
            </a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('admin.signs') }}" style="display: flex; gap: 8px; flex-wrap: wrap;">
        <input type="hidden" name="category" value="{{ $activeCat }}">
        <input
            type="text"
            name="search"
            value="{{ $search }}"
            class="form-input"
            placeholder="Cari isyarat atau label"
            style="width: 220px;"
        >
        <button type="submit" class="btn btn-primary btn-sm">Tapis</button>
    </form>
</div>

<div class="adm-card adm-card-flush" tabindex="0" role="region" aria-label="Senarai isyarat BIM">
    <div class="adm-card-head" style="padding: 16px 20px 12px; margin-bottom: 0; border-bottom: 2px solid var(--adm-hairline);">
        <h2 class="adm-card-title">Senarai Isyarat BIM</h2>
        <span class="adm-mono" style="font-size: 0.82rem; color: var(--adm-text-muted);">{{ $signs->total() }} isyarat</span>
    </div>

    <table class="adm-table">
        <thead>
            <tr>
                <th>Isyarat &amp; label</th>
                <th>Modul</th>
                <th>Jenis</th>
                <th>Sampel AI</th>
                <th>Video</th>
                <th>Panduan jari</th>
                <th style="text-align: right;">Tindakan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($signs as $sign)
                @php
                    $upperLabel = strtoupper(trim((string) $sign->label));
                    $sampleCount = (int) ($sampleMap[$upperLabel] ?? 0);
                    $isLastSignForLabel = ((int) ($labelCounts[$upperLabel] ?? 1)) <= 1;
                    $hasVideoFile = $sign->hasVideo();
                @endphp
                <tr>
                    <td>
                        <div style="font-weight: 800; color: var(--adm-ink);">{{ $sign->word }}</div>
                        <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-top: 4px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                            <span class="adm-code-pill">{{ $sign->label }}</span>
                            @if($sign->meaning_en) <span>&middot; {{ $sign->meaning_en }}</span> @endif
                        </div>
                    </td>
                    <td style="color: var(--adm-text-secondary); font-size: 0.84rem; font-weight: 700;">
                        {{ $sign->category->name }}
                    </td>
                    <td>
                        <span class="adm-type-tag {{ $sign->is_static ? '' : 'adm-type-tag--dynamic' }}">
                            {{ $sign->is_static ? 'Statik' : 'Dinamik' }}
                        </span>
                    </td>
                    <td>
                        @if($sampleCount > 0)
                            <span class="adm-pill adm-pill--ok">
                                <span class="adm-dot adm-dot--ok"></span>
                                <span class="adm-mono">{{ $sampleCount }}</span>
                            </span>
                        @else
                            <span class="adm-pill adm-pill--muted">
                                <span class="adm-dot adm-dot--muted"></span>0
                            </span>
                        @endif
                    </td>
                    <td>
                        @if($hasVideoFile)
                            <span class="adm-pill adm-pill--ok"><span class="adm-dot adm-dot--ok"></span>Ada</span>
                        @else
                            <span class="adm-pill adm-pill--muted"><span class="adm-dot adm-dot--muted"></span>Tiada</span>
                        @endif
                    </td>
                    <td style="font-size: 0.82rem; max-width: 260px; color: var(--adm-text-muted);">
                        {{ Str::limit($sign->instructions, 60) }}
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        <div class="adm-row-actions">
                            <button type="button" class="adm-row-action adm-row-action--sky" command="show-modal" commandfor="edit-sign-{{ $sign->id }}">
                                Edit <span class="visually-hidden">{{ $sign->word }}</span>
                            </button>
                            <button type="button" class="adm-row-action adm-row-action--danger" command="show-modal" commandfor="delete-sign-{{ $sign->id }}">
                                Padam <span class="visually-hidden">{{ $sign->word }}</span>
                            </button>
                        </div>

                        <dialog id="edit-sign-{{ $sign->id }}" class="adm-dialog" closedby="any" aria-labelledby="edit-sign-title-{{ $sign->id }}" style="text-align: left; white-space: normal;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                                <h2 id="edit-sign-title-{{ $sign->id }}" class="adm-card-title">Kemaskini isyarat: {{ $sign->word }}</h2>
                                <button type="button" class="adm-row-action" command="close" commandfor="edit-sign-{{ $sign->id }}" aria-label="Tutup">&times;</button>
                            </div>
                            <form action="{{ route('admin.signs.update', $sign) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')

                                <div class="form-group" style="margin-bottom: 14px;">
                                    <label class="form-label" for="word-{{ $sign->id }}">Perkataan (Bahasa Melayu)</label>
                                    <input type="text" id="word-{{ $sign->id }}" name="word" value="{{ $sign->word }}" class="form-input" style="width: 100%;" required autofocus>
                                </div>

                                <div class="form-group" style="margin-bottom: 14px;">
                                    <label class="form-label" for="meaning-{{ $sign->id }}">Maksud (Bahasa Inggeris)</label>
                                    <input type="text" id="meaning-{{ $sign->id }}" name="meaning_en" value="{{ $sign->meaning_en }}" class="form-input" style="width: 100%;">
                                </div>

                                <div class="form-group" style="margin-bottom: 14px;">
                                    <label class="form-label" for="static-{{ $sign->id }}">Jenis isyarat</label>
                                    <select id="static-{{ $sign->id }}" name="is_static" class="form-select" style="width: 100%;">
                                        <option value="1" {{ $sign->is_static ? 'selected' : '' }}>Statik (pegun)</option>
                                        <option value="0" {{ !$sign->is_static ? 'selected' : '' }}>Dinamik (pergerakan / urutan langkah)</option>
                                    </select>
                                </div>

                                <div class="form-group" style="margin-bottom: 16px;">
                                    <label class="form-label" for="inst-{{ $sign->id }}">Panduan kedudukan jari</label>
                                    <textarea id="inst-{{ $sign->id }}" name="instructions" rows="3" class="form-textarea" style="width: 100%;">{{ $sign->instructions }}</textarea>
                                </div>

                                <div class="form-group" style="margin-bottom: 16px;">
                                    <label class="form-label" for="video-{{ $sign->id }}">Video rujukan (pilihan)</label>
                                    <p id="video-help-{{ $sign->id }}" style="font-size: 0.8rem; color: var(--adm-text-muted); margin: 0 0 8px;">
                                        Muat naik fail MP4, WebM atau MOV (maksimum 25 MB). Biarkan kosong untuk mengekalkan video sedia ada.
                                    </p>
                                    @if($hasVideoFile)
                                        <video controls muted playsinline preload="metadata" style="width: 100%; max-height: 180px; border-radius: 8px; background: #0e2238; margin-bottom: 8px; display: block;" src="{{ $sign->videoUrl() }}"></video>
                                        <div class="adm-mono" style="font-size: 0.78rem; color: var(--adm-text-muted); margin-bottom: 8px; word-break: break-all;">{{ basename((string) parse_url((string) $sign->video, PHP_URL_PATH)) }}</div>
                                        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px; font-size: 0.82rem; color: var(--adm-text-secondary); cursor: pointer;">
                                            <input type="checkbox" name="remove_video" value="1">
                                            <span>Buang video rujukan sedia ada</span>
                                        </label>
                                    @endif
                                    <input
                                        type="file"
                                        id="video-{{ $sign->id }}"
                                        name="video"
                                        accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov"
                                        aria-describedby="video-help-{{ $sign->id }}"
                                        class="form-input"
                                        style="width: 100%; padding: 8px;"
                                    >
                                </div>

                                <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px;">
                                    <button type="button" class="btn btn-outline btn-sm" command="close" commandfor="edit-sign-{{ $sign->id }}">Batal</button>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan perubahan</button>
                                </div>
                            </form>
                        </dialog>

                        <dialog id="delete-sign-{{ $sign->id }}" class="adm-dialog" closedby="any" aria-labelledby="delete-sign-title-{{ $sign->id }}" style="max-width: 440px; text-align: left; white-space: normal;">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px;">
                                <h2 id="delete-sign-title-{{ $sign->id }}" class="adm-card-title">Padam isyarat: {{ $sign->word }}</h2>
                                <button type="button" class="adm-row-action" command="close" commandfor="delete-sign-{{ $sign->id }}" aria-label="Tutup">&times;</button>
                            </div>

                            <p style="margin: 0 0 16px; font-size: 0.9rem; line-height: 1.5; color: var(--adm-text-secondary);">
                                Anda pasti mahu memadam isyarat <strong>{{ $sign->word }}</strong> (<span class="adm-code-pill">{{ $sign->label }}</span>) daripada modul <strong>{{ $sign->category->name }}</strong>? Semua rekod kemajuan pelajar bagi isyarat ini akan turut dipadam dan tindakan ini tidak boleh dibuat asal.
                            </p>

                            <form action="{{ route('admin.signs.delete', $sign) }}" method="POST">
                                @csrf
                                @method('DELETE')

                                @if($sampleCount > 0 && $isLastSignForLabel)
                                    <label style="display: flex; align-items: flex-start; gap: 12px; border: 2px solid var(--adm-border-quiet); border-radius: 8px; padding: 12px; margin-bottom: 16px; cursor: pointer; font-size: 0.85rem; line-height: 1.4; color: var(--adm-ink);">
                                        <input type="checkbox" name="delete_samples" value="1" style="margin-top: 2px; width: 16px; height: 16px; flex-shrink: 0;">
                                        <span>Turut padam {{ $sampleCount }} sampel AI bagi label <span class="adm-code-pill">{{ $sign->label }}</span></span>
                                    </label>
                                @endif

                                <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px;">
                                    <button type="button" class="btn btn-outline btn-sm" command="close" commandfor="delete-sign-{{ $sign->id }}" autofocus>Batal</button>
                                    <button type="submit" class="btn btn-danger btn-sm">Ya, padam</button>
                                </div>
                            </form>
                        </dialog>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 2rem; color: var(--adm-text-muted);">
                        Tiada isyarat dijumpai
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top: 20px;">
    {{ $signs->links() }}
</div>
@endsection
