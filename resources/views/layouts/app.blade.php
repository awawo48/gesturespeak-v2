<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="theme-color" content="#fffdf7">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Sign Cilik">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Sign Cilik - Pembelajaran Bahasa Isyarat Interaktif' }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('media/brand/signcilik-icon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    <!-- Custom Pixel Font (CutePixel) -->
    <link rel="preload" href="{{ asset('fonts/CutePixel.ttf') }}" as="font" type="font/ttf" crossorigin>

    <!-- Google Fonts: Fredoka & Nunito -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Core Design System -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">

    <!-- Alpine.js (Lightweight reactive UI) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>

    @if(request()->routeIs('learn.*', 'quiz.*', 'game.*', 'student.login*') && file_exists(public_path('css/student-figma-sync.css')))
        <link rel="stylesheet" href="{{ asset('css/student-figma-sync.css') }}?v={{ filemtime(public_path('css/student-figma-sync.css')) }}">
    @endif
    @if(request()->routeIs('guardian.*') && file_exists(public_path('css/guardian-figma-sync.css')))
        <link rel="stylesheet" href="{{ asset('css/guardian-figma-sync.css') }}?v={{ filemtime(public_path('css/guardian-figma-sync.css')) }}">
    @endif
    @if(file_exists(public_path('css/duolingo-shell.css')))
        <link rel="stylesheet" href="{{ asset('css/duolingo-shell.css') }}?v={{ filemtime(public_path('css/duolingo-shell.css')) }}">
    @endif
    @if(file_exists(public_path('css/mobile-responsive.css')))
        <link rel="stylesheet" href="{{ asset('css/mobile-responsive.css') }}?v={{ filemtime(public_path('css/mobile-responsive.css')) }}">
    @endif

    @stack('styles')
