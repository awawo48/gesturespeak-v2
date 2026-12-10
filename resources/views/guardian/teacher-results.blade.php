@extends('layouts.app', ['title' => 'Keputusan & Nota Bimbingan - Portal Guru'])

@section('content')
<div class="sc-parent-page">
    <header class="sc-parent-head">
        <div>
            <h1 class="sc-parent-head__title">Keputusan &amp; Nota Bimbingan</h1>
            <p class="sc-parent-head__sub">Semak pencapaian tugasan dan hantar nota kerja rumah terus kepada ibu bapa.</p>
        </div>
        <span class="duo-pill-green">Purata Kelas {{ $avgScore }}%</span>
    </header>

    @if($students->isEmpty())
        <section class="sc-parent-card sc-parent-empty-inline">
            <img src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}" alt="Kiko" width="68" height="62">
            <h2>Belum Ada Murid dalam Kelas</h2>
            <p>Murid akan diagihkan secara automatik apabila ibu bapa mendaftar anak, atau mohon pautan melalui Kod Murid.</p>
            <a href="{{ route('guardian.teacher.link') }}" class="duo-btn-sky">Pautkan Kod Murid</a>
        </section>
    @else
        <div class="sc-parent-grid-2">
            {{-- LEFT: Pencapaian Murid List (Figma Guru 04 · 220:371) --}}
            <section class="sc-parent-card" aria-labelledby="pencapaian-murid-heading">
                <div class="sc-parent-card__head">
                    <h2 id="pencapaian-murid-heading" class="sc-parent-card__title">Pencapaian Murid ({{ $students->count() }})</h2>
                    <span class="duo-pill-green">Purata {{ $avgScore }}%</span>
                </div>

                <div class="sc-guru-result-list">
                    @foreach($students->sortByDesc('stars') as $st)
                        @php
                            $pct = (int) ($st->summary['overall'] ?? 0);
                            $done = (int) collect($st->summary['categories'] ?? [])->sum('done');
                            $tot = (int) collect($st->summary['categories'] ?? [])->sum('total');
                            $isSelected = $selectedStudent && (int) $selectedStudent->id === (int) $st->id;
                            $tone = $pct >= 80 ? 'green' : ($pct >= 50 ? 'sky' : 'red');
                        @endphp
                        <a
                            href="{{ route('guardian.teacher.results', ['student' => $st->id]) }}"
                            class="sc-guru-result-item {{ $isSelected ? 'is-selected' : '' }}"
                        >
                            <x-sc-avatar :student="$st" :size="44" />
                            <div class="sc-guru-result-item__body">
                                <div class="sc-guru-result-item__top">
                                    <strong>{{ $st->name }}</strong>
                                    <span class="sc-guru-result-item__xp">
                                        <x-sc-icon name="xp-kilat" :size="14" /> {{ $st->stars }} XP
                                    </span>
                                </div>
                                <div class="sc-bar-track sc-bar-track--sm">
                                    <div class="sc-bar-fill sc-bar-fill--{{ $tone === 'red' ? 'amber' : $tone }}" style="width: {{ max(4, min(100, $pct)) }}%;"></div>
                                </div>
                                <span class="sc-guru-result-item__meta">
                                    {{ $done }}/{{ $tot }} isyarat tepat @if($pct < 50) &middot; Perlu latihan @endif
                                </span>
                            </div>
                            <span class="sc-status-tag sc-status-tag--{{ $tone }}">{{ $pct }}%</span>
                        </a>
                    @endforeach
                </div>
            </section>

            {{-- RIGHT: Ulasan & Kerja Rumah kepada Ibu Bapa (Figma Guru 04 · 220:371) --}}
            @if($selectedStudent)
                @php
                    $selPct = (int) ($selectedStudent->summary['overall'] ?? 0);
                    $linkedParent = $selectedStudent->guardians->first(fn ($g) => $g->role === \App\Models\User::ROLE_PARENT);
                @endphp
                <section class="sc-parent-card" aria-labelledby="ulasan-guru-heading">
                    <div class="sc-guru-note-banner {{ $selPct < 50 ? 'is-warn' : '' }}">
                        <x-sc-avatar :student="$selectedStudent" :size="48" />
                        <div>
                            <h2 id="ulasan-guru-heading" class="sc-guru-note-banner__title">
                                Ulasan &amp; Kerja Rumah untuk {{ $selectedStudent->name }}
                            </h2>
                            <p class="sc-guru-note-banner__sub">
                                Penguasaan keseluruhan: {{ $selPct }}% &middot; {{ $selectedStudent->student_code }}
                            </p>
                        </div>
                    </div>

                    @if($needsReview->isNotEmpty())
                        <div>
                            <span class="sc-field-lbl">Isyarat Perlu Ulang Kaji</span>
                            <div class="sc-chip-wrap">
                                @foreach($needsReview as $nr)
                                    @php
                                        $c = $nr->best_confidence ? round($nr->best_confidence > 1 ? $nr->best_confidence : $nr->best_confidence * 100) : 0;
                                    @endphp
                                    <span class="duo-pill-amber">{{ $nr->sign?->word ?? 'Isyarat' }}@if($c > 0) &middot; {{ $c }}%@endif</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div>
                        <span class="sc-field-lbl">Tag Cadangan Pantas</span>
                        <div class="sc-chip-wrap">
                            <button type="button" class="sc-quick-tag-btn" onclick="appendTeacherTag('Mohon bantu berlatih isyarat Salam di rumah selama 5 minit.')">+ Latih Salam</button>
                            <button type="button" class="sc-quick-tag-btn" onclick="appendTeacherTag('Gunakan Kamera AI untuk semak ketepatan bentuk jari.')">+ Guna Kamera AI</button>
                            <button type="button" class="sc-quick-tag-btn" onclick="appendTeacherTag('Tahniah! Teruskan latihan 5 minit setiap hari.')">+ 5 Minit Harian</button>
                        </div>
                    </div>

                    <form action="{{ route('guardian.child.note', $selectedStudent) }}" method="POST" class="sc-create-form">
                        @csrf

                        <div>
                            <label for="assigned_category_id" class="sc-field-lbl">Modul Fokus Mingguan</label>
                            <select id="assigned_category_id" name="assigned_category_id" class="sc-field-input">
                                <option value="">-- Pilih modul fokus (pilihan) --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ (int) $selectedStudent->assigned_category_id === (int) $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="teacher_note" class="sc-field-lbl">Mesej Bimbingan kepada Ibu Bapa</label>
                            <textarea
                                id="teacher_note"
                                name="teacher_note"
                                rows="4"
                                class="sc-field-input"
                                placeholder="Tulis nota bimbingan atau kerja rumah untuk ibu bapa..."
                            >{{ old('teacher_note', $selectedStudent->teacher_note) }}</textarea>
                        </div>

                        <div class="sc-recipient-bar">
                            <span>Penerima: <strong>{{ $linkedParent ? $linkedParent->name : 'Ibu Bapa (apabila dipautkan)' }}</strong></span>
                            <span class="sc-status-tag sc-status-tag--green">Portal Ibu Bapa</span>
                        </div>

                        <button type="submit" class="duo-btn-sky duo-btn-block">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                            <span>HANTAR KEPADA IBU BAPA</span>
                        </button>
                    </form>

                    <a href="{{ route('guardian.child.show', $selectedStudent) }}" class="duo-btn-white duo-btn-block">
                        Lihat Laporan Terperinci {{ $selectedStudent->name }} &rarr;
                    </a>
                </section>
            @endif
        </div>
    @endif
</div>

@push('scripts')
<script>
    function appendTeacherTag(text) {
        const el = document.getElementById('teacher_note');
        if (!el) return;
        el.value = el.value.trim() ? (el.value.trim() + ' ' + text) : text;
        el.focus();
    }
</script>
@endpush
@endsection
