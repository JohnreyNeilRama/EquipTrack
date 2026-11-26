{{-- Shared shell for authenticated Department pages --}}
@php
    $d = auth('dept')->user();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
        // iPhone / iPad Safari zooms the page in when a field or dropdown with
        // text under 16px is tapped. maximum-scale stops that zoom; Safari
        // still lets people pinch-zoom. Other phones don't auto-zoom, so they
        // keep the plain viewport (and pinch-zoom) unchanged.
        (function () {
            var ua = navigator.userAgent;
            var iOS = /iPad|iPhone|iPod/.test(ua) || (ua.indexOf('Macintosh') !== -1 && navigator.maxTouchPoints > 1);
            if (iOS) {
                document.querySelector('meta[name="viewport"]')
                    .setAttribute('content', 'width=device-width, initial-scale=1.0, maximum-scale=1.0');
            }
        })();
    </script>
    <title>@yield('title', 'EquipTrack - Department')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}?v={{ filemtime(public_path('images/favicon.png')) }}">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon.png') }}?v={{ filemtime(public_path('images/favicon.png')) }}">
    <link rel="stylesheet" href="{{ asset('css/global.css') }}?v={{ filemtime(public_path('css/global.css')) }}">
    <link rel="stylesheet" href="{{ asset('user/css/usernotifications.css') }}">
    @stack('css')
    {{-- Page title + subtitle, the same on every Department page --}}
    <link rel="stylesheet" href="{{ asset('css/page-header.css') }}?v={{ filemtime(public_path('css/page-header.css')) }}">
    {{-- Search + filters card above every table (shared with Admin) --}}
    <link rel="stylesheet" href="{{ asset('css/filter-card.css') }}?v={{ filemtime(public_path('css/filter-card.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/navbar.css') }}">
    {{-- Phones: slide-in menu, full-width pages and compact top bar (shared
         with the User and Admin layouts), then the staff pages' phone rules
         (tables as cards, search and filter cards; shared with Admin) --}}
    <link rel="stylesheet" href="{{ asset('css/mobile-shell.css') }}?v={{ filemtime(public_path('css/mobile-shell.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/mobile-staff.css') }}?v={{ filemtime(public_path('css/mobile-staff.css')) }}">
    {{-- Popup messages (success, error, warning, info), above every modal form --}}
    <link rel="stylesheet" href="{{ asset('css/toast.css') }}?v={{ filemtime(public_path('css/toast.css')) }}">
    <link rel="stylesheet" href="{{ asset('vendor/fonts/inter/inter.css') }}?v=5.3.0">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}?v=6.4.0">
    <script>
        (function() {
            if (localStorage.getItem('dept-dashboard-theme') === 'dark') {
                document.documentElement.classList.add('dark-theme');
            }
        })();
    </script>