</head>
@php
    $hasStudent = Auth::guard('student')->check();
    $hasAdult = Auth::guard('web')->check();
    $currentStudent = $hasStudent ? Auth::guard('student')->user() : null;
    $currentUser = $hasAdult ? Auth::guard('web')->user() : null;

    $isFocusedMode = request()->routeIs('learn.sign', 'learn.complete', 'quiz.play', 'quiz.exercise', 'game.play');
    $isStudentPortal = !$isFocusedMode && $hasStudent && request()->routeIs('learn.*', 'quiz.*', 'game.*');
    $isGuardianPortal = !$isFocusedMode && !$isStudentPortal && $hasAdult && request()->routeIs('guardian.*') && !request()->routeIs('guardian.pending');
    $isParentPortal = $isGuardianPortal && $currentUser->isParent();
    $isTeacherPortal = $isGuardianPortal && $currentUser->isTeacher();

    $shellMode = $isFocusedMode
        ? 'focused'
        : ($isStudentPortal
            ? 'student'
            : ($isParentPortal
                ? 'parent'
                : ($isTeacherPortal ? 'teacher' : 'public')));

    $bodyClass = match ($shellMode) {
        'focused' => 'duo-focused',
        'student' => 'duo-shell duo-shell--student',
        'parent' => 'duo-shell duo-shell--parent',
        'teacher' => 'duo-shell duo-shell--teacher',
        default => 'duo-public',
    };

    $logoExists = file_exists(public_path('media/brand/signcilik-logo.svg'));
    $logoUrl = $logoExists
        ? asset('media/brand/signcilik-logo.svg') . '?v=' . filemtime(public_path('media/brand/signcilik-logo.svg'))
        : null;

    $userInitials = 'SC';
    if ($currentUser) {
        $nameParts = preg_split('/\s+/', trim((string) $currentUser->name)) ?: [];
        $built = '';
        foreach (array_slice($nameParts, 0, 2) as $part) {
            $built .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        if ($built !== '') {
            $userInitials = $built;
        }
    }

    $sidebarChildCount = $isParentPortal ? $currentUser->students()->count() : 0;
@endphp
<body class="{{ $bodyClass }}">
    <a href="#main-content" class="skip-link">Langkau ke kandungan utama</a>

    @if($shellMode === 'student')
        {{-- ============================================================
             PORTAL MURID: Fixed 256px Duolingo Left Sidebar + Mobile Bars
             ============================================================ --}}
        <aside class="duo-sidebar" aria-label="Navigasi Portal Murid">
            <div class="duo-sidebar__brand">
                <a href="{{ route('learn.hub') }}" class="duo-sidebar__logo-link">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Sign Cilik" class="duo-sidebar__logo">
                    @else
                        <span class="pixel-brand-fallback">Sign Cilik</span>
                    @endif
                </a>
            </div>

            <nav class="duo-sidebar__nav" aria-label="Menu utama murid">
                <a href="{{ route('learn.hub') }}" class="duo-nav-pill {{ request()->routeIs('learn.hub', 'learn.category', 'learn.sign') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><x-sc-icon name="buku" :size="22" /></span>
                    <span>Belajar</span>
                </a>
                <a href="{{ route('quiz.index') }}" class="duo-nav-pill {{ request()->routeIs('quiz.*') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><x-sc-icon name="kuiz" :size="22" /></span>
                    <span>Kuiz</span>
                </a>
                <a href="{{ route('game.index') }}" class="duo-nav-pill {{ request()->routeIs('game.*') ? 'is-active' : '' }}" title="Penembak Buih Bintang">
                    <span class="duo-nav-pill__icon"><x-sc-icon name="permainan" :size="22" /></span>
                    <span>Permainan</span>
                </a>
                <a href="{{ route('learn.missions') }}" class="duo-nav-pill {{ request()->routeIs('learn.missions') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><x-sc-icon name="misi" :size="22" /></span>
                    <span>Misi</span>
                </a>
                <a href="{{ route('learn.profile') }}" class="duo-nav-pill {{ request()->routeIs('learn.profile') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><x-sc-avatar :student="$currentStudent" :size="24" class="duo-nav-pill__avatar" /></span>
                    <span>Profil</span>
                </a>
            </nav>

            <div class="duo-sidebar__footer duo-sidebar__footer--student">
                <span id="nav-star-count" class="visually-hidden">{{ $currentStudent->stars }}</span>
                <button
                    type="button"
                    class="duo-sound-toggle duo-sound-toggle--sidebar"
                    data-sc-sound-toggle
                    aria-pressed="false"
                    aria-label="Togol bunyi aplikasi"
                    title="Hidupkan atau senyapkan bunyi automatik"
                >
                    <i class="fa-solid fa-volume-high" data-sc-sound-icon aria-hidden="true"></i>
                    <span data-sc-sound-label>Bunyi: Hidup</span>
                </button>
                <form action="{{ route('student.logout') }}" method="POST" data-sc-confirm-logout>
                    @csrf
                    <button type="submit" class="duo-sidebar__logout-subtle">
                        <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                        <span>{{ $hasAdult ? 'Tamat Mod' : 'Keluar' }}</span>
                    </button>
                </form>
            </div>
        </aside>

        @php
            $mobileStreak = isset($streakDays) ? (int) $streakDays : 0;
        @endphp
        <header class="duo-mobile-bar" aria-label="Bar atas murid">
            <a href="{{ route('learn.hub') }}" class="duo-sidebar__logo-link">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Sign Cilik" class="duo-mobile-bar__logo">
                @else
                    <span class="pixel-brand-fallback">Sign Cilik</span>
                @endif
            </a>
            <div class="duo-mobile-bar__right">
                <span class="duo-mobile-stat duo-mobile-stat--streak" title="Hari berturut">
                    <x-sc-icon name="streak" :size="22" />
                    <span>{{ $mobileStreak }}</span>
                </span>
                <span class="duo-mobile-stat duo-mobile-stat--xp" title="Jumlah XP">
                    <x-sc-icon name="xp-kilat" :size="22" />
                    <span>{{ $currentStudent->stars }}</span>
                </span>
                <button
                    type="button"
                    class="duo-sound-toggle duo-sound-toggle--mobile"
                    data-sc-sound-toggle
                    aria-pressed="false"
                    aria-label="Togol bunyi aplikasi"
                    title="Hidupkan atau senyapkan bunyi automatik"
                >
                    <i class="fa-solid fa-volume-high" data-sc-sound-icon aria-hidden="true"></i>
                </button>
                <form action="{{ route('student.logout') }}" method="POST" data-sc-confirm-logout>
                    @csrf
                    <button type="submit" class="duo-mobile-bar__logout" aria-label="{{ $hasAdult ? 'Tamat Mod' : 'Keluar' }}">
                        <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </header>

        <nav class="duo-bottom-tabs" aria-label="Navigasi bawah murid">
            <a href="{{ route('learn.hub') }}" class="duo-bottom-tab {{ request()->routeIs('learn.hub', 'learn.category', 'learn.sign') ? 'is-active' : '' }}">
                <x-sc-icon name="buku" :size="20" />
                <span>Belajar</span>
            </a>
            <a href="{{ route('quiz.index') }}" class="duo-bottom-tab {{ request()->routeIs('quiz.*') ? 'is-active' : '' }}">
                <x-sc-icon name="kuiz" :size="20" />
                <span>Kuiz</span>
            </a>
            <a href="{{ route('game.index') }}" class="duo-bottom-tab {{ request()->routeIs('game.*') ? 'is-active' : '' }}">
                <x-sc-icon name="permainan" :size="20" />
                <span>Main</span>
            </a>
            <a href="{{ route('learn.missions') }}" class="duo-bottom-tab {{ request()->routeIs('learn.missions') ? 'is-active' : '' }}">
                <x-sc-icon name="misi" :size="20" />
                <span>Misi</span>
            </a>
            <a href="{{ route('learn.profile') }}" class="duo-bottom-tab {{ request()->routeIs('learn.profile') ? 'is-active' : '' }}">
                <x-sc-avatar :student="$currentStudent" :size="20" />
                <span>Profil</span>
            </a>
        </nav>

    @elseif($shellMode === 'parent')
        {{-- ============================================================
             PORTAL IBU BAPA: Fixed 256px Duolingo Left Sidebar
             ============================================================ --}}
        <aside class="duo-sidebar" aria-label="Navigasi Portal Ibu Bapa">
            <div class="duo-sidebar__brand">
                <a href="{{ route('guardian.dashboard') }}" class="duo-sidebar__logo-link">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Sign Cilik" class="duo-sidebar__logo">
                    @else
                        <span class="pixel-brand-fallback">Sign Cilik</span>
                    @endif
                </a>
                <div class="duo-sidebar__role-row">
                    <span class="duo-pill-sky">IBU BAPA</span>
                </div>
            </div>

            <nav class="duo-sidebar__nav" aria-label="Menu utama ibu bapa">
                <a href="{{ route('guardian.dashboard') }}" class="duo-nav-pill {{ request()->routeIs('guardian.dashboard') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><i class="fa-solid fa-house" aria-hidden="true"></i></span>
                    <span>RINGKASAN</span>
                </a>
                <a href="{{ route('guardian.reports') }}" class="duo-nav-pill {{ request()->routeIs('guardian.reports', 'guardian.child.show') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span>
                    <span>LAPORAN</span>
                </a>
                <a href="{{ route('guardian.children.index') }}" class="duo-nav-pill {{ request()->routeIs('guardian.children.*') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><i class="fa-solid fa-children" aria-hidden="true"></i></span>
                    <span>ANAK-ANAK</span>
                </a>
                <a href="{{ route('guardian.profile') }}" class="duo-nav-pill {{ request()->routeIs('guardian.profile') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span>
                    <span>PROFIL</span>
                </a>
            </nav>

            <div class="duo-sidebar__alert-slot">@stack('sidebar-alert')</div>

            <div class="duo-sidebar__footer">
                <div class="duo-mini-card">
                    <div class="duo-mini-card__head">
                        <span class="duo-mini-card__initials" aria-hidden="true">{{ $userInitials }}</span>
                        <div class="duo-mini-card__meta">
                            <div class="duo-mini-card__name">{{ $currentUser->name }}</div>
                            <div class="duo-mini-card__sub">
                                @hasSection('sidebar-sub')
                                    @yield('sidebar-sub')
                                @else
                                    {{ $sidebarChildCount }} / 5 Anak
                                @endif
                            </div>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="duo-mini-card__logout">
                            <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                            <span>Log Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <header class="duo-mobile-bar" aria-label="Bar atas ibu bapa">
            <a href="{{ route('guardian.dashboard') }}" class="duo-sidebar__logo-link">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Sign Cilik" class="duo-mobile-bar__logo">
                @else
                    <span class="pixel-brand-fallback">Sign Cilik</span>
                @endif
            </a>
            <div class="duo-mobile-bar__right">
                <span class="duo-mobile-quota-pill">{{ $sidebarChildCount }}/5 Anak</span>
                <span class="duo-pill-sky">IBU BAPA</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="duo-mobile-bar__logout" aria-label="Log Keluar">
                        <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </header>

        <nav class="duo-bottom-tabs duo-bottom-tabs--4" aria-label="Navigasi bawah ibu bapa">
            <a href="{{ route('guardian.dashboard') }}" class="duo-bottom-tab {{ request()->routeIs('guardian.dashboard') ? 'is-active' : '' }}">
                <i class="fa-solid fa-house" aria-hidden="true"></i>
                <span>Ringkasan</span>
            </a>
            <a href="{{ route('guardian.reports') }}" class="duo-bottom-tab {{ request()->routeIs('guardian.reports', 'guardian.child.show') ? 'is-active' : '' }}">
                <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                <span>Laporan</span>
            </a>
            <a href="{{ route('guardian.children.index') }}" class="duo-bottom-tab {{ request()->routeIs('guardian.children.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-children" aria-hidden="true"></i>
                <span>Anak</span>
            </a>
            <a href="{{ route('guardian.profile') }}" class="duo-bottom-tab {{ request()->routeIs('guardian.profile') ? 'is-active' : '' }}">
                <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                <span>Profil</span>
            </a>
        </nav>

    @elseif($shellMode === 'teacher')
        {{-- ============================================================
             PORTAL GURU: Fixed 256px Duolingo Left Sidebar
             ============================================================ --}}
        <aside class="duo-sidebar" aria-label="Navigasi Portal Guru">
            <div class="duo-sidebar__brand">
                <a href="{{ route('guardian.dashboard') }}" class="duo-sidebar__logo-link">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Sign Cilik" class="duo-sidebar__logo">
                    @else
                        <span class="pixel-brand-fallback">Sign Cilik</span>
                    @endif
                </a>
                <div class="duo-sidebar__role-row">
                    <span class="duo-pill-green">GURU</span>
                    <span class="duo-sidebar__school" title="{{ $currentUser->school_name ?: 'Kelas BIM' }}">
                        {{ $currentUser->school_name ?: 'Kelas BIM' }}
                    </span>
                </div>
            </div>

            @php
                $teacherPendingTransfers = \App\Models\StudentTransferRequest::pending()
                    ->where('to_teacher_id', $currentUser->id)
                    ->count();
                $teacherInactiveCount = isset($inactiveStudents)
                    ? $inactiveStudents->count()
                    : $currentUser->students()->get()->filter(function ($st) {
                        $latest = collect([
                            $st->progress()->max('updated_at'),
                            $st->quizAttempts()->max('created_at'),
                            $st->exerciseAttempts()->max('created_at'),
                            $st->gameAttempts()->max('created_at'),
                        ])->filter()->map(fn ($ts) => \Illuminate\Support\Carbon::parse($ts))->max() ?? $st->created_at;
                        return $latest ? $latest->lt(now()->subDays(\App\Http\Controllers\GuardianController::INACTIVITY_DAYS_THRESHOLD)) : true;
                    })->count();
            @endphp
            <nav class="duo-sidebar__nav" aria-label="Menu utama guru">
                <a href="{{ route('guardian.dashboard') }}" class="duo-nav-pill {{ request()->routeIs('guardian.dashboard') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i></span>
                    <span>Kelas Saya</span>
                </a>
                <a href="{{ route('guardian.exercises.index') }}" class="duo-nav-pill {{ request()->routeIs('guardian.exercises.*') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i></span>
                    <span>Tugasan</span>
                </a>
                <a href="{{ route('guardian.teacher.results') }}" class="duo-nav-pill {{ request()->routeIs('guardian.teacher.results', 'guardian.child.show') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><i class="fa-solid fa-chart-line" aria-hidden="true"></i></span>
                    <span>Keputusan</span>
                </a>
                <a href="{{ route('guardian.teacher.notifications') }}" class="duo-nav-pill {{ request()->routeIs('guardian.teacher.notifications') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><i class="fa-solid fa-bell" aria-hidden="true"></i></span>
                    <span style="flex: 1;">Notifikasi</span>
                    @if($teacherInactiveCount > 0)
                        <span class="duo-nav-badge duo-nav-badge--red">{{ $teacherInactiveCount }}</span>
                    @endif
                </a>
                <a href="{{ route('guardian.teacher.link') }}" class="duo-nav-pill {{ request()->routeIs('guardian.teacher.link') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><i class="fa-solid fa-link" aria-hidden="true"></i></span>
                    <span style="flex: 1;">Pautkan Murid</span>
                    @if($teacherPendingTransfers > 0)
                        <span class="duo-nav-badge duo-nav-badge--amber">{{ $teacherPendingTransfers }}</span>
                    @endif
                </a>
                <a href="{{ route('guardian.teacher.slips') }}" class="duo-nav-pill {{ request()->routeIs('guardian.teacher.slips') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><i class="fa-solid fa-id-card" aria-hidden="true"></i></span>
                    <span>Slip Kod</span>
                </a>
                <a href="{{ route('guardian.teacher.profile') }}" class="duo-nav-pill {{ request()->routeIs('guardian.teacher.profile') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><i class="fa-solid fa-user-graduate" aria-hidden="true"></i></span>
                    <span>Profil</span>
                </a>
            </nav>

            <div class="duo-sidebar__alert-slot">@stack('sidebar-alert')</div>

            <div class="duo-sidebar__footer">
                <div class="duo-mini-card">
                    <div class="duo-mini-card__head">
                        <span class="duo-mini-card__initials" aria-hidden="true">{{ $userInitials }}</span>
                        <div class="duo-mini-card__meta">
                            <div class="duo-mini-card__name">{{ $currentUser->name }}</div>
                            <div class="duo-mini-card__sub">{{ $currentUser->school_name ?: 'Kelas BIM' }}</div>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="duo-mini-card__logout">
                            <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                            <span>Log Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <header class="duo-mobile-bar" aria-label="Bar atas guru">
            <a href="{{ route('guardian.dashboard') }}" class="duo-sidebar__logo-link">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Sign Cilik" class="duo-mobile-bar__logo">
                @else
                    <span class="pixel-brand-fallback">Sign Cilik</span>
                @endif
            </a>
            <div class="duo-mobile-bar__right">
                <span class="duo-pill-green">GURU</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="duo-mobile-bar__logout" aria-label="Log Keluar">
                        <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </header>

        <nav class="duo-bottom-tabs duo-bottom-tabs--scroll" id="teacher-mobile-tabs" aria-label="Navigasi bawah guru">
            <a href="{{ route('guardian.dashboard') }}" class="duo-bottom-tab {{ request()->routeIs('guardian.dashboard') ? 'is-active' : '' }}">
                <i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i>
                <span>Kelas</span>
            </a>
            <a href="{{ route('guardian.exercises.index') }}" class="duo-bottom-tab {{ request()->routeIs('guardian.exercises.*') ? 'is-active' : '' }}">
                <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
                <span>Tugasan</span>
            </a>
            <a href="{{ route('guardian.teacher.results') }}" class="duo-bottom-tab {{ request()->routeIs('guardian.teacher.results', 'guardian.child.show') ? 'is-active' : '' }}">
                <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                <span>Keputusan</span>
            </a>
            <a href="{{ route('guardian.teacher.notifications') }}" class="duo-bottom-tab {{ request()->routeIs('guardian.teacher.notifications') ? 'is-active' : '' }}">
                <i class="fa-solid fa-bell" aria-hidden="true"></i>
                <span>Noti</span>
                @if($teacherInactiveCount > 0)
                    <span class="duo-tab-badge duo-tab-badge--red">{{ $teacherInactiveCount }}</span>
                @endif
            </a>
            <button type="button" class="duo-bottom-tab {{ request()->routeIs('guardian.teacher.link', 'guardian.teacher.slips', 'guardian.teacher.profile') ? 'is-active' : '' }}" id="btn-teacher-more-sheet" aria-haspopup="dialog" aria-controls="teacher-mobile-more-sheet" onclick="document.getElementById('teacher-mobile-more-sheet')?.showModal()">
                <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                <span>Lagi</span>
                @if($teacherPendingTransfers > 0)
                    <span class="duo-tab-badge duo-tab-badge--amber">{{ $teacherPendingTransfers }}</span>
                @endif
            </button>
        </nav>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const bar = document.getElementById('teacher-mobile-tabs');
                if (!bar) return;

                const syncFade = () => {
                    const maxScroll = Math.max(0, bar.scrollWidth - bar.clientWidth);
                    bar.classList.toggle('has-fade-left', bar.scrollLeft > 4);
                    bar.classList.toggle('has-fade-right', bar.scrollLeft < maxScroll - 4);
                };

                const activeTab = bar.querySelector('.duo-bottom-tab.is-active');
                if (activeTab && typeof activeTab.scrollIntoView === 'function') {
                    activeTab.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'auto' });
                }

                syncFade();
                bar.addEventListener('scroll', syncFade, { passive: true });
                window.addEventListener('resize', syncFade, { passive: true });
            });
        </script>

        <dialog id="teacher-mobile-more-sheet" class="sc-mobile-sheet" aria-labelledby="teacher-more-sheet-title" closedby="any">
            <div class="sc-mobile-sheet__handle" aria-hidden="true"></div>
            <div class="sc-mobile-sheet__head">
                <h2 id="teacher-more-sheet-title" class="sc-mobile-sheet__title">Menu Guru</h2>
                <button type="button" class="sc-mobile-sheet__close" onclick="this.closest('dialog')?.close()" aria-label="Tutup menu">&times;</button>
            </div>
            <div class="sc-mobile-sheet__links">
                <a href="{{ route('guardian.teacher.link') }}" class="sc-mobile-sheet__link {{ request()->routeIs('guardian.teacher.link') ? 'is-active' : '' }}">
                    <span class="sc-mobile-sheet__link-main">
                        <i class="fa-solid fa-link" aria-hidden="true"></i>
                        <span>Pautkan Murid</span>
                    </span>
                    @if($teacherPendingTransfers > 0)
                        <span class="duo-nav-badge duo-nav-badge--amber">{{ $teacherPendingTransfers }}</span>
                    @endif
                </a>
                <a href="{{ route('guardian.teacher.slips') }}" class="sc-mobile-sheet__link {{ request()->routeIs('guardian.teacher.slips') ? 'is-active' : '' }}">
                    <span class="sc-mobile-sheet__link-main">
                        <i class="fa-solid fa-id-card" aria-hidden="true"></i>
                        <span>Slip Kod Murid</span>
                    </span>
                </a>
                <a href="{{ route('guardian.teacher.profile') }}" class="sc-mobile-sheet__link {{ request()->routeIs('guardian.teacher.profile') ? 'is-active' : '' }}">
                    <span class="sc-mobile-sheet__link-main">
                        <i class="fa-solid fa-user-graduate" aria-hidden="true"></i>
                        <span>Profil Guru</span>
                    </span>
                </a>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="sc-mobile-sheet__logout-form">
                @csrf
                <button type="submit" class="sc-btn-danger-outline duo-btn-block">
                    <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                    <span>Log Keluar</span>
                </button>
            </form>
        </dialog>
        <script>
            (() => {
                const dlg = document.getElementById('teacher-mobile-more-sheet');
                if (!dlg || 'closedBy' in HTMLDialogElement.prototype) return;
                let downOut = false;
                const isOut = (e) => {
                    const r = dlg.getBoundingClientRect();
                    return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                };
                dlg.addEventListener('pointerdown', (e) => { downOut = isOut(e); });
                dlg.addEventListener('pointerup', (e) => { if (downOut && isOut(e)) dlg.close(); });
            })();
        </script>

    @elseif($shellMode === 'public')
        {{-- ============================================================
             PUBLIC / AUTH: Clean 80px White Top Bar
             ============================================================ --}}
        <header class="duo-topbar">
            <div class="duo-topbar__inner">
                <a href="{{ route('home') }}" class="duo-topbar__brand">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Sign Cilik" class="duo-topbar__logo">
                    @else
                        <span class="pixel-brand-fallback">Sign Cilik</span>
                    @endif
                </a>

                <div class="duo-topbar__right">
                    <span class="duo-lang-pill">
                        <i class="fa-solid fa-globe" aria-hidden="true"></i>
                        <span>BAHASA MELAYU</span>
                    </span>

                    @if($hasAdult && $currentUser->isPending())
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="duo-btn-white duo-topbar__login">LOG KELUAR</button>
                        </form>
                    @elseif($hasAdult)
                        <a href="{{ route($currentUser->homeRoute()) }}" class="duo-btn-white duo-topbar__login">
                            PORTAL SAYA
                        </a>
                    @elseif($hasStudent)
                        <a href="{{ route('learn.hub') }}" class="duo-btn-green duo-topbar__login">
                            PUSAT BELAJAR
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="duo-btn-white duo-topbar__login">
                            LOG MASUK
                        </a>
                    @endif
                </div>
            </div>
        </header>
    @endif

    @if(in_array($shellMode, ['student', 'parent', 'teacher'], true))
        <div class="duo-shell-content">
    @endif

    <main class="page-container {{ $shellMode === 'focused' ? 'duo-main-focused' : 'duo-main' }}" id="main-content" tabindex="-1">
        {{-- Flash Messages --}}
        @if(session('success') || session('error') || $errors->any())
            <div class="duo-flash-stack">
                @if(session('success'))
                    <div class="alert alert-success" role="alert">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        <span>{{ session('success') }}</span>
                        <button type="button" class="alert-dismiss" aria-label="Tutup makluman" onclick="this.closest('.alert').remove()">&times;</button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-error" role="alert">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                        <span>{{ session('error') }}</span>
                        <button type="button" class="alert-dismiss" aria-label="Tutup makluman" onclick="this.closest('.alert').remove()">&times;</button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-error" role="alert">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                        <div>
                            @foreach($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                        <button type="button" class="alert-dismiss" aria-label="Tutup makluman" onclick="this.closest('.alert').remove()">&times;</button>
                    </div>
                @endif
            </div>
        @endif

        @yield('content')
    </main>

    @if(in_array($shellMode, ['student', 'parent', 'teacher'], true))
        </div>
    @endif

    @if($shellMode === 'public' && !request()->routeIs('home'))
        <footer class="duo-public-footer">
            <div class="duo-public-footer__inner">
                <span>&copy; {{ date('Y') }} <strong>Sign Cilik</strong> &mdash; Bahasa Isyarat Malaysia (BIM) untuk kanak-kanak, ibu bapa &amp; guru</span>
                <nav class="duo-public-footer__links" aria-label="Pautan pantas">
                    <a href="{{ route('student.login') }}">Masuk Murid</a>
                    <a href="{{ route('login') }}">Log Masuk Dewasa</a>
                    <a href="{{ route('register') }}">Daftar Akaun</a>
                </nav>
            </div>
        </footer>
    @endif

    @if(request()->routeIs('learn.*', 'quiz.*', 'game.*'))
        <script>
            (function () {
                const STORAGE_KEY = 'sc_sound_muted';
                const LEGACY_KEY = 'sc_game_muted';
                @php
                    $isGamePlayRoute = request()->routeIs('game.play');
                    $bgmRelPath = $isGamePlayRoute ? 'media/audio/bgm-game.mp3' : 'media/audio/bgm-kids.mp3';
                    $bgmFullPath = public_path($bgmRelPath);
                    $bgmSrcUrl = asset($bgmRelPath) . (file_exists($bgmFullPath) ? '?v=' . filemtime($bgmFullPath) : '');
                @endphp
                const BGM_TIME_KEY = @json($isGamePlayRoute ? 'sc_bgm_game_time' : 'sc_bgm_time');
                const BGM_DEFAULT_VOL = 0.16;
                const BGM_DUCKED_VOL = 0.05;

                const SFX_MANIFEST = {
                    click: { src: @json(asset('media/audio/sfx/click.mp3')), vol: 0.20 },
                    correct: { src: @json(asset('media/audio/sfx/correct.mp3')), vol: 0.34 },
                    complete: { src: @json(asset('media/audio/sfx/complete.mp3')), vol: 0.36 },
                    wrong: { src: @json(asset('media/audio/sfx/wrong.mp3')), vol: 0.28 },
                    'bubble-pop': { src: @json(asset('media/audio/sfx/bubble-pop.mp3')), vol: 0.32 },
                    combo: { src: @json(asset('media/audio/sfx/combo.mp3')), vol: 0.32 },
                    countdown: { src: @json(asset('media/audio/sfx/countdown.mp3')), vol: 0.28 },
                    'game-over': { src: @json(asset('media/audio/sfx/game-over.mp3')), vol: 0.30 },
                };
                const sfxCache = {};

                function playSfx(name, opts = {}) {
                    if (readMuted()) return;
                    const entry = SFX_MANIFEST[name];
                    if (!entry) return;
                    try {
                        if (!sfxCache[name]) {
                            const tmpl = new Audio(entry.src);
                            tmpl.preload = 'auto';
                            sfxCache[name] = tmpl;
                        }
                        const inst = sfxCache[name].cloneNode(true);
                        const vol = typeof opts?.volume === 'number' ? opts.volume : entry.vol;
                        inst.volume = Math.max(0, Math.min(1, vol));
                        const p = inst.play();
                        if (p && typeof p.catch === 'function') p.catch(() => {});
                    } catch {}
                }

                let bgmBaseVol = BGM_DEFAULT_VOL;
                let bgmDucked = false;
                let bgmUnlockArmed = false;

                const bgmAudio = new Audio(@json($bgmSrcUrl));
                bgmAudio.loop = true;
                bgmAudio.preload = 'auto';
                bgmAudio.volume = bgmBaseVol;

                function applyBgmVolume() {
                    bgmAudio.volume = Math.max(0, Math.min(1, bgmDucked ? Math.min(BGM_DUCKED_VOL, bgmBaseVol) : bgmBaseVol));
                }

                function saveBgmTime() {
                    try {
                        if (Number.isFinite(bgmAudio.currentTime) && bgmAudio.currentTime > 0) {
                            sessionStorage.setItem(BGM_TIME_KEY, String(bgmAudio.currentTime));
                        }
                    } catch {}
                }

                bgmAudio.addEventListener('loadedmetadata', () => {
                    try {
                        const saved = parseFloat(sessionStorage.getItem(BGM_TIME_KEY) || '');
                        if (Number.isFinite(saved) && saved > 0) {
                            const maxT = Number.isFinite(bgmAudio.duration) && bgmAudio.duration > 1
                                ? bgmAudio.duration - 0.25
                                : saved;
                            bgmAudio.currentTime = Math.min(saved, Math.max(0, maxT));
                        }
                    } catch {}
                }, { once: true });

                function disarmBgmUnlock() {
                    if (!bgmUnlockArmed) return;
                    bgmUnlockArmed = false;
                    window.removeEventListener('pointerdown', onFirstGesture, true);
                    window.removeEventListener('keydown', onFirstGesture, true);
                }

                function onFirstGesture() {
                    disarmBgmUnlock();
                    if (!readMuted() && !document.hidden) {
                        playBgm();
                    }
                }

                function armBgmUnlock() {
                    if (bgmUnlockArmed) return;
                    bgmUnlockArmed = true;
                    window.addEventListener('pointerdown', onFirstGesture, true);
                    window.addEventListener('keydown', onFirstGesture, true);
                }

                function playBgm() {
                    if (readMuted() || document.hidden) return Promise.resolve(false);
                    applyBgmVolume();
                    try {
                        const p = bgmAudio.play();
                        if (p && typeof p.then === 'function') {
                            return p.then(() => {
                                disarmBgmUnlock();
                                return true;
                            }).catch(() => {
                                armBgmUnlock();
                                return false;
                            });
                        }
                        disarmBgmUnlock();
                        return Promise.resolve(true);
                    } catch {
                        armBgmUnlock();
                        return Promise.resolve(false);
                    }
                }

                function pauseBgm() {
                    try { bgmAudio.pause(); } catch {}
                }

                function setBgmVolume(v) {
                    const num = Number(v);
                    if (!Number.isFinite(num)) return;
                    bgmBaseVol = Math.max(0, Math.min(1, num));
                    applyBgmVolume();
                }

                function duckBgm(active) {
                    bgmDucked = Boolean(active);
                    applyBgmVolume();
                }

                function readMuted() {
                    try {
                        const val = localStorage.getItem(STORAGE_KEY);
                        if (val !== null) return val === '1';
                        const legacy = localStorage.getItem(LEGACY_KEY);
                        if (legacy === '1') {
                            localStorage.setItem(STORAGE_KEY, '1');
                            return true;
                        }
                    } catch {}
                    return false;
                }

                function syncButtons(muted) {
                    document.querySelectorAll('[data-sc-sound-toggle]').forEach((btn) => {
                        btn.setAttribute('aria-pressed', muted ? 'true' : 'false');
                        btn.classList.toggle('is-muted', muted);
                        btn.setAttribute('aria-label', muted ? 'Bunyi senyap. Tekan untuk hidupkan bunyi' : 'Bunyi hidup. Tekan untuk senyapkan bunyi');
                        const icon = btn.querySelector('[data-sc-sound-icon]');
                        if (icon) {
                            icon.className = muted ? 'fa-solid fa-volume-xmark' : 'fa-solid fa-volume-high';
                        }
                        const label = btn.querySelector('[data-sc-sound-label]');
                        if (label) {
                            label.textContent = muted ? 'Bunyi: Senyap' : 'Bunyi: Hidup';
                        }
                    });
                }

                function setMuted(next) {
                    const muted = Boolean(next);
                    try {
                        localStorage.setItem(STORAGE_KEY, muted ? '1' : '0');
                        localStorage.setItem(LEGACY_KEY, muted ? '1' : '0');
                    } catch {}
                    if (muted) {
                        pauseBgm();
                        duckBgm(false);
                        if ('speechSynthesis' in window) {
                            window.speechSynthesis.cancel();
                        }
                    } else if (!document.hidden) {
                        playBgm();
                    }
                    syncButtons(muted);
                    window.dispatchEvent(new CustomEvent('sc:audio-change', { detail: { muted } }));
                    return muted;
                }

                function speak(text, opts = {}) {
                    const clean = String(text || '').trim();
                    if (!clean) return;
                    const manual = Boolean(opts && opts.manual);
                    if (!manual && readMuted()) return;
                    if (window.Kiko && typeof window.Kiko.speak === 'function') {
                        window.Kiko.speak(clean, { manual });
                        return;
                    }
                    if (!('speechSynthesis' in window)) return;
                    window.speechSynthesis.cancel();
                    const utter = new SpeechSynthesisUtterance(clean);
                    utter.lang = 'ms-MY';
                    utter.rate = 0.92;
                    utter.pitch = 1.0;
                    const voices = window.speechSynthesis.getVoices ? window.speechSynthesis.getVoices() : [];
                    const myVoice = voices.find(v => (v.lang || '').toLowerCase() === 'ms-my')
                        || voices.find(v => (v.lang || '').toLowerCase().startsWith('ms'))
                        || voices.find(v => /malay(?!.*indones)/i.test(v.name || ''));
                    if (myVoice) utter.voice = myVoice;
                    utter.onstart = () => duckBgm(true);
                    utter.onend = () => duckBgm(false);
                    utter.onerror = () => duckBgm(false);
                    window.speechSynthesis.speak(utter);
                }

                window.SignCilikAudio = {
                    isMuted: readMuted,
                    setMuted,
                    toggle() {
                        return setMuted(!readMuted());
                    },
                    syncButtons() {
                        syncButtons(readMuted());
                    },
                    speak,
                    playSfx,
                    duckBgm,
                    bgm: {
                        play: playBgm,
                        pause: pauseBgm,
                        setVolume: setBgmVolume,
                    },
                };

                document.addEventListener('click', (e) => {
                    const toggleBtn = e.target.closest('[data-sc-sound-toggle]');
                    if (toggleBtn) {
                        window.SignCilikAudio.toggle();
                        return;
                    }
                    const uiBtn = e.target.closest('.btn, .duo-btn-emerald, .duo-btn-white, .duo-btn-sky, .duo-nav-item, .option-btn, .duo-stone, .btn-module-cta');
                    if (uiBtn && !uiBtn.disabled) {
                        playSfx('click');
                    }
                });

                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) {
                        saveBgmTime();
                        pauseBgm();
                    } else if (!readMuted()) {
                        playBgm();
                    }
                });

                window.addEventListener('pagehide', () => {
                    saveBgmTime();
                    pauseBgm();
                });

                document.addEventListener('DOMContentLoaded', () => syncButtons(readMuted()));
                syncButtons(readMuted());
                if (!readMuted() && !document.hidden) {
                    playBgm();
                }
            })();
        </script>

        <dialog id="sc-logout-dialog" class="duo-logout-dialog" aria-labelledby="sc-logout-title">
            <div class="duo-logout-dialog__card">
                <h2 id="sc-logout-title" class="duo-logout-dialog__title">Mahu keluar sekarang?</h2>
                <p class="duo-logout-dialog__sub">Kemajuan bintang dan XP kamu sudah disimpan dengan selamat.</p>
                <div class="duo-logout-dialog__actions">
                    <button type="button" id="sc-logout-cancel" class="duo-btn-white duo-logout-dialog__btn">Batal</button>
                    <button type="button" id="sc-logout-confirm" class="duo-btn-emerald duo-logout-dialog__btn">Ya, Keluar</button>
                </div>
            </div>
        </dialog>

        <script>
            (function () {
                const dialog = document.getElementById('sc-logout-dialog');
                const btnCancel = document.getElementById('sc-logout-cancel');
                const btnConfirm = document.getElementById('sc-logout-confirm');
                if (!dialog) return;
                let pendingForm = null;

                document.addEventListener('submit', (e) => {
                    const form = e.target.closest('form[data-sc-confirm-logout]');
                    if (!form || form.dataset.scLogoutConfirmed === '1') return;
                    e.preventDefault();
                    pendingForm = form;
                    if (typeof dialog.showModal === 'function') {
                        dialog.showModal();
                    } else if (window.confirm('Mahu keluar dari akaun murid sekarang?')) {
                        form.dataset.scLogoutConfirmed = '1';
                        form.submit();
                    }
                });

                btnCancel?.addEventListener('click', () => {
                    pendingForm = null;
                    dialog.close();
                });

                btnConfirm?.addEventListener('click', () => {
                    if (!pendingForm) return;
                    pendingForm.dataset.scLogoutConfirmed = '1';
                    dialog.close();
                    pendingForm.submit();
                });

                dialog.addEventListener('click', (e) => {
                    if (e.target === dialog) {
                        pendingForm = null;
                        dialog.close();
                    }
                });
            })();
        </script>
    @endif

    @if(request()->routeIs('learn.*', 'quiz.*'))
        @include('partials.kiko-mascot')
    @endif

    @if(request()->routeIs('home', 'login', 'student.login', 'register'))
        <aside id="sc-pwa-install-bar" class="sc-pwa-install" role="region" aria-label="Pasang aplikasi Sign Cilik" hidden>
            <img src="{{ asset('icon-192.png') }}" alt="" width="36" height="36" class="sc-pwa-install__icon" aria-hidden="true">
            <div class="sc-pwa-install__copy">
                <strong class="sc-pwa-install__title">Pasang aplikasi Sign Cilik</strong>
                <span class="sc-pwa-install__sub">Buka terus dari skrin utama peranti anda</span>
            </div>
            <div class="sc-pwa-install__actions">
                <button type="button" id="sc-pwa-install-btn" class="sc-pwa-install__cta">Pasang aplikasi</button>
                <button type="button" id="sc-pwa-install-close" class="sc-pwa-install__close" aria-label="Tutup cadangan pasang aplikasi">&times;</button>
            </div>
        </aside>
        <style>
            .sc-pwa-install {
                position: fixed;
                inset-inline: 16px;
                inset-block-end: calc(16px + env(safe-area-inset-bottom, 0px));
                z-index: 950;
                max-inline-size: 480px;
                margin-inline: auto;
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 12px 14px;
                background: #ffffff;
                color: #16324f;
                border: 2px solid #cbd9e8;
                border-radius: 10px;
                box-shadow: 0 8px 24px rgba(22, 50, 79, 0.14);
            }
            .sc-pwa-install[hidden] {
                display: none;
            }
            .sc-pwa-install__icon {
                flex-shrink: 0;
                border-radius: 8px;
                image-rendering: pixelated;
            }
            .sc-pwa-install__copy {
                flex: 1;
                min-inline-size: 0;
                display: flex;
                flex-direction: column;
                gap: 2px;
            }
            .sc-pwa-install__title {
                font-size: 0.92rem;
                font-weight: 800;
                line-height: 1.25;
                color: #16324f;
            }
            .sc-pwa-install__sub {
                font-size: 0.8rem;
                font-weight: 600;
                color: #475569;
            }
            .sc-pwa-install__actions {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                flex-shrink: 0;
            }
            .sc-pwa-install__cta {
                min-block-size: 44px;
                padding: 8px 14px;
                border: 2px solid #16324f;
                border-radius: 6px;
                background: #ffe942;
                color: #16324f;
                font: inherit;
                font-size: 0.86rem;
                font-weight: 800;
                cursor: pointer;
                box-shadow: 0 2px 0 #16324f;
                touch-action: manipulation;
                user-select: none;
                -webkit-user-select: none;
                transition: transform 160ms cubic-bezier(0.23, 1, 0.32, 1), background-color 160ms ease, box-shadow 160ms ease;
            }
            .sc-pwa-install__cta:active {
                transform: translateY(2px);
                box-shadow: 0 0 0 #16324f;
            }
            .sc-pwa-install__close {
                min-inline-size: 44px;
                min-block-size: 44px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border: 2px solid #cbd9e8;
                border-radius: 6px;
                background: #ffffff;
                color: #16324f;
                font-size: 1.25rem;
                line-height: 1;
                cursor: pointer;
                touch-action: manipulation;
                user-select: none;
                -webkit-user-select: none;
                transition: transform 160ms cubic-bezier(0.23, 1, 0.32, 1), background-color 160ms ease;
            }
            .sc-pwa-install__close:active {
                transform: scale(0.96);
            }
            .sc-pwa-install__cta:focus-visible,
            .sc-pwa-install__close:focus-visible {
                outline: 3px solid #16324f;
                outline-offset: 3px;
            }
            @media (hover: hover) and (pointer: fine) {
                .sc-pwa-install__cta:hover {
                    background: #ffef6e;
                }
                .sc-pwa-install__close:hover {
                    background: #f1f5f9;
                }
            }
            @media (max-width: 480px) {
                .sc-pwa-install {
                    flex-wrap: wrap;
                }
                .sc-pwa-install__actions {
                    width: 100%;
                    justify-content: flex-end;
                }
            }
        </style>
    @endif

    <script>
        (function () {
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/sw.js').catch(function () {});
                });
            }

            if (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) {
                document.addEventListener('contextmenu', function (e) {
                    if (e.target.closest('input, textarea, [contenteditable="true"]')) return;
                    if (e.target.closest('a, button, img, svg, [role="button"], [role="tab"]')) {
                        e.preventDefault();
                    }
                });
            }

            const bar = document.getElementById('sc-pwa-install-bar');
            const installBtn = document.getElementById('sc-pwa-install-btn');
            const closeBtn = document.getElementById('sc-pwa-install-close');
            if (!bar || !installBtn) return;

            const DISMISS_KEY = 'sc_pwa_install_dismissed';
            const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
            if (isStandalone) return;

            let deferredPrompt = null;

            window.addEventListener('beforeinstallprompt', function (e) {
                e.preventDefault();
                deferredPrompt = e;
                try {
                    if (sessionStorage.getItem(DISMISS_KEY) === '1') return;
                } catch {}
                bar.hidden = false;
            });

            installBtn.addEventListener('click', async function () {
                if (!deferredPrompt) return;
                installBtn.disabled = true;
                try {
                    deferredPrompt.prompt();
                    await deferredPrompt.userChoice;
                } catch {}
                deferredPrompt = null;
                bar.hidden = true;
                installBtn.disabled = false;
            });

            closeBtn?.addEventListener('click', function () {
                bar.hidden = true;
                try { sessionStorage.setItem(DISMISS_KEY, '1'); } catch {}
            });

            window.addEventListener('appinstalled', function () {
                deferredPrompt = null;
                bar.hidden = true;
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
