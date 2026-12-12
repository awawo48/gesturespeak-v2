<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="theme-color" content="#ffffff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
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

    @stack('styles')

    @if(file_exists(public_path('css/student-figma-sync.css')))
        <link rel="stylesheet" href="{{ asset('css/student-figma-sync.css') }}?v={{ filemtime(public_path('css/student-figma-sync.css')) }}">
    @endif
    @if(file_exists(public_path('css/guardian-figma-sync.css')))
        <link rel="stylesheet" href="{{ asset('css/guardian-figma-sync.css') }}?v={{ filemtime(public_path('css/guardian-figma-sync.css')) }}">
    @endif
    @if(file_exists(public_path('css/admin-figma-sync.css')))
        <link rel="stylesheet" href="{{ asset('css/admin-figma-sync.css') }}?v={{ filemtime(public_path('css/admin-figma-sync.css')) }}">
    @endif
    @if(file_exists(public_path('css/duolingo-shell.css')))
        <link rel="stylesheet" href="{{ asset('css/duolingo-shell.css') }}?v={{ filemtime(public_path('css/duolingo-shell.css')) }}">
    @endif
    @if(file_exists(public_path('css/mobile-responsive.css')))
        <link rel="stylesheet" href="{{ asset('css/mobile-responsive.css') }}?v={{ filemtime(public_path('css/mobile-responsive.css')) }}">
    @endif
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
                    <span class="duo-nav-pill__icon"><x-sc-icon name="ucapan" :size="22" /></span>
                    <span>Belajar</span>
                </a>
                <a href="{{ route('quiz.index') }}" class="duo-nav-pill {{ request()->routeIs('quiz.*') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><x-sc-icon name="trofi" :size="22" /></span>
                    <span>Kuiz</span>
                </a>
                <a href="{{ route('game.index') }}" class="duo-nav-pill {{ request()->routeIs('game.*') ? 'is-active' : '' }}" title="Penembak Buih Bintang">
                    <span class="duo-nav-pill__icon"><x-sc-icon name="permainan" :size="22" /></span>
                    <span>Permainan</span>
                </a>
                <a href="{{ route('learn.missions') }}" class="duo-nav-pill {{ request()->routeIs('learn.missions') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><x-sc-icon name="xp-kilat" :size="22" /></span>
                    <span>Misi</span>
                </a>
                <a href="{{ route('learn.profile') }}" class="duo-nav-pill {{ request()->routeIs('learn.profile') ? 'is-active' : '' }}">
                    <span class="duo-nav-pill__icon"><x-sc-avatar :student="$currentStudent" :size="24" class="duo-nav-pill__avatar" /></span>
                    <span>Profil</span>
                </a>
            </nav>

            <div class="duo-sidebar__footer duo-sidebar__footer--student">
                <span id="nav-star-count" class="visually-hidden">{{ $currentStudent->stars }}</span>
                <form action="{{ route('student.logout') }}" method="POST">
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
                    <svg class="duo-pixel-flame" width="16" height="18" viewBox="0 0 16 18" fill="none" aria-hidden="true">
                        <rect x="7" y="1" width="2" height="2" fill="#facc15"/>
                        <rect x="6" y="3" width="4" height="2" fill="#f97316"/>
                        <rect x="4" y="5" width="8" height="3" fill="#ea580c"/>
                        <rect x="3" y="8" width="10" height="5" fill="#ea580c"/>
                        <rect x="5" y="7" width="6" height="6" fill="#f97316"/>
                        <rect x="6" y="10" width="4" height="4" fill="#fde047"/>
                        <rect x="4" y="13" width="8" height="2" fill="#c2410c"/>
                        <rect x="6" y="15" width="4" height="2" fill="#9a3412"/>
                    </svg>
                    <span>{{ $mobileStreak }}</span>
                </span>
                <span class="duo-mobile-stat duo-mobile-stat--xp" title="Jumlah XP">
                    <x-sc-icon name="xp-kilat" :size="16" />
                    <span>{{ $currentStudent->stars }}</span>
                </span>
                <form action="{{ route('student.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="duo-mobile-bar__logout" aria-label="{{ $hasAdult ? 'Tamat Mod' : 'Keluar' }}">
                        <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </header>

        <nav class="duo-bottom-tabs" aria-label="Navigasi bawah murid">
            <a href="{{ route('learn.hub') }}" class="duo-bottom-tab {{ request()->routeIs('learn.hub', 'learn.category', 'learn.sign') ? 'is-active' : '' }}">
                <x-sc-icon name="ucapan" :size="20" />
                <span>Belajar</span>
            </a>
            <a href="{{ route('quiz.index') }}" class="duo-bottom-tab {{ request()->routeIs('quiz.*') ? 'is-active' : '' }}">
                <x-sc-icon name="trofi" :size="20" />
                <span>Kuiz</span>
            </a>
            <a href="{{ route('game.index') }}" class="duo-bottom-tab {{ request()->routeIs('game.*') ? 'is-active' : '' }}">
                <x-sc-icon name="permainan" :size="20" />
                <span>Main</span>
            </a>
            <a href="{{ route('learn.missions') }}" class="duo-bottom-tab {{ request()->routeIs('learn.missions') ? 'is-active' : '' }}">
                <x-sc-icon name="xp-kilat" :size="20" />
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

        <nav class="duo-bottom-tabs" aria-label="Navigasi bawah guru">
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

    @if(request()->routeIs('learn.*', 'quiz.*'))
        @include('partials.kiko-mascot')
    @endif

    @stack('scripts')
</body>
</html>
