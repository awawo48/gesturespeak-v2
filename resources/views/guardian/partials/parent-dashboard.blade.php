{{-- ============================================================
     PORTAL IBU BAPA: RINGKASAN (Figma Ibu Bapa 06 · 298:2 & Ibu Bapa 01 · 217:3)
     Zero Redundancy — Laporan, Anak-anak & Profil each have dedicated pages
     ============================================================ --}}
@if($children->isEmpty())
    {{-- EMPTY STATE (0 CHILDREN — Figma Ibu Bapa 06 · 298:2) --}}
    <div class="sc-parent-page">
        <header class="sc-parent-head">
            <div>
                <h1 class="sc-parent-head__title">Selamat Datang, {{ Auth::user()->name }}!</h1>
                <p class="sc-parent-head__sub">
                    Akaun penjaga anda sudah aktif &mdash; mari sediakan profil anak pertama anda.
                </p>
            </div>
            <span class="duo-pill-sky">
                <i class="fa-solid fa-circle-dot" aria-hidden="true"></i>
                <span>0 Anak Dipautkan &middot; Sedia Bermula</span>
            </span>
        </header>

        <section class="sc-empty-hero-card" aria-label="Mula pautkan profil anak">
            <div class="sc-kiko-tile">
                <img src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}" alt="Maskot Kiko" width="66" height="66" decoding="async">
            </div>

            <h2 class="sc-empty-hero-card__title">Belum Ada Profil Anak Dipautkan</h2>
            <p class="sc-empty-hero-card__sub">
                Mula pantau pembelajaran Bahasa Isyarat Malaysia (BIM) anak anda dengan memilih salah satu daripada dua langkah mudah di bawah.
            </p>

            <div class="sc-empty-actions-grid">
                <div class="sc-empty-action-card sc-empty-action-card--primary">
                    <div class="sc-empty-action-card__head">
                        <span class="sc-parent-kpi__icon sc-parent-kpi__icon--green" aria-hidden="true">
                            <i class="fa-solid fa-user-plus"></i>
                        </span>
                        <span class="duo-pill-green">Paling Mudah &middot; Auto-Paut Guru</span>
                    </div>
                    <h3 class="sc-empty-action-card__title">1. Daftar Anak Baharu</h3>
                    <p class="sc-empty-action-card__desc">
                        Cipta profil anak anda di rumah, pilih watak piksel kegemaran, dan tetapkan PIN 4-digit. Sistem menjana Kod Murid serta memautkan anak secara automatik &amp; seimbang kepada guru aktif.
                    </p>
                    <a href="{{ route('guardian.children.create') }}" class="duo-btn-green duo-btn-block">
                        + TAMBAH ANAK BAHARU
                    </a>
                </div>

                <div class="sc-empty-action-card sc-empty-action-card--sky">
                    <div class="sc-empty-action-card__head">
                        <span class="sc-parent-kpi__icon sc-parent-kpi__icon--sky" aria-hidden="true">
                            <i class="fa-solid fa-link"></i>
                        </span>
                        <span class="duo-pill-sky">Contoh: ADAM-1234</span>
                    </div>
                    <h3 class="sc-empty-action-card__title">2. Sudah Ada Kod Murid?</h3>
                    <p class="sc-empty-action-card__desc">
                        Masukkan Kod Murid yang dikongsi oleh penjaga lain (ibu/bapa) untuk menyambungkan akaun anda dan memantau laporan kemajuan anak yang sama secara serentak.
                    </p>
                    <a href="{{ route('guardian.children.create', ['tab' => 'link']) }}" class="duo-btn-white duo-btn-block">
                        PAUTKAN KOD MURID &rarr;
                    </a>
                </div>
            </div>

            <div class="sc-pdpa-banner" role="note" aria-label="Jaminan privasi PDPA">
                <i class="fa-solid fa-shield-halved sc-pdpa-banner__icon" aria-hidden="true"></i>
                <div>
                    <strong>Privasi kanak-kanak terjaga (PDPA 2010):</strong>
                    Tiada nombor MyKad diperlukan &middot; Video kamera kekal diproses di peranti anda.
                </div>
            </div>
        </section>

        {{-- 3 NUMBERED BENEFIT CARDS (Figma Ibu Bapa 06 · 298:2) --}}
        <section class="sc-benefit-grid" aria-label="Kelebihan Portal Ibu Bapa">
            <article class="sc-benefit-card">
                <span class="sc-benefit-num sc-benefit-num--sky" aria-hidden="true">1</span>
                <div>
                    <h3 class="sc-benefit-card__title">Agihan Guru Automatik</h3>
                    <p class="sc-benefit-card__desc">Anak terus dipautkan kepada guru aktif secara seimbang untuk bimbingan BIM.</p>
                </div>
            </article>

            <article class="sc-benefit-card">
                <span class="sc-benefit-num sc-benefit-num--amber" aria-hidden="true">2</span>
                <div>
                    <h3 class="sc-benefit-card__title">Graf Kemajuan &amp; Kuiz</h3>
                    <p class="sc-benefit-card__desc">Pantau penguasaan isyarat, bintang kuiz, dan nota daripada guru setiap minggu.</p>
                </div>
            </article>

            <article class="sc-benefit-card">
                <span class="sc-benefit-num sc-benefit-num--red" aria-hidden="true">3</span>
                <div>
                    <h3 class="sc-benefit-card__title">Amaran Tidak Aktif &gt; 7 Hari</h3>
                    <p class="sc-benefit-card__desc">Terima peringatan mesra jika anak belum berlatih lebih 7 hari berturut-turut.</p>
                </div>
            </article>
        </section>
    </div>
