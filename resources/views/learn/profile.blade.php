@extends('layouts.app', ['title' => 'Profil Murid & Liga - Sign Cilik'])

@section('content')
@php
    $activeAvatarInfo = \App\Models\Student::PIXEL_AVATARS[$currentAvatarKey] ?? \App\Models\Student::PIXEL_AVATARS['adam'];
    $joinedLabel = $student->created_at ? $student->created_at->format('M Y') : now()->format('M Y');
    $daysLeftWeek = max(1, 7 - now()->dayOfWeekIso);
@endphp

<div class="duo-learn-page">
    <div class="duo-learn-layout">
        {{-- MAIN LEFT COLUMN: Sky Profile Banner + 4 Stats + 6 Pixel Avatar Picker + Pencapaian (Figma 212:1636) --}}
        <div class="duo-learn-main">
            @if(session('success'))
                <div class="duo-profile-flash" role="status">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            {{-- Soft Sky Profile Banner (Figma 212:1636) --}}
            <section class="duo-profile-banner" aria-label="Maklumat profil {{ $student->name }}">
                <div class="duo-profile-banner__left">
                    <div class="duo-profile-banner__avatar-box">
                        <img
                            src="{{ asset($activeAvatarInfo['full']) }}"
                            alt="Watak {{ $activeAvatarInfo['name'] }}"
                            width="82"
                            height="82"
                            class="duo-profile-banner__avatar-img"
                        >
                    </div>

                    <div class="duo-profile-banner__meta">
                        <h1 class="duo-profile-banner__name">{{ $student->name }}</h1>
                        <p class="duo-profile-banner__code">{{ $student->student_code }} &middot; Tahap {{ $studentLevel }}</p>
                        <p class="duo-profile-banner__joined">Sertai {{ $joinedLabel }}</p>
                        <span class="duo-profile-banner__class-pill">
                            @if($linkedTeacher)
                                {{ $linkedTeacher->school_name ?: 'Kelas BIM' }} &middot; {{ $linkedTeacher->name }}
                            @else
                                Pelajar Sign Cilik &middot; BIM
                            @endif
                        </span>
                    </div>
                </div>

                <a href="#pilih-watak" class="duo-profile-banner__cta">Tukar Watak</a>
            </section>

            {{-- Statistik 2x2 Grid (Figma 212:1636) --}}
            <section class="duo-profile-section" aria-labelledby="statistik-heading">
                <h2 id="statistik-heading" class="duo-section-head__title">Statistik</h2>

                <div class="duo-stat-grid">
                    <div class="duo-stat-card">
                        <span class="duo-stat-card__icon duo-stat-card__icon--orange" aria-hidden="true">
                            <svg class="duo-pixel-flame" width="22" height="24" viewBox="0 0 16 18" fill="none">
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
                            <div class="duo-stat-card__val">{{ $streakDays }}</div>
                            <div class="duo-stat-card__lbl">Hari berturut</div>
                        </div>
                    </div>

                    <div class="duo-stat-card">
                        <span class="duo-stat-card__icon duo-stat-card__icon--amber" aria-hidden="true">
                            <x-sc-icon name="xp-kilat" :size="24" />
                        </span>
                        <div>
                            <div class="duo-stat-card__val">{{ $student->stars }}</div>
                            <div class="duo-stat-card__lbl">Jumlah XP</div>
                        </div>
                    </div>

                    <div class="duo-stat-card">
                        <span class="duo-stat-card__icon duo-stat-card__icon--amber" aria-hidden="true">
                            <x-sc-icon name="trofi" :size="24" />
                        </span>
                        <div>
                            <div class="duo-stat-card__val">Tahap {{ $studentLevel }}</div>
                            <div class="duo-stat-card__lbl">{{ $leagueTier }}</div>
                        </div>
                    </div>

                    <div class="duo-stat-card">
                        <span class="duo-stat-card__icon duo-stat-card__icon--amber" aria-hidden="true">
                            <x-sc-icon name="bintang-kuiz" :size="24" />
                        </span>
                        <div>
                            <div class="duo-stat-card__val">{{ $masteredCount }} / {{ $totalSigns }}</div>
                            <div class="duo-stat-card__lbl">Isyarat dikuasai</div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Pilih Watak Piksel (6 Interactive Characters — Saves to DB) --}}
            <section id="pilih-watak" class="duo-profile-section" aria-labelledby="pilih-watak-heading">
                <div class="duo-section-head">
                    <h2 id="pilih-watak-heading" class="duo-section-head__title">Pilih Watak Piksel</h2>
                    <span class="duo-section-head__kicker">Aktif: {{ $activeAvatarInfo['name'] }}</span>
                </div>

                <form action="{{ route('learn.profile.avatar') }}" method="POST" class="duo-avatar-picker-grid">
                    @csrf
                    @method('PATCH')

                    @foreach($avatarKeys as $avKey)
                        @php
                            $av = \App\Models\Student::PIXEL_AVATARS[$avKey];
                            $isSelected = $currentAvatarKey === $avKey;
                        @endphp
                        <button
                            type="submit"
                            name="avatar"
                            value="{{ $avKey }}"
                            class="duo-avatar-option {{ $isSelected ? 'is-selected' : '' }}"
                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                            title="Pilih watak {{ $av['name'] }}"
                        >
                            @if($isSelected)
                                <span class="duo-avatar-option__check" aria-hidden="true">
                                    <i class="fa-solid fa-check"></i>
                                </span>
                            @endif
                            <img
                                src="{{ asset($av['full']) }}"
                                alt="{{ $av['name'] }}"
                                width="56"
                                height="62"
                                class="duo-avatar-option__img"
                            >
                            <span class="duo-avatar-option__name">{{ $av['name'] }}</span>
                        </button>
                    @endforeach
                </form>
            </section>

            {{-- Pencapaian (Achievements — Figma 212:1636) --}}
            <section class="duo-profile-section" aria-labelledby="pencapaian-heading">
                <div class="duo-section-head">
                    <h2 id="pencapaian-heading" class="duo-section-head__title">Pencapaian</h2>
                    <span class="duo-section-head__sub">{{ $completedAchievements }} daripada {{ count($achievements) }} selesai</span>
                </div>

                <div class="duo-achievement-box">
                    @foreach($achievements as $ach)
                        <div class="duo-achievement-row">
                            <span class="duo-achievement-row__icon duo-achievement-row__icon--{{ $ach['tone'] }}" aria-hidden="true">
                                <x-sc-icon :name="$ach['icon']" :size="28" />
                            </span>

                            <div class="duo-achievement-row__body">
                                <div class="duo-achievement-row__top">
                                    <strong class="duo-achievement-row__title">{{ $ach['title'] }}</strong>
                                    @if($ach['done'])
                                        <span class="duo-pill-emerald">Selesai</span>
                                    @else
                                        <span class="duo-achievement-row__count">{{ $ach['current'] }} / {{ $ach['target'] }}</span>
                                    @endif
                                </div>
                                <p class="duo-achievement-row__desc">{{ $ach['desc'] }}</p>
                                <div class="duo-progress-track duo-progress-track--sm">
                                    <div
                                        class="duo-progress-fill duo-progress-fill--{{ $ach['done'] ? 'emerald' : $ach['tone'] }}"
                                        style="width: {{ max(6, min(100, $ach['percent'])) }}%;"
                                    ></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- RIGHT STICKY RAIL (326px): Bare Stats + Liga Kelas (Top 5) + Zon Naik Liga (Figma 212:1636) --}}
        <aside class="duo-learn-rail" aria-label="Status dan Liga Kelas">
            {{-- Bare Status Counters (NO hearts!) --}}
            <div class="duo-bare-stats" aria-label="Rekod semasa">
                <div class="duo-bare-stat duo-bare-stat--streak" title="Hari berturut berlatih">
                    <svg class="duo-pixel-flame" width="22" height="24" viewBox="0 0 16 18" fill="none" aria-hidden="true">
                        <rect x="7" y="1" width="2" height="2" fill="#facc15"/>
                        <rect x="6" y="3" width="4" height="2" fill="#f97316"/>
                        <rect x="4" y="5" width="8" height="3" fill="#ea580c"/>
                        <rect x="3" y="8" width="10" height="5" fill="#ea580c"/>
                        <rect x="5" y="7" width="6" height="6" fill="#f97316"/>
                        <rect x="6" y="10" width="4" height="4" fill="#fde047"/>
                        <rect x="4" y="13" width="8" height="2" fill="#c2410c"/>
                        <rect x="6" y="15" width="4" height="2" fill="#9a3412"/>
                    </svg>
                    <span class="duo-bare-stat__val">{{ $streakDays }}</span>
                </div>
                <div class="duo-bare-stat duo-bare-stat--xp" title="Jumlah XP dikumpul">
                    <x-sc-icon name="xp-kilat" :size="22" />
                    <span class="duo-bare-stat__val">{{ $student->stars }}</span>
                </div>
            </div>

            {{-- Liga Kelas Card (Top 5) --}}
            <section class="duo-rail-card duo-league-full-card" aria-labelledby="liga-kelas-heading">
                <div class="duo-league-full-card__head">
                    <span class="duo-league-full-card__trophy" aria-hidden="true">
                        <x-sc-icon name="trofi" :size="22" />
                    </span>
                    <div>
                        <h2 id="liga-kelas-heading" class="duo-rail-card__title">
                            Liga Kelas{{ $linkedTeacher ? ' ' . $linkedTeacher->name : '' }}
                        </h2>
                        <p class="duo-league-full-card__sub">{{ $leagueTier }} &middot; {{ $daysLeftWeek }} hari lagi</p>
                    </div>
                </div>

                <ol class="duo-league-list">
                    @foreach($leagueRows as $idx => $leagueStudent)
                        @php
                            $rank = $idx + 1;
                            $isMe = (int) $leagueStudent->id === (int) $student->id;
                        @endphp
                        <li class="duo-league-item {{ $isMe ? 'is-me' : '' }}">
                            <span class="duo-league-rank duo-league-rank--{{ min(4, $rank) }}">{{ $rank }}</span>
                            <x-sc-avatar :student="$leagueStudent" :size="26" class="duo-league-avatar" />
                            <span class="duo-league-name">{{ $leagueStudent->name }}</span>
                            <span class="duo-league-xp">{{ $leagueStudent->stars }} XP</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Zon Naik Liga Motivational Kiko Card --}}
            <section class="duo-rail-card duo-promo-zone-card" aria-label="Status Zon Naik Liga">
                <div class="duo-promo-zone-card__row">
                    <span class="duo-promo-zone-card__kiko" aria-hidden="true">
                        <img
                            src="{{ asset('media/brand/mascot/kiko-pixel-trophy.svg') }}"
                            alt="Kiko Trofi"
                            width="54"
                            height="50"
                        >
                    </span>
                    <div class="duo-promo-zone-card__copy">
                        <span class="duo-promo-zone-card__pill">Zon Naik Liga &middot; #{{ $myRank }}</span>
                        <h3 class="duo-promo-zone-card__title">Hebat, {{ $student->name }}!</h3>
                        <p class="duo-promo-zone-card__sub">
                            @if($xpToFirst > 0 && $leader)
                                Kumpul {{ $xpToFirst }} XP lagi untuk pintas {{ $leader->name }} ke tempat #1.
                            @else
                                Awak sedang mendahului tempat #1 minggu ini! Teruskan berlatih!
                            @endif
                        </p>
                    </div>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
