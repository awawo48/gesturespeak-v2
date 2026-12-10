@extends('layouts.app', ['title' => 'Laporan Kemajuan & Graf - Portal Ibu Bapa'])

@include('guardian.partials.parent-sidebar-alert')

@section('content')
<div class="sc-parent-page">
    <header class="sc-parent-head">
        <div>
            <h1 class="sc-parent-head__title">Laporan Kemajuan &amp; Graf</h1>
            <p class="sc-parent-head__sub">
                @if($selectedChild)
                    Analisis penguasaan unit BIM &middot; {{ $selectedChild->name }} ({{ $selectedChild->student_code }})
                @else
                    Belum ada profil anak dipautkan untuk paparan laporan.
                @endif
            </p>
        </div>

        @if($selectedChild)
            <div class="sc-report-filters">
                @if($children->count() > 1)
                    <form method="GET" action="{{ route('guardian.reports') }}" class="sc-report-child-form">
                        <input type="hidden" name="range" value="{{ $range }}">
                        <label for="report-child-select" class="visually-hidden">Pilih Anak</label>
                        <select id="report-child-select" name="child" class="sc-report-child-select" onchange="this.form.submit()">
                            @foreach($children as $ch)
                                <option value="{{ $ch->id }}" {{ (int) $ch->id === (int) $selectedChild->id ? 'selected' : '' }}>
                                    {{ $ch->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @else
                    <span class="sc-report-child-chip">
                        <x-sc-avatar :student="$selectedChild" :size="24" />
                        <span>{{ $selectedChild->name }}</span>
                    </span>
                @endif

                <div class="sc-range-pills no-print" role="group" aria-label="Tempoh laporan">
                    <a href="{{ route('guardian.reports', ['child' => $selectedChild->id, 'range' => 7]) }}" class="sc-range-pill {{ $range === 7 ? 'is-active' : '' }}">7 Hari</a>
                    <a href="{{ route('guardian.reports', ['child' => $selectedChild->id, 'range' => 30]) }}" class="sc-range-pill {{ $range === 30 ? 'is-active' : '' }}">30 Hari</a>
                </div>

                <button type="button" onclick="window.print()" class="sc-range-pill no-print" title="Cetak Laporan A4">
                    <i class="fa-solid fa-print" aria-hidden="true" style="margin-right: 6px;"></i> Cetak
                </button>
            </div>
        @endif
    </header>

    @if(! $selectedChild)
        <section class="sc-parent-card sc-parent-empty-inline">
            <img src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}" alt="Kiko" width="68" height="62">
            <h2>Tiada Laporan Lagi</h2>
            <p>Daftar atau pautkan anak terlebih dahulu untuk melihat graf kemajuan dan penguasaan BIM.</p>
            <a href="{{ route('guardian.children.create') }}" class="duo-btn-green">+ Daftar atau Pautkan Anak</a>
        </section>
    @else
        {{-- 3 Top KPI Cards (Figma Ibu Bapa 02 · 217:261) --}}
        <section class="sc-parent-kpi-3" aria-label="Ringkasan statistik laporan">
            <article class="sc-parent-kpi">
                <span class="sc-parent-kpi__icon sc-parent-kpi__icon--sky" aria-hidden="true">
                    <i class="fa-solid fa-chart-simple"></i>
                </span>
                <div>
                    <div class="sc-parent-kpi__lbl">Masa Belajar ({{ $range }} Hari)</div>
                    <div class="sc-parent-kpi__val">{{ $totalMinutes }} Minit</div>
                    <div class="sc-parent-kpi__note sc-parent-kpi__note--green">
                        Purata {{ max(1, (int) round($totalMinutes / 7)) }} minit sehari
                    </div>
                </div>
            </article>

            <article class="sc-parent-kpi">
                <span class="sc-parent-kpi__icon sc-parent-kpi__icon--amber" aria-hidden="true">
                    <x-sc-icon name="xp-kilat" :size="24" />
                </span>
                <div>
                    <div class="sc-parent-kpi__lbl">Jumlah XP Diperoleh</div>
                    <div class="sc-parent-kpi__val">{{ $selectedChild->stars }} XP</div>
                    <div class="sc-parent-kpi__note sc-parent-kpi__note--amber">
                        {{ $selectedChild->stars >= 30 ? 'Sasaran mingguan tercapai' : 'Teruskan kumpul XP harian' }}
                    </div>
                </div>
            </article>

            <article class="sc-parent-kpi">
                <span class="sc-parent-kpi__icon sc-parent-kpi__icon--green" aria-hidden="true">
                    <x-sc-icon name="trofi" :size="24" />
                </span>
                <div>
                    <div class="sc-parent-kpi__lbl">Purata Ketepatan Kuiz</div>
                    <div class="sc-parent-kpi__val">{{ $quizAvgPct !== null ? $quizAvgPct . '%' : ($selectedChild->summary['overall'] ?? 0) . '%' }}</div>
                    <div class="sc-parent-kpi__note sc-parent-kpi__note--green">
                        Tahap {{ max(1, (int) floor(((int) $selectedChild->stars) / 30) + 1) }} &middot; BIM
                    </div>
                </div>
            </article>
        </section>

        {{-- 2-Column Main Analytics Grid --}}
        <div class="sc-parent-grid-2">
            {{-- LEFT: Penguasaan Mengikut Unit BIM + Masa Belajar Mingguan --}}
            <div class="sc-parent-col">
                <section class="sc-parent-card" aria-labelledby="unit-mastery-heading">
                    <div class="sc-parent-card__head">
                        <h2 id="unit-mastery-heading" class="sc-parent-card__title">Penguasaan Mengikut Unit BIM</h2>
                        <span class="duo-pill-green">{{ $totalMasteredSigns }} / {{ $totalCatalogSigns }} ISYARAT</span>
                    </div>

                    <div class="sc-unit-progress-list">
                        @foreach($unitBars as $idx => $u)
                            @php
                                $pct = (int) ($u['percent'] ?? 0);
                                $done = (int) ($u['done'] ?? 0);
                                $tot = (int) ($u['total'] ?? 0);
                                $statusLabel = $pct >= 100 ? 'Selesai' : ($pct >= 50 ? 'Sedang Belajar' : ($pct > 0 ? 'Aktif' : 'Baru Mula'));
                                $tone = $pct >= 100 ? 'green' : ($pct >= 50 ? 'sky' : ($pct > 0 ? 'amber' : 'slate'));
                            @endphp
                            <div class="sc-unit-progress-item">
                                <div class="sc-unit-progress-item__top">
                                    <div class="sc-unit-progress-item__name">
                                        <strong>{{ $u['name'] }}</strong>
                                        <span class="sc-status-tag sc-status-tag--{{ $tone }}">{{ $statusLabel }}</span>
                                    </div>
                                    <div class="sc-unit-progress-item__nums">
                                        <span>{{ $done }} / {{ $tot }} isyarat</span>
                                        <strong>{{ $pct }}%</strong>
                                    </div>
                                </div>
                                <div class="sc-bar-track">
                                    <div class="sc-bar-fill sc-bar-fill--{{ $tone }}" style="width: {{ max(4, min(100, $pct)) }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="sc-parent-card" aria-labelledby="weekly-minutes-heading">
                    <div class="sc-parent-card__head">
                        <div>
                            <h2 id="weekly-minutes-heading" class="sc-parent-card__title">Masa Belajar Mingguan (Minit)</h2>
                            <p class="sc-parent-card__sub">
                                Purata {{ max(1, (int) round($totalMinutes / 7)) }} minit sehari &middot; Konsisten {{ $selectedChild->streak_days }} hari berturut
                            </p>
                        </div>
                        <span class="duo-pill-sky">{{ $totalMinutes }} MINIT</span>
                    </div>

                    <div class="sc-vchart" role="img" aria-label="Graf masa belajar 7 hari terkini">
                        @foreach($dailyMinutes as $bar)
                            <div class="sc-vchart__col">
                                <span class="sc-vchart__val">{{ $bar['minutes'] }}m</span>
                                <div class="sc-vchart__track">
                                    <div
                                        class="sc-vchart__bar {{ $bar['is_peak'] ? 'is-peak' : ($bar['is_today'] ? 'is-today' : '') }}"
                                        style="height: {{ $bar['pct'] }}%;"
                                    ></div>
                                </div>
                                <span class="sc-vchart__lbl {{ $bar['is_peak'] ? 'is-peak' : '' }}">{{ $bar['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- RIGHT: Kekuatan & Cadangan Latihan + Tip Kiko Coach --}}
            <div class="sc-parent-col">
                <section class="sc-parent-card" aria-labelledby="strengths-heading">
                    <h2 id="strengths-heading" class="sc-parent-card__title">Kekuatan &amp; Cadangan Latihan</h2>

                    <div class="sc-insight-group">
                        <p class="sc-insight-group__kicker sc-insight-group__kicker--green">KEKUATAN UTAMA</p>
                        @forelse($strengths as $st)
                            @php
                                $conf = $st->best_confidence ? round($st->best_confidence > 1 ? $st->best_confidence : $st->best_confidence * 100) : 95;
                            @endphp
                            <div class="sc-insight-tile sc-insight-tile--green">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                <div>
                                    <strong>{{ $st->sign?->word ?? 'Isyarat BIM' }}</strong>
                                    <span>Ketepatan AI {{ $conf }}% &middot; {{ $st->sign?->category?->name ?? 'Unit BIM' }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="sc-insight-tile sc-insight-tile--green">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                <div>
                                    <strong>Sedia Mula Berlatih</strong>
                                    <span>Isyarat yang dikuasai oleh {{ $selectedChild->name }} akan dipaparkan di sini.</span>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <div class="sc-insight-group">
                        <p class="sc-insight-group__kicker sc-insight-group__kicker--amber">CADANGAN LATIHAN</p>
                        @forelse($suggestions as $sg)
                            <div class="sc-insight-tile sc-insight-tile--amber">
                                <i class="fa-solid fa-sparkles" aria-hidden="true"></i>
                                <div>
                                    <strong>Isyarat &ldquo;{{ $sg->sign?->word ?? 'BIM' }}&rdquo;</strong>
                                    <span>{{ $sg->sign?->category?->name ?? 'Unit BIM' }} &middot; Dilatih {{ $sg->practice_count }} kali</span>
                                </div>
                            </div>
                        @empty
                            <div class="sc-insight-tile sc-insight-tile--amber">
                                <i class="fa-solid fa-sparkles" aria-hidden="true"></i>
                                <div>
                                    <strong>Cuba Unit Seterusnya</strong>
                                    <span>Galakkan {{ $selectedChild->name }} cuba 2 isyarat baharu hari ini!</span>
                                </div>
                            </div>
                        @endforelse
                    </div>

                </section>

                {{-- Tip Kiko Coach Card (Figma 217:261) --}}
                <section class="sc-kiko-coach-card" aria-label="Tip Kiko Coach">
                    <div class="sc-kiko-coach-card__head">
                        <span class="sc-kiko-coach-card__avatar">
                            <img src="{{ asset('media/brand/mascot/kiko-pixel-coach.svg') }}" alt="Kiko Coach" width="48" height="44">
                        </span>
                        <div>
                            <h3 class="sc-kiko-coach-card__title">Tip Kiko Coach</h3>
                            <p class="sc-kiko-coach-card__sub">Cadangan Peribadi Malam Ini</p>
                        </div>
                    </div>

                    <div class="sc-kiko-coach-card__bubble">
                        Latih 2 isyarat bersama {{ $selectedChild->name }} selama 5 minit malam ini untuk mengekalkan momentum dan menaikkan penguasaan BIM!
                    </div>

                    <form action="{{ route('guardian.child.start', $selectedChild) }}" method="POST" class="no-print">
                        @csrf
                        <button type="submit" class="duo-btn-green duo-btn-block">
                            MULA LATIHAN MALAM INI
                        </button>
                    </form>
                </section>
            </div>
        </div>

        {{-- Unified Quiz & Arcade History Section (Zero Redundancy — replaces separate child report page for parents) --}}
        <div class="sc-parent-grid-2">
            <section class="sc-parent-card" aria-labelledby="quiz-history-heading">
                <div class="sc-parent-card__head">
                    <h2 id="quiz-history-heading" class="sc-parent-card__title">Sejarah Kuiz BIM</h2>
                    <span class="duo-pill-sky">{{ $quizAttempts->count() }} rekod</span>
                </div>

                @if($quizAttempts->isEmpty())
                    <p class="sc-parent-card__sub">Belum ada percubaan kuiz direkodkan untuk {{ $selectedChild->name }}.</p>
                @else
                    <div class="sc-history-list">
                        @foreach($quizAttempts->take(8) as $attempt)
                            @php
                                $aPct = $attempt->total > 0 ? (int) round(($attempt->score / $attempt->total) * 100) : 0;
                            @endphp
                            <div class="sc-history-row">
                                <div>
                                    <strong>{{ $attempt->category?->name ?? 'Kuiz BIM' }}</strong>
                                    <span>{{ $attempt->created_at?->format('d M Y, h:i A') }}</span>
                                </div>
                                <div class="sc-history-row__right">
                                    <span class="sc-status-tag sc-status-tag--{{ $aPct >= 80 ? 'green' : ($aPct >= 50 ? 'sky' : 'amber') }}">
                                        {{ $attempt->score }}/{{ $attempt->total }} ({{ $aPct }}%)
                                    </span>
                                    <span class="duo-pill-amber">+{{ $attempt->stars * 10 }} XP</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="sc-parent-card" aria-labelledby="arcade-history-heading">
                <div class="sc-parent-card__head">
                    <h2 id="arcade-history-heading" class="sc-parent-card__title">Sejarah Permainan Arked BIM</h2>
                    <span class="duo-pill-amber">{{ $gameAttempts->count() }} pusingan</span>
                </div>

                @if($gameAttempts->isEmpty())
                    <p class="sc-parent-card__sub">Belum ada rekod permainan Penembak Buih Bintang lagi.</p>
                @else
                    <div class="sc-history-list">
                        @foreach($gameAttempts->take(8) as $ga)
                            @php
                                $stageName = match ($ga->stage) {
                                    'huruf' => 'Tahap 1: Huruf Pantas',
                                    'nombor' => 'Tahap 2: Nombor Bintang',
                                    'campuran' => 'Tahap 3: Campuran BIM',
                                    default => ucfirst((string) $ga->stage),
                                };
                            @endphp
                            <div class="sc-history-row">
                                <div>
                                    <strong>{{ $stageName }}</strong>
                                    <span>{{ $ga->created_at?->format('d M Y') }} &middot; Kombo {{ $ga->max_combo }}x</span>
                                </div>
                                <div class="sc-history-row__right">
                                    <span class="sc-status-tag sc-status-tag--sky">{{ $ga->score }} mata</span>
                                    <span class="duo-pill-amber">{{ $ga->stars }} Bintang</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    @endif
</div>
@endsection
