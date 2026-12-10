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
    $activeCat = (string) ($selectedCategory ?? '');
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

{{-- 4 KPI Summary Cards --}}
<div class="adm-kpi-grid">
    <div class="adm-kpi-card">
        <div class="dash-metric-top">
            <span class="adm-kpi-label">Jumlah isyarat</span>
            <span class="dash-metric-icon" aria-hidden="true"><x-sc-icon name="buku" size="22" /></span>
        </div>
        <div class="adm-kpi-val">{{ number_format($sStats['total']) }}</div>
        <div class="dash-metric-sub dash-metric-sub--accent">{{ $categories->count() }} modul kurikulum</div>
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
                    $sampleCount = (int) ($sampleMap[strtoupper($sign->label)] ?? 0);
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
                        @if($sign->video)
                            <span class="adm-pill adm-pill--ok"><span class="adm-dot adm-dot--ok"></span>Ada</span>
                        @else
                            <span class="adm-pill adm-pill--muted"><span class="adm-dot adm-dot--muted"></span>Tiada</span>
                        @endif
                    </td>
                    <td style="font-size: 0.82rem; max-width: 260px; color: var(--adm-text-muted);">
                        {{ Str::limit($sign->instructions, 60) }}
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        <button type="button" class="adm-row-action adm-row-action--sky" command="show-modal" commandfor="edit-sign-{{ $sign->id }}">
                            Edit
                        </button>

                        <dialog id="edit-sign-{{ $sign->id }}" class="adm-dialog" closedby="any" aria-labelledby="edit-sign-title-{{ $sign->id }}" style="text-align: left;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                                <h2 id="edit-sign-title-{{ $sign->id }}" class="adm-card-title">Kemaskini isyarat: {{ $sign->word }}</h2>
                                <button type="button" class="adm-row-action" command="close" commandfor="edit-sign-{{ $sign->id }}" aria-label="Tutup">&times;</button>
                            </div>
                            <form action="{{ route('admin.signs.update', $sign) }}" method="POST">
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

                                <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px;">
                                    <button type="button" class="btn btn-outline btn-sm" command="close" commandfor="edit-sign-{{ $sign->id }}">Batal</button>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan perubahan</button>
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
