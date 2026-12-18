@extends('layouts.app')

@section('body')
@php
    $user = auth()->user();
    $displayName = trim($user->name ?? 'Admin') ?: 'Admin';
    $initial = strtoupper(substr($displayName, 0, 1));
    $avatarUrl = $user->profileImageUrl();
@endphp
<div class="app-shell">
    <header class="mobile-topbar">
        <button
            type="button"
            class="mobile-topbar__menu"
            aria-label="Open menu"
            aria-expanded="false"
            aria-controls="app-sidebar"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="3" y1="12" x2="21" y2="12" />
                <line x1="3" y1="6" x2="21" y2="6" />
                <line x1="3" y1="18" x2="21" y2="18" />
            </svg>
        </button>
        <div class="mobile-topbar__brand">
            <span class="mobile-topbar__title">Campaign Finder</span>
            <span class="mobile-topbar__subtitle">Admin Portal</span>
        </div>
        <div class="mobile-topbar__avatar" aria-hidden="true">
            @if ($avatarUrl)
                <img src="{{ $avatarUrl }}" alt="">
            @else
                {{ $initial }}
            @endif
        </div>
    </header>

    <button
        type="button"
        class="sidebar-overlay"
        aria-label="Close menu"
        tabindex="-1"
    ></button>

    <aside id="app-sidebar" class="sidebar">
        <div class="sidebar__brand">
            <div class="sidebar__logo">
                <svg viewBox="0 0 48 48" fill="none" aria-hidden="true">
                    <defs>
                        <linearGradient id="brandMarkTile" x1="2" y1="0" x2="44" y2="48" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#ffb04d" />
                            <stop offset="0.42" stop-color="#f97316" />
                            <stop offset="1" stop-color="#0fa678" />
                        </linearGradient>
                        <linearGradient id="brandMarkGloss" x1="6" y1="2" x2="26" y2="28" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#ffffff" stop-opacity="0.45" />
                            <stop offset="1" stop-color="#ffffff" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    <rect width="48" height="48" rx="14" fill="url(#brandMarkTile)" />
                    <rect width="48" height="48" rx="14" fill="url(#brandMarkGloss)" />
                    <rect x="0.75" y="0.75" width="46.5" height="46.5" rx="13.5" fill="none" stroke="#ffffff" stroke-opacity="0.35" stroke-width="1.5" />
                    <path
                        d="M11.5 19.5h5.2L27.8 11.1a1.6 1.6 0 0 1 2.6 1.3v23.2a1.6 1.6 0 0 1-2.6 1.3L16.7 28.5H11.5A2.5 2.5 0 0 1 9 26v-4a2.5 2.5 0 0 1 2.5-2.5z"
                        fill="#ffffff"
                    />
                    <g stroke="#fff3c4" stroke-width="3" stroke-linecap="round">
                        <path d="M34.2 19.4a7.5 7.5 0 0 1 0 9.2" />
                        <path d="M39.2 14.6a13.5 13.5 0 0 1 0 18.8" stroke-opacity="0.6" />
                    </g>
                </svg>
            </div>
            <div>
                <h1>Campaign Finder</h1>
                <p>Government Admin Portal</p>
            </div>
        </div>

        <div class="sidebar__menu">
            <nav class="sidebar__nav" aria-label="Main navigation">
                @unless ($user->isCaaOfficer())
                    <a href="{{ route('dashboard') }}" class="sidebar__link{{ request()->routeIs('dashboard') ? ' sidebar__link--active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="9" rx="1" />
                            <rect x="14" y="3" width="7" height="5" rx="1" />
                            <rect x="14" y="12" width="7" height="9" rx="1" />
                            <rect x="3" y="16" width="7" height="5" rx="1" />
                        </svg>
                        <span>Dashboard</span>
                    </a>
                @endunless
                @if ($user->isAdditionalAccount() || $user->isAdmin())
                    <a href="{{ route('fact-sheets.index') }}" class="sidebar__link{{ request()->routeIs('fact-sheets.*') ? ' sidebar__link--active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                            <rect x="8" y="2" width="8" height="4" rx="1" ry="1" />
                            <path d="M9 14l2 2 4-4" />
                        </svg>
                        <span>Fact Sheet</span>
                    </a>
                @endif
                @if ($user->canAccessProgressReports())
                    <a href="{{ route('progress-reports.index') }}" class="sidebar__link{{ request()->routeIs('progress-reports.*') ? ' sidebar__link--active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <polyline points="14 2 14 8 20 8" />
                            <line x1="16" y1="13" x2="8" y2="13" />
                            <line x1="16" y1="17" x2="8" y2="17" />
                            <polyline points="10 9 9 9 8 9" />
                        </svg>
                        <span>Progress Report</span>
                    </a>
                @endif
                @if ($user->canAccessMeetingResolutions())
                    <a href="{{ route('meeting-resolutions.index') }}" class="sidebar__link{{ request()->routeIs('meeting-resolutions.*') ? ' sidebar__link--active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M8 6h13" />
                            <path d="M8 12h13" />
                            <path d="M8 18h13" />
                            <path d="M3 6h.01" />
                            <path d="M3 12h.01" />
                            <path d="M3 18h.01" />
                        </svg>
                        <span>Meeting Resolution</span>
                    </a>
                @endif
                @if ($user->canAccessPendingTasks())
                    <a href="{{ route('pending-tasks.index') }}" class="sidebar__link{{ request()->routeIs('pending-tasks.*') ? ' sidebar__link--active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 11l3 3L22 4" />
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                        </svg>
                        <span>Pending Tasks</span>
                    </a>
                @endif
                @if ($user->canAccessGrievances())
                    <a href="{{ route('grievances.index') }}" class="sidebar__link{{ request()->routeIs('grievances.*') ? ' sidebar__link--active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 5v2" />
                            <path d="M15 11v2" />
                            <path d="M15 17v2" />
                            <path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H18a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H6.5A2.5 2.5 0 0 1 4 16.5v-9z" />
                            <path d="M4 12h16" />
                        </svg>
                        <span>Public Grievance</span>
                    </a>
                @endif
                @if ($user->isCaaOfficer())
                    <a href="{{ route('caa-operations.index') }}" class="sidebar__link{{ request()->routeIs('caa-operations.index') ? ' sidebar__link--active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <polyline points="14 2 14 8 20 8" />
                            <path d="M8 13h8" />
                            <path d="M8 17h5" />
                            <path d="M10 9h1" />
                        </svg>
                        <span>CAA Form</span>
                    </a>
                @elseif ($user->canAccessCaaOperations())
                    @php $caaMenuOpen = request()->routeIs('caa-operations.*'); @endphp
                    <div class="sidebar__group{{ $caaMenuOpen ? ' sidebar__group--open' : '' }}" data-sidebar-group>
                        <button
                            type="button"
                            class="sidebar__link sidebar__link--toggle{{ $caaMenuOpen ? ' sidebar__link--active' : '' }}"
                            data-sidebar-group-toggle
                            aria-expanded="{{ $caaMenuOpen ? 'true' : 'false' }}"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <polyline points="14 2 14 8 20 8" />
                                <path d="M8 13h8" />
                                <path d="M8 17h5" />
                                <path d="M10 9h1" />
                            </svg>
                            <span>CAA Operation</span>
                            <svg class="sidebar__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="6 9 12 15 18 9" />
                            </svg>
                        </button>
                        <div class="sidebar__submenu" data-sidebar-submenu @if (! $caaMenuOpen) hidden @endif>
                            <a href="{{ route('caa-operations.dashboard') }}" class="sidebar__sublink{{ request()->routeIs('caa-operations.dashboard') ? ' sidebar__sublink--active' : '' }}">
                                Dashboard
                            </a>
                            <a href="{{ route('caa-operations.index') }}" class="sidebar__sublink{{ request()->routeIs('caa-operations.index') ? ' sidebar__sublink--active' : '' }}">
                                CAA Form
                            </a>
                            <a href="{{ route('caa-operations.officers') }}" class="sidebar__sublink{{ request()->routeIs('caa-operations.officers') ? ' sidebar__sublink--active' : '' }}">
                                Alloted Officers
                            </a>
                        </div>
                    </div>
                @endif
                @if ($user->canAccessAdminMenus())
                    <a href="{{ route('campaigns.index') }}" class="sidebar__link{{ request()->routeIs('campaigns.*') ? ' sidebar__link--active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 10v4h4l7 7V3L8 10H4z" />
                            <path d="M16 8.5a4.5 4.5 0 0 1 0 7" />
                        </svg>
                        <span>Campaigns</span>
                    </a>
                    @php $whatsappMenuOpen = request()->routeIs('whatsapp-settings.*', 'whatsapp-logs.*', 'whatsapp-broadcast.*'); @endphp
                    <div class="sidebar__group{{ $whatsappMenuOpen ? ' sidebar__group--open' : '' }}" data-sidebar-group>
                        <button
                            type="button"
                            class="sidebar__link sidebar__link--toggle{{ $whatsappMenuOpen ? ' sidebar__link--active' : '' }}"
                            data-sidebar-group-toggle
                            aria-expanded="{{ $whatsappMenuOpen ? 'true' : 'false' }}"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                                <path d="M8 9h8" />
                                <path d="M8 13h5" />
                            </svg>
                            <span>WhatsApp</span>
                            <svg class="sidebar__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="6 9 12 15 18 9" />
                            </svg>
                        </button>
                        <div class="sidebar__submenu" data-sidebar-submenu @if (! $whatsappMenuOpen) hidden @endif>
                            <a href="{{ route('whatsapp-settings.show') }}" class="sidebar__sublink{{ request()->routeIs('whatsapp-settings.*') ? ' sidebar__sublink--active' : '' }}">
                                WhatsApp Settings
                            </a>
                            <a href="{{ route('whatsapp-logs.index') }}" class="sidebar__sublink{{ request()->routeIs('whatsapp-logs.*') ? ' sidebar__sublink--active' : '' }}">
                                WhatsApp Logs
                            </a>
                            <a href="{{ route('whatsapp-broadcast.index') }}" class="sidebar__sublink{{ request()->routeIs('whatsapp-broadcast.*') ? ' sidebar__sublink--active' : '' }}">
                                Broadcast
                            </a>
                        </div>
                    </div>
                    <a href="{{ route('departments.index') }}" class="sidebar__link{{ request()->routeIs('departments.*') ? ' sidebar__link--active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 21h18" />
                            <path d="M5 21V7l8-4v18" />
                            <path d="M19 21V11l-6-4" />
                            <path d="M9 9v.01" />
                            <path d="M9 12v.01" />
                            <path d="M9 15v.01" />
                            <path d="M9 18v.01" />
                        </svg>
                        <span>Department</span>
                    </a>
                    <a href="{{ route('office-logins.index') }}" class="sidebar__link{{ request()->routeIs('office-logins.*') ? ' sidebar__link--active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                        <span>Office Login</span>
                    </a>
                @endif
            </nav>
        </div>

        <div class="sidebar__footer">
            <div class="sidebar__user">
                <div class="sidebar__avatar">
                    @if ($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="">
                    @else
                        {{ $initial }}
                    @endif
                </div>
                <div class="sidebar__user-info">
                    <p class="sidebar__user-name">{{ $user->name }}</p>
                    <p class="sidebar__user-role">{{ $user->roleLabel() }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" data-confirm-logout>
                @csrf
                <button type="submit" class="sidebar__logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <polyline points="16 17 21 12 16 7" />
                        <line x1="21" y1="12" x2="9" y2="12" />
                    </svg>
                    Logout
                </button>
            </form>
        </div>

        <div class="sidebar__strip" aria-hidden="true">
            <span></span><span></span><span></span>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar__left">
                <p class="topbar__greeting" aria-label="Hi, {{ $displayName }}">
                    <span class="topbar__greeting-hi">Hi,</span>
                    <span class="topbar__greeting-name">{{ $displayName }}</span>
                </p>
                <p class="topbar__title topbar__time-greeting" data-time-greeting aria-live="polite">
                    <svg class="topbar__time-greeting-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
                    </svg>
                    <span class="topbar__time-greeting-text" data-time-greeting-text></span>
                </p>
            </div>

            <div class="topbar__right">
                <div class="topbar-profile" data-profile-menu>
                    <button
                        type="button"
                        class="topbar-profile__trigger"
                        data-profile-toggle
                        aria-expanded="false"
                        aria-haspopup="true"
                        aria-controls="topbar-profile-menu"
                    >
                        <span class="topbar-profile__avatar" aria-hidden="true">
                            @if ($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="">
                            @else
                                {{ $initial }}
                            @endif
                        </span>
                        <span class="topbar-profile__meta">
                            <span class="topbar-profile__name">{{ $user->name }}</span>
                            <span class="topbar-profile__role">{{ $user->roleLabel() }}</span>
                        </span>
                        <svg class="topbar-profile__caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9" />
                        </svg>
                    </button>

                    <div id="topbar-profile-menu" class="topbar-profile__menu" hidden role="menu">
                        <div class="topbar-profile__menu-head">
                            <div class="topbar-profile__avatar topbar-profile__avatar--lg" aria-hidden="true">
                                @if ($avatarUrl)
                                    <img src="{{ $avatarUrl }}" alt="">
                                @else
                                    {{ $initial }}
                                @endif
                            </div>
                            <div>
                                <p class="topbar-profile__menu-name">{{ $user->name }}</p>
                                <p class="topbar-profile__menu-email">{{ $user->email }}</p>
                            </div>
                        </div>
                        <a href="{{ route('profile.show') }}" class="topbar-profile__link" role="menuitem">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                <circle cx="12" cy="7" r="4" />
                            </svg>
                            Profile
                        </a>
                        <form method="POST" action="{{ route('logout') }}" data-confirm-logout>
                            @csrf
                            <button type="submit" class="topbar-profile__logout" role="menuitem">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                    <polyline points="16 17 21 12 16 7" />
                                    <line x1="21" y1="12" x2="9" y2="12" />
                                </svg>
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="main-content">
            @yield('content')
        </main>
    </div>
</div>
@endsection