@else
    {{-- ACTIVE PARENT DASHBOARD (1–5 CHILDREN — Figma Ibu Bapa 01 · 217:3) --}}
    <div class="sc-parent-page" x-data="{ activeId: {{ $firstChildId }} }">
        <header class="sc-parent-head">
            <div>
                <h1 class="sc-parent-head__title">Dashboard Penjaga</h1>
                <p class="sc-parent-head__sub">Pantau kemajuan Bahasa Isyarat anak anda setiap hari</p>
            </div>

            <div class="sc-parent-head__actions">
                @if($atChildLimit)
                    <span class="sc-quota-pill" role="status">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <span>Had Maksimum {{ $totalChildren }} / {{ $maxChildren }} Anak</span>
                    </span>
                @else
                    <a href="{{ route('guardian.children.create') }}" class="duo-btn-green">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Tambah Anak</span>
                    </a>
                @endif
            </div>
        </header>

        {{-- 5-Child Horizontal Switcher Pills (Figma 217:3) --}}
        <nav class="sc-child-switcher" aria-label="Pilih anak untuk dilihat">
            @foreach($children as $child)
                @php
                    $isInactive = (bool) ($child->is_inactive ?? false);
                @endphp
                <button
                    type="button"
                    class="sc-child-pill {{ $isInactive ? 'is-inactive' : '' }}"
                    :class="{ 'is-active': activeId === {{ $child->id }} }"
                    @click="activeId = {{ $child->id }}"
                >
                    <x-sc-avatar :student="$child" :size="36" />
                    <span class="sc-child-pill__meta">
                        <span class="sc-child-pill__name">
                            {{ $child->name }}
                            @if($isInactive)
                                <span class="sc-child-pill__dot" aria-hidden="true"></span>
                            @endif
                        </span>
                        <span class="sc-child-pill__sub">
                            @if($isInactive)
                                {{ $child->inactive_days }}h tidak aktif
                            @else
                                {{ $child->student_code }}
                            @endif
                        </span>
                    </span>
                </button>
            @endforeach
        </nav>

        {{-- Compact Inactivity Alert Strip (> 7 Days) --}}
        @if($inactiveStudents->isNotEmpty())
            <section class="sc-inactive-strip" role="alert" aria-label="Amaran Murid Tidak Aktif Melebihi 7 Hari">
                <div class="sc-inactive-strip__left">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <div>
                        <strong>Amaran Murid Tidak Aktif &gt; 7 Hari:</strong>
                        @foreach($inactiveStudents as $inChild)
                            <span>{{ $inChild->name }} ({{ $inChild->inactive_days }} hari tidak aktif)@if(!$loop->last), @endif</span>
                        @endforeach
                    </div>
                </div>
                <a href="{{ route('guardian.reports', ['child' => $inactiveStudents->first()->id]) }}" class="sc-inactive-strip__btn">
                    Lihat Laporan
                </a>
            </section>
        @endif

        {{-- Per-Child Ringkasan Panels --}}
        @foreach($children as $child)
            @php
                $overallPct = (int) ($child->summary['overall'] ?? 0);
                $doneSigns = (int) collect($child->summary['categories'] ?? [])->sum('done');
                $totalSigns = (int) collect($child->summary['categories'] ?? [])->sum('total');
                $streakDays = (int) ($child->streak_days ?? 0);
                $weeklyBars = $child->weekly_bars ?? [];
                $recentActs = $child->recent_activities ?? collect();
                $teacherObj = $child->teacherReviewer ?? $child->linked_teachers->first();
                $teacherName = $teacherObj?->name ?? 'Guru Kelas BIM';
                $teacherInitials = collect(preg_split('/\s+/', trim($teacherName)) ?: [])->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'CG';
                $weeklyDaysHit = collect($weeklyBars)->filter(fn ($b) => ($b['count'] ?? 0) > 0)->count();
                $daysRemaining = max(0, 7 - $weeklyDaysHit);
            @endphp

            <div x-show="activeId === {{ $child->id }}" @if(!$loop->first) x-cloak @endif class="sc-parent-panel">
                {{-- 4 KPI Cards (Figma 217:3) --}}
                <section class="sc-parent-kpi-4" aria-label="Statistik utama {{ $child->name }}">
                    <article class="sc-parent-kpi">
                        <span class="sc-parent-kpi__icon sc-parent-kpi__icon--orange" aria-hidden="true">
                            <svg class="duo-pixel-flame" width="20" height="22" viewBox="0 0 16 18" fill="none">
                                <rect x="7" y="1" width="2" height="2" fill="#facc15"/>
                                <rect x="6" y="3" width="4" height="2" fill="#f97316"/>
                                <rect x="4" y="5" width="8" height="3" fill="#ea580c"/>
                                <rect x="3" y="8" width="10" height="5" fill="#ea580c"/>
                                <rect x="5" y="7" width="6" height="6" fill="#f97316"/>
                                <rect x="6" y="10" width="4" height="4" fill="#fde047"/>
                                <rect x="4" y="13" width="8" height="2" fill="#c2410c"/>
                                <rect x="6" y="15" width="4" height="2" fill="#9a3412"/>
                            </svg>
                        </span>
                        <div>
                            <div class="sc-parent-kpi__val">{{ $streakDays }} Hari Berturut</div>
                            <div class="sc-parent-kpi__lbl">Rekod aktif harian</div>
                        </div>
                    </article>

                    <article class="sc-parent-kpi">
                        <span class="sc-parent-kpi__icon sc-parent-kpi__icon--amber" aria-hidden="true">
                            <x-sc-icon name="xp-kilat" :size="24" />
                        </span>
                        <div>
                            <div class="sc-parent-kpi__val">{{ $child->stars }} XP</div>
                            <div class="sc-parent-kpi__lbl">Jumlah XP terkumpul</div>
                        </div>
                    </article>

                    <article class="sc-parent-kpi">
                        <span class="sc-parent-kpi__icon sc-parent-kpi__icon--amber" aria-hidden="true">
                            <x-sc-icon name="bintang-kuiz" :size="24" />
                        </span>
                        <div>
                            <div class="sc-parent-kpi__val">{{ $doneSigns }}/{{ $totalSigns }} Isyarat</div>
                            <div class="sc-parent-kpi__lbl">{{ $overallPct }}% katalog dikuasai</div>
                        </div>
                    </article>

                    <article class="sc-parent-kpi">
                        <span class="sc-parent-kpi__icon sc-parent-kpi__icon--green" aria-hidden="true">
                            <i class="fa-solid fa-bullseye"></i>
                        </span>
                        <div>
                            <div class="sc-parent-kpi__val">{{ $child->quiz_avg_pct !== null ? $child->quiz_avg_pct . '%' : $overallPct . '%' }} Ketepatan</div>
                            <div class="sc-parent-kpi__lbl">Purata Kuiz &amp; AI</div>
                        </div>
                    </article>
                </section>

                {{-- 2-Column Main Grid: Left (7-Day Chart + Recent Activity) | Right (Pesanan Cikgu + Sasaran Mingguan) --}}
                <div class="sc-parent-grid-2">
                    <div class="sc-parent-col">
                        {{-- Aktiviti XP 7 Hari Terkini --}}
                        <section class="sc-parent-card" aria-label="Aktiviti 7 Hari Terkini {{ $child->name }}">
                            <div class="sc-parent-card__head">
                                <div>
                                    <h2 class="sc-parent-card__title">Aktiviti XP 7 Hari Terkini</h2>
                                    <p class="sc-parent-card__sub">Isnin hingga Ahad &middot; Sasaran harian 15 XP</p>
                                </div>
                                <span class="duo-pill-amber">
                                    <x-sc-icon name="xp-kilat" :size="14" />
                                    <span>{{ $child->stars }} XP</span>
                                </span>
                            </div>

                            <div class="sc-vchart" role="img" aria-label="Carta bar aktiviti mingguan {{ $child->name }}">
                                @foreach($weeklyBars as $bar)
                                    @php
                                        $barXp = ($bar['count'] ?? 0) * 10;
                                    @endphp
                                    <div class="sc-vchart__col">
                                        <span class="sc-vchart__val">{{ $barXp }}</span>
                                        <div class="sc-vchart__track">
                                            <div
                                                class="sc-vchart__bar {{ ($bar['pct'] ?? 0) >= 95 && $barXp > 0 ? 'is-peak' : (($bar['is_today'] ?? false) ? 'is-today' : '') }}"
                                                style="height: {{ $bar['pct'] ?? 8 }}%;"
                                            ></div>
                                        </div>
                                        <span class="sc-vchart__lbl {{ ($bar['is_today'] ?? false) ? 'is-peak' : '' }}">{{ $bar['label'] ?? '' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </section>

                        {{-- Aktiviti Terkini --}}
                        <section class="sc-parent-card" aria-label="Aktiviti Terkini {{ $child->name }}">
                            <div class="sc-parent-card__head">
                                <h2 class="sc-parent-card__title">Aktiviti Terkini</h2>
                                <a href="{{ route('guardian.reports', ['child' => $child->id]) }}" class="sc-text-link">Lihat Semua Laporan</a>
                            </div>

                            <div class="sc-activity-list">
                                @forelse($recentActs as $act)
                                    <div class="sc-activity-row">
                                        <span class="sc-parent-kpi__icon sc-parent-kpi__icon--{{ $act['tone'] === 'gold' ? 'amber' : $act['tone'] }}" aria-hidden="true">
                                            <x-sc-icon :name="$act['icon']" :size="20" />
                                        </span>
                                        <div class="sc-activity-row__body">
                                            <strong>{{ $act['title'] }}</strong>
                                            <span>{{ $act['ts'] ? $act['ts']->diffForHumans() : 'Baru sahaja' }} &middot; {{ $act['meta'] }}</span>
                                        </div>
                                        <span class="duo-pill-amber">{{ $act['badge'] }}</span>
                                    </div>
                                @empty
                                    <p class="sc-parent-card__sub">Belum ada aktiviti latihan dalam 14 hari lepas. Tekan Mula Latihan Bersama untuk bermula!</p>
                                @endforelse
                            </div>
                        </section>
                    </div>

                    <div class="sc-parent-col">
                        {{-- Pesanan Cikgu --}}
                        <section class="sc-parent-card" aria-label="Pesanan Cikgu untuk {{ $child->name }}">
                            <div class="sc-teacher-msg-head">
                                <span class="sc-teacher-msg-initials" aria-hidden="true">{{ $teacherInitials }}</span>
                                <div>
                                    <h2 class="sc-parent-card__title">Pesanan {{ $teacherName }}</h2>
                                    <p class="sc-parent-card__sub">
                                        {{ $child->teacher_note_updated_at ? $child->teacher_note_updated_at->diffForHumans() : 'Guru Kelas BIM' }}
                                    </p>
                                </div>
                            </div>

                            <div class="sc-teacher-msg-box">
                                <p>
                                    @if($child->teacher_note)
                                        &ldquo;{{ $child->teacher_note }}&rdquo;
                                    @else
                                        &ldquo;Galakkan {{ $child->name }} berlatih 2 isyarat sehari bersama ibu bapa di rumah untuk mengekalkan momentum!&rdquo;
                                    @endif
                                </p>
                                @if($child->assignedCategory)
                                    <span class="duo-pill-sky">Fokus: Unit {{ $child->assignedCategory->name }}</span>
                                @endif
                            </div>

                            <a href="{{ route('guardian.reports', ['child' => $child->id]) }}" class="duo-btn-white duo-btn-block">
                                LIHAT LAPORAN PENUH
                            </a>
                        </section>

                        {{-- Sasaran Mingguan --}}
                        <section class="sc-parent-card" aria-label="Sasaran Mingguan {{ $child->name }}">
                            <div class="sc-parent-card__head">
                                <h2 class="sc-parent-card__title">Sasaran Mingguan</h2>
                                <span class="duo-pill-green">{{ $weeklyDaysHit }}/7 HARI</span>
                            </div>

                            <div class="sc-bar-track">
                                <div class="sc-bar-fill sc-bar-fill--green" style="width: {{ max(8, (int) round(($weeklyDaysHit / 7) * 100)) }}%;"></div>
                            </div>

                            <div class="sc-week-dots" aria-hidden="true">
                                @foreach($weeklyBars as $bar)
                                    @php $hit = ($bar['count'] ?? 0) > 0; @endphp
                                    <div class="sc-week-dot-col">
                                        <span class="sc-week-dot {{ $hit ? 'is-hit' : '' }}">
                                            @if($hit)
                                                <i class="fa-solid fa-check"></i>
                                            @else
                                                {{ mb_substr($bar['label'] ?? '', 0, 1) }}
                                            @endif
                                        </span>
                                        <small>{{ mb_substr($bar['label'] ?? '', 0, 1) }}</small>
                                    </div>
                                @endforeach
                            </div>

                            <div class="sc-kiko-tip-box">
                                <img src="{{ asset('media/brand/mascot/kiko-pixel-happy.svg') }}" alt="Kiko" width="38" height="36">
                                <p>
                                    @if($daysRemaining > 0)
                                        Tinggal {{ $daysRemaining }} hari lagi untuk lengkapkan sasaran mingguan {{ $child->name }}!
                                    @else
                                        Tahniah! {{ $child->name }} berjaya lengkapkan sasaran 7/7 hari minggu ini!
                                    @endif
                                </p>
                            </div>

                            <form action="{{ route('guardian.child.start', $child) }}" method="POST">
                                @csrf
                                <button type="submit" class="duo-btn-green duo-btn-block">
                                    MULA LATIHAN BERSAMA
                                </button>
                            </form>
                        </section>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