</head>
<body data-avatar-key="dept-avatar-src" data-theme-key="dept-dashboard-theme">
    <aside class="sidebar" id="appSidebar">
        <div class="sidebar-logo">
            <img src="{{ asset('images/EquipTrack_logo.png') }}" alt="EquipTrack Logo" class="sidebar-logo-img">
            <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close menu">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <nav class="sidebar-nav" aria-label="Main menu">
            <div class="sidebar-section-label">General</div>
            <a href="{{ route('department.dashboard') }}" class="nav-item {{ request()->routeIs('department.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-table-cells-large"></i> <span>Dashboard</span>
            </a>
            <a href="{{ route('department.profile') }}" class="nav-item {{ request()->routeIs('department.profile') ? 'active' : '' }}">
                <i class="fa-solid fa-user"></i> <span>Profile</span>
            </a>

            <div class="sidebar-section-label">Department</div>
            <a href="{{ route('department.equipment') }}" class="nav-item {{ request()->routeIs('department.equipment') ? 'active' : '' }}">
                <i class="fa-solid fa-box"></i> <span>Department Equipment</span>
            </a>
            <a href="{{ route('department.requests') }}" class="nav-item {{ request()->routeIs('department.requests') ? 'active' : '' }}">
                <i class="fa-solid fa-clipboard-list"></i> <span>Borrow Requests</span>
            </a>
            <a href="{{ route('department.releases') }}" class="nav-item {{ request()->routeIs('department.releases') ? 'active' : '' }}">
                <i class="fa-solid fa-hand-holding"></i> <span>Release Equipment</span>
            </a>
            <a href="{{ route('department.returns') }}" class="nav-item {{ request()->routeIs('department.returns') ? 'active' : '' }}">
                <i class="fa-solid fa-rotate-left"></i> <span>Return Confirmation</span>
            </a>
            <a href="{{ route('department.penalties') }}" class="nav-item {{ request()->routeIs('department.penalties') ? 'active' : '' }}">
                <i class="fa-solid fa-scale-balanced"></i> <span>Penalties</span>
            </a>
            <a href="{{ route('department.users') }}" class="nav-item {{ request()->routeIs('department.users') ? 'active' : '' }}">
                <i class="fa-solid fa-users"></i> <span>Department Users</span>
            </a>
            <a href="{{ route('department.monitoring') }}" class="nav-item {{ request()->routeIs('department.monitoring') ? 'active' : '' }}">
                <i class="fa-solid fa-desktop"></i> <span>Equipment Monitoring</span>
            </a>
            <a href="{{ route('department.history') }}" class="nav-item {{ request()->routeIs('department.history') ? 'active' : '' }}">
                <i class="fa-solid fa-clock-rotate-left"></i> <span>Borrowing History</span>
            </a>
        </nav>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <main class="main-content">
        <header class="top-navbar profile-navbar">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu" aria-controls="appSidebar" aria-expanded="false">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="navbar-right">
                <span class="navbar-divider"></span>
                <div class="icon-btn" id="themeToggleBtn" title="Toggle theme">
                    <i class="fa-solid fa-moon" id="themeToggleIcon"></i>
                </div>
                <div class="notif-wrapper" id="notifWrapper"
                     data-feed-url="{{ route('department.notifications') }}"
                     data-read-url="{{ route('department.notifications.read') }}"
                     data-login-url="{{ route('login') }}"
                     data-csrf="{{ csrf_token() }}">
                    <div class="icon-btn notification" id="notifBtn" title="Notifications" role="button" tabindex="0" aria-haspopup="true" aria-expanded="false">
                        <i class="fa-solid fa-bell"></i>
                        <span class="notif-badge" id="notifBadge" style="display: none;">0</span>
                    </div>
                    <div class="notif-dropdown" id="notifDropdown">
                        <div class="notif-header">
                            <span class="notif-title">Notifications</span>
                            <button type="button" class="notif-mark-all" id="notifMarkAll" style="display: none;">Mark all as read</button>
                        </div>
                        <div class="notif-list" id="notifList">
                            <div class="notif-empty">
                                <i class="fa-solid fa-bell-slash"></i>
                                <span>No notifications yet.</span>
                            </div>
                        </div>
                    </div>
                </div>
                <span class="navbar-divider"></span>
                <div class="user-profile" id="userProfileDropdown">
                    <div class="profile-avatar" style="width: 38px; height: 38px; border-radius: 50%; background-color: var(--primary-color); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; overflow: hidden; {{ $d?->profile_image ? 'padding: 0; background: transparent;' : '' }}">
                        @if ($d?->profile_image)
                            <img src="{{ $d->profile_image }}" alt="Department Avatar" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                        @else
                            {{ $d?->initials() ?? 'DP' }}
                        @endif
                    </div>
                    <span class="user-name">{{ $d?->full_name ?: 'Department' }}</span>
                    <i class="fa-solid fa-chevron-down dropdown-arrow"></i>

                    <div class="profile-dropdown-menu" id="dropdownMenu">
                        <div class="dropdown-profile-header">
                            <span class="header-name">{{ $d?->full_name }}</span>
                            <span class="header-email">{{ $d?->email }}</span>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="{{ route('department.profile') }}"><i class="fa-solid fa-user"></i> My Profile</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="danger">
                                <i class="fa-solid fa-arrow-right-from-bracket"></i> Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        @yield('content')
    </main>

    {{-- Popup messages: the shared toast (js/toast.js), used by showNotification() and each page's own toast function --}}
    <script>
        window.navAvatarDbValue = @json($d?->profile_image);
        window.navInitials = @json($d?->initials() ?? 'DP');
    </script>
    <script src="{{ asset('js/toast.js') }}?v={{ filemtime(public_path('js/toast.js')) }}"></script>
    <script src="{{ asset('js/admin-shell.js') }}?v={{ filemtime(public_path('js/admin-shell.js')) }}"></script>
    <script src="{{ asset('js/user-notifications.js') }}?v={{ filemtime(public_path('js/user-notifications.js')) }}"></script>
    <script src="{{ asset('js/mobile-nav.js') }}?v={{ filemtime(public_path('js/mobile-nav.js')) }}"></script>
    {{-- EquipTrack's own confirmation window (window.equipConfirm), instead of the browser's pop-up --}}
    @include('partials.confirm-dialog')
    @stack('scripts')
    {{-- Phones: labels each table cell with its column name, so tables can
         show as cards (css/mobile-staff.css). Loaded after the page
         scripts; it also labels rows the page draws later. --}}
    <script src="{{ asset('js/table-cards.js') }}?v={{ filemtime(public_path('js/table-cards.js')) }}"></script>
</body>
</html>
