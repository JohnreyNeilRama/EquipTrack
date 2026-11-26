{{-- Shared shell for authenticated Student/Faculty pages --}}
@php
    $u = auth('user')->user();
    // Shown in the top bar on phones, where the sidebar (which marks the
    // current page) is folded away. Same names as the sidebar menu.
    $mobilePageTitle = collect([
        'user.dashboard' => 'Dashboard',
        'user.profile' => 'Profile',
        'user.equipment' => 'Available Equipment',
        'user.requests' => 'My Request',
        'user.returns' => 'Return Item',
        'user.history' => 'Borrowing History',
        'user.penalties' => 'My Penalties',
    ])->first(fn ($title, $route) => request()->routeIs($route), 'EquipTrack');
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
    <title>@yield('title', 'EquipTrack')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}?v={{ filemtime(public_path('images/favicon.png')) }}">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon.png') }}?v={{ filemtime(public_path('images/favicon.png')) }}">
    <link rel="stylesheet" href="{{ asset('css/global.css') }}?v={{ filemtime(public_path('css/global.css')) }}">
    <link rel="stylesheet" href="{{ asset('user/css/usernotifications.css') }}">
    @stack('css')
    {{-- Shared top navbar (same file as the Admin and Department layouts).
         Loaded after the page stylesheets so every Student / Faculty page gets
         the exact same bar: fixed height, reserved scrollbar gutter, and a
         capped name width, whatever the page content is. --}}
    <link rel="stylesheet" href="{{ asset('css/navbar.css') }}?v={{ filemtime(public_path('css/navbar.css')) }}">
    {{-- Phones: slide-in menu, full-width pages and compact top bar (shared
         with the Department layout), then the User pages' own phone rules --}}
    <link rel="stylesheet" href="{{ asset('css/mobile-shell.css') }}?v={{ filemtime(public_path('css/mobile-shell.css')) }}">
    {{-- Popup messages (success, error, warning, info), above every modal form --}}
    <link rel="stylesheet" href="{{ asset('css/toast.css') }}?v={{ filemtime(public_path('css/toast.css')) }}">
    <link rel="stylesheet" href="{{ asset('user/css/usermobile.css') }}?v={{ filemtime(public_path('user/css/usermobile.css')) }}">
    <link rel="stylesheet" href="{{ asset('vendor/fonts/inter/inter.css') }}?v=5.3.0">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}?v=6.4.0">
    <script>
        (function() {
            if (localStorage.getItem('dashboard-theme') === 'dark') {
                document.documentElement.classList.add('dark-theme');
            }
        })();
    </script>
</head>
<body data-avatar-key="user-avatar-src">
    <aside class="sidebar" id="appSidebar">
        <div class="sidebar-logo">
            <img src="{{ asset('images/EquipTrack_logo.png') }}" alt="EquipTrack Logo" class="sidebar-logo-img">
            <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close menu">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <nav class="sidebar-nav" aria-label="Main menu">
            <div class="sidebar-section-label">General</div>
            <a href="{{ route('user.dashboard') }}" class="nav-item {{ request()->routeIs('user.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-table-cells-large"></i> <span>Dashboard</span>
            </a>
            <a href="{{ route('user.profile') }}" class="nav-item {{ request()->routeIs('user.profile') ? 'active' : '' }}">
                <i class="fa-solid fa-user"></i> <span>Profile</span>
            </a>

            <div class="sidebar-section-label">Equipment</div>
            <a href="{{ route('user.equipment') }}" class="nav-item {{ request()->routeIs('user.equipment') ? 'active' : '' }}">
                <i class="fa-solid fa-toolbox"></i> <span>Available Equipment</span>
            </a>
            <a href="{{ route('user.requests') }}" class="nav-item {{ request()->routeIs('user.requests') ? 'active' : '' }}">
                <i class="fa-solid fa-clipboard-list"></i> <span>My Request</span>
            </a>
            <a href="{{ route('user.returns') }}" class="nav-item {{ request()->routeIs('user.returns') ? 'active' : '' }}">
                <i class="fa-solid fa-check-double"></i> <span>Return Item</span>
            </a>
            <a href="{{ route('user.history') }}" class="nav-item {{ request()->routeIs('user.history') ? 'active' : '' }}">
                <i class="fa-solid fa-clock-rotate-left"></i> <span>Borrowing History</span>
            </a>
            <a href="{{ route('user.penalties') }}" class="nav-item {{ request()->routeIs('user.penalties') ? 'active' : '' }}">
                <i class="fa-solid fa-scale-balanced"></i> <span>My Penalties</span>
            </a>
        </nav>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <main class="main-content">
        <header class="top-navbar profile-navbar">
            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu" aria-controls="appSidebar" aria-expanded="false">
                <i class="fa-solid fa-bars"></i>
            </button>
            <span class="mobile-page-title">{{ $mobilePageTitle }}</span>
            <div class="navbar-right">
                <span class="navbar-divider"></span>
                <div class="icon-btn" id="themeToggleBtn" title="Toggle theme">
                    <i class="fa-solid fa-moon" id="themeToggleIcon"></i>
                </div>
                <div class="notif-wrapper" id="notifWrapper"
                     data-feed-url="{{ route('user.notifications') }}"
                     data-read-url="{{ route('user.notifications.read') }}"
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
                    <div class="profile-avatar" style="width: 38px; height: 38px; border-radius: 50%; background-color: var(--primary-color); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; overflow: hidden; {{ $u?->profile_image ? 'padding: 0; background: transparent;' : '' }}">
                        @if ($u?->profile_image)
                            <img src="{{ $u->profile_image }}" alt="User Avatar" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                        @else
                            {{ $u?->initials() ?? 'US' }}
                        @endif
                    </div>
                    <span class="user-name">{{ $u?->fullName() ?: 'User' }}</span>
                    <i class="fa-solid fa-chevron-down dropdown-arrow"></i>

                    <div class="profile-dropdown-menu" id="dropdownMenu">
                        <div class="dropdown-profile-header">
                            <span class="header-name">{{ $u?->fullName() }}</span>
                            <span class="header-email">{{ $u?->email }}</span>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="{{ route('user.profile') }}"><i class="fa-solid fa-user"></i> My Profile</a>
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
        window.navAvatarDbValue = @json($u?->profile_image);
        window.navInitials = @json($u?->initials() ?? 'US');
    </script>
    <script src="{{ asset('js/toast.js') }}?v={{ filemtime(public_path('js/toast.js')) }}"></script>
    <script src="{{ asset('js/admin-shell.js') }}?v={{ filemtime(public_path('js/admin-shell.js')) }}"></script>
    <script src="{{ asset('js/user-notifications.js') }}?v={{ filemtime(public_path('js/user-notifications.js')) }}"></script>
    <script src="{{ asset('js/mobile-nav.js') }}?v={{ filemtime(public_path('js/mobile-nav.js')) }}"></script>
    @stack('scripts')
</body>
</html>
