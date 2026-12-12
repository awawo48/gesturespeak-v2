<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="theme-color" content="#ffffff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Portal pentadbir — Sign Cilik' }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('media/brand/signcilik-icon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="preload" href="{{ asset('fonts/CutePixel.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>

    @stack('styles')
    @if(file_exists(public_path('css/admin-figma-sync.css')))
        <link rel="stylesheet" href="{{ asset('css/admin-figma-sync.css') }}?v={{ filemtime(public_path('css/admin-figma-sync.css')) }}">
    @endif
    @if(file_exists(public_path('css/mobile-responsive.css')))
        <link rel="stylesheet" href="{{ asset('css/mobile-responsive.css') }}?v={{ filemtime(public_path('css/mobile-responsive.css')) }}">
    @endif
</head>
<body class="adm-body" x-data="{ navOpen: false }" @keydown.escape.window="navOpen = false">
    <a href="#main-content" class="skip-link">Langkau ke kandungan utama</a>

    @php
        $adminUser = Auth::guard('web')->user();
        $pendingTeachersBadge = \App\Models\User::where('role', \App\Models\User::ROLE_TEACHER)
            ->where('status', \App\Models\User::STATUS_PENDING)
            ->count();
        $pendingTransfersBadge = \App\Models\StudentTransferRequest::pending()->count();
        $pendingUsersTotalBadge = $pendingTeachersBadge + $pendingTransfersBadge;
        $aiSamplesBadge = \App\Models\GestureSample::count();
        $adminInitial = mb_strtoupper(mb_substr($adminUser->name ?? 'A', 0, 1));
    @endphp

    <div class="adm-mobile-backdrop" :class="{ 'is-open': navOpen }" @click="navOpen = false" aria-hidden="true"></div>

    <div class="adm-shell">
        <aside id="adm-sidebar" class="adm-sidebar" :class="{ 'is-open': navOpen }" aria-label="Menu pentadbir">
            <div class="adm-sidebar-head">
                <a href="{{ route('admin.dashboard') }}" class="adm-brand">
                    <img src="{{ asset('media/brand/signcilik-logo.svg') }}?v={{ filemtime(public_path('media/brand/signcilik-logo.svg')) }}" alt="Sign Cilik" class="adm-brand-logo" style="image-rendering: pixelated;">
                    <span class="adm-brand-pill">
                        <span class="adm-brand-pill-dot" aria-hidden="true"></span>
                        <span>ADMIN</span>
                    </span>
                </a>
                <button type="button" class="adm-mobile-close" @click="navOpen = false" aria-label="Tutup menu">&times;</button>
            </div>

            <nav class="adm-nav" aria-label="Portal pentadbir">
                <div class="adm-nav-group-label">PENGURUSAN</div>

                <a href="{{ route('admin.dashboard') }}" class="adm-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <span class="adm-nav-link-main">
                        <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                        <span>Papan Pemuka</span>
                    </span>
                </a>

                <a href="{{ route('admin.signs') }}" class="adm-nav-link {{ request()->routeIs('admin.signs*') ? 'active' : '' }}" @if(request()->routeIs('admin.signs*')) aria-current="page" @endif>
                    <span class="adm-nav-link-main">
                        <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                        <span>Katalog BIM</span>
                    </span>
                </a>

                <a href="{{ route('admin.users') }}" class="adm-nav-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}" @if(request()->routeIs('admin.users*')) aria-current="page" @endif>
                    <span class="adm-nav-link-main">
                        <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Pengguna</span>
                    </span>
                    @if($pendingTeachersBadge > 0)
                        <span class="adm-nav-count" title="Guru menunggu kelulusan">{{ $pendingTeachersBadge }}</span>
                    @endif
                </a>

                <a href="{{ route('admin.quota') }}" class="adm-nav-link {{ request()->routeIs('admin.quota') ? 'active' : '' }}" @if(request()->routeIs('admin.quota')) aria-current="page" @endif>
                    <span class="adm-nav-link-main">
                        <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 3h5v5"/><path d="M4 20 21 3"/><path d="M21 16v5h-5"/><path d="M15 15l6 6"/><path d="M4 4l5 5"/></svg>
                        <span>Kuota &amp; Pertukaran</span>
                    </span>
                    @if($pendingTransfersBadge > 0)
                        <span class="adm-nav-count" title="Permohonan pertukaran menunggu">{{ $pendingTransfersBadge }}</span>
                    @endif
                </a>

                <a href="{{ route('admin.students') }}" class="adm-nav-link {{ request()->routeIs('admin.students*') ? 'active' : '' }}" @if(request()->routeIs('admin.students*')) aria-current="page" @endif>
                    <span class="adm-nav-link-main">
                        <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 1 0-16 0"/></svg>
                        <span>Pelajar</span>
                    </span>
                </a>

                <a href="{{ route('admin.reports') }}" class="adm-nav-link {{ request()->routeIs('admin.reports') ? 'active' : '' }}" @if(request()->routeIs('admin.reports')) aria-current="page" @endif>
                    <span class="adm-nav-link-main">
                        <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        <span>Laporan</span>
                    </span>
                </a>

                <a href="{{ route('admin.ai.studio') }}" class="adm-nav-link {{ request()->routeIs('admin.ai.*') ? 'active' : '' }}" @if(request()->routeIs('admin.ai.*')) aria-current="page" @endif>
                    <span class="adm-nav-link-main">
                        <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                        <span>Studio AI</span>
                    </span>
                </a>

                <div class="adm-nav-group-label adm-nav-group-label--sub">PAUTAN</div>
                <a href="{{ route('home') }}" class="adm-nav-link adm-nav-link--quiet">
                    <span class="adm-nav-link-main">
                        <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                        <span>Laman Utama</span>
                    </span>
                </a>
            </nav>

            <div class="adm-sidebar-footer">
                <a href="{{ route('admin.ai.studio') }}" class="adm-ai-status-card" aria-label="Enjin AI Aktif — buka Studio AI">
                    <span class="adm-ai-status-head">
                        <span class="adm-ai-status-dot" aria-hidden="true"></span>
                        <span class="adm-ai-status-title">Enjin AI Aktif</span>
                    </span>
                    <span class="adm-ai-status-sub">MediaPipe &middot; <span class="adm-mono">{{ number_format($aiSamplesBadge) }}</span> sampel</span>
                </a>

                <div class="adm-profile" title="{{ $adminUser->email ?? '' }}">
                    <span class="adm-profile-avatar" aria-hidden="true">{{ $adminInitial }}</span>
                    <div class="adm-profile-meta">
                        <div class="adm-profile-name">{{ $adminUser->name ?? 'Pentadbir' }}</div>
                        <div class="adm-profile-role">Pentadbir Utama</div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="adm-logout-btn" title="Log keluar" aria-label="Log keluar">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="adm-main-wrap">
            <header class="adm-mobile-bar">
                <button type="button" class="adm-mobile-menu-btn" @click="navOpen = !navOpen" :aria-expanded="navOpen.toString()" aria-controls="adm-sidebar" aria-label="Buka menu">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <a href="{{ route('admin.dashboard') }}" class="adm-mobile-brand">
                    <img src="{{ asset('media/brand/signcilik-logo.svg') }}?v={{ filemtime(public_path('media/brand/signcilik-logo.svg')) }}" alt="Sign Cilik" style="height: 26px; width: auto; display: block; image-rendering: pixelated;">
                    <span class="adm-brand-pill adm-brand-pill--sm">
                        <span class="adm-brand-pill-dot" aria-hidden="true"></span>
                        <span>ADMIN</span>
                    </span>
                </a>
                <a href="{{ route('admin.ai.studio') }}" class="adm-mobile-studio-link">Studio AI</a>
            </header>

            <div class="adm-topbar">
                <div class="adm-topbar-left">
                    <span class="adm-status">
                        <span class="adm-dot adm-dot--ok" aria-hidden="true"></span>
                        <span>Sistem aktif</span>
                    </span>
                    <span aria-hidden="true" style="color: var(--adm-hairline-strong);">/</span>
                    <span class="adm-topbar-crumb">{{ str_replace(' — Sign Cilik', '', $title ?? 'Portal pentadbir') }}</span>
                </div>
                <div class="adm-topbar-right">
                    <span class="adm-mono" style="color: var(--adm-text-muted); font-size: 0.85rem;">{{ now()->format('d/m/Y') }}</span>
                    @if($pendingTeachersBadge > 0)
                        <a href="{{ route('admin.users', ['role' => 'teacher', 'status' => 'pending']) }}" class="adm-topbar-alert">
                            <span class="adm-dot adm-dot--warn" aria-hidden="true"></span>
                            <span>{{ $pendingTeachersBadge }} guru menunggu</span>
                        </a>
                    @endif
                    @if($pendingTransfersBadge > 0)
                        <a href="{{ route('admin.quota') }}" class="adm-topbar-alert">
                            <span class="adm-dot adm-dot--warn" aria-hidden="true"></span>
                            <span>{{ $pendingTransfersBadge }} pertukaran guru</span>
                        </a>
                    @endif
                    @if(!request()->routeIs('admin.ai.*'))
                        <a href="{{ route('admin.ai.studio') }}" class="adm-topbar-link">Studio AI &rarr;</a>
                    @endif
                </div>
            </div>

            <main class="adm-content" id="main-content" tabindex="-1">
                @if(session('success'))
                    <div class="adm-flash adm-flash--ok" role="alert">
                        <span>{{ session('success') }}</span>
                        <button type="button" class="adm-flash-dismiss" aria-label="Tutup makluman" onclick="this.closest('.adm-flash').remove()">&times;</button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="adm-flash adm-flash--err" role="alert">
                        <span>{{ session('error') }}</span>
                        <button type="button" class="adm-flash-dismiss" aria-label="Tutup makluman" onclick="this.closest('.adm-flash').remove()">&times;</button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>

        <nav class="adm-bottom-tabs" aria-label="Navigasi bawah pentadbir">
            <a href="{{ route('admin.dashboard') }}" class="adm-bottom-tab {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                <span>Utama</span>
            </a>
            <a href="{{ route('admin.signs') }}" class="adm-bottom-tab {{ request()->routeIs('admin.signs*') ? 'is-active' : '' }}">
                <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                <span>Katalog</span>
            </a>
            <a href="{{ route('admin.users') }}" class="adm-bottom-tab {{ request()->routeIs('admin.users*', 'admin.quota', 'admin.students*') ? 'is-active' : '' }}">
                <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Akaun</span>
                @if($pendingUsersTotalBadge > 0)
                    <span class="adm-tab-badge">{{ $pendingUsersTotalBadge }}</span>
                @endif
            </a>
            <a href="{{ route('admin.reports') }}" class="adm-bottom-tab {{ request()->routeIs('admin.reports') ? 'is-active' : '' }}">
                <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                <span>Laporan</span>
            </a>
            <a href="{{ route('admin.ai.studio') }}" class="adm-bottom-tab {{ request()->routeIs('admin.ai.*') ? 'is-active' : '' }}">
                <svg class="adm-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                <span>Studio AI</span>
            </a>
        </nav>
    </div>

    @stack('scripts')
    <script type="module">
        // Feature-detected Invoker Commands polyfill & <dialog closedby="any"> Safari fallback
        if (!('commandForElement' in HTMLButtonElement.prototype)) {
            import('https://esm.run/invokers-polyfill').catch(() => {});
        }
        if (!('closedBy' in HTMLDialogElement.prototype)) {
            const isOutside = (e, dlg) => {
                const r = dlg.getBoundingClientRect();
                return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
            };
            for (const dlg of document.querySelectorAll('dialog[closedby="any"]')) {
                let pressedOutside = false;
                dlg.addEventListener('pointerdown', (e) => { pressedOutside = isOutside(e, dlg); });
                dlg.addEventListener('pointerup', (e) => { if (pressedOutside && isOutside(e, dlg)) dlg.close(); });
            }
        }
    </script>
</body>
</html>
