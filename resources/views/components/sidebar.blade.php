@php
    $userPerms = auth()->user()?->permissions()->all() ?? [];
    $can = fn (string $perm): bool => in_array($perm, $userPerms, true);
@endphp

<div id="sidebar" class="sidebar">

    <div class="sidebar-header text-center">
        <div class="brand-text text-center">
            <div class="meters-eyebrow-sidebar">
                    X<span class="brand-accent">PLAY</span>
                </div>
        </div>
    </div>

    <ul class="nav flex-column mt-4">

        @if($can('view-dashboard'))
        <li class="nav-item">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard*') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i>
                <span class="link-text">Dashboard (Cage)</span>
            </a>
        </li>
        @endif

        @if($can('view-tabs'))
        <li class="nav-item">
            <a href="{{ route('tabs.index') }}" class="nav-link {{ request()->routeIs('tabs*') ? 'active' : '' }}">
                <i class="bi bi-tablet"></i>
                <span class="link-text">Tab Config</span>
            </a>
        </li>
        @endif

        @if($can('view-game_configs'))
        <li class="nav-item">
            <a href="{{ route('game_configs.index') }}" class="nav-link {{ request()->routeIs('game_configs*') ? 'active' : '' }}">
                <i class="bi bi-gear-wide-connected"></i>
                <span class="link-text">Game Config</span>
            </a>
        </li>
        @endif

        @if($can('view-chips'))
        <li class="nav-item">
            <a href="{{ route('chips.index') }}" class="nav-link {{ request()->routeIs('chips*') ? 'active' : '' }}">
                <i class="bi bi-coin"></i>
                <span class="link-text">Chip Presets</span>
            </a>
        </li>
        @endif

        @if($can('view-history'))
        <li class="nav-item">
            <a href="{{ route('history.index') }}" class="nav-link {{ request()->routeIs('history*') ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i>
                <span class="link-text">History</span>
            </a>
        </li>
        @endif

        @if($can('view-ledger'))
        <li class="nav-item">
            <a href="{{ route('ledger.index') }}" class="nav-link {{ request()->routeIs('ledger*') ? 'active' : '' }}">
                <i class="bi bi-wallet"></i>
                <span class="link-text">Ledger</span>
            </a>
        </li>
        @endif

        @if($can('view-reports'))
        <li class="nav-item">
            <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart"></i>
                <span class="link-text">Reports</span>
            </a>
        </li>
        @endif

        @if($can('view-meters'))
        <li class="nav-item">
            <a href="{{ route('meters.index') }}" class="nav-link {{ request()->routeIs('meters*') ? 'active' : '' }}">
                <i class="bi bi-speedometer"></i>
                <span class="link-text">Meters</span>
            </a>
        </li>
        @endif

        @if($can('view-roles'))
        <li class="nav-item">
            <a href="{{ route('roles.index') }}" class="nav-link {{ request()->routeIs('roles*') ? 'active' : '' }}">
                <i class="bi bi-shield-lock"></i>
                <span class="link-text">Roles</span>
            </a>
        </li>
        @endif

        @if($can('view-users'))
        <li class="nav-item">
            <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users*') ? 'active' : '' }}">
                <i class="bi bi-people"></i>
                <span class="link-text">Users</span>
            </a>
        </li>
        @endif

        @if($can('manage-resets'))
        <li class="nav-item mt-2">
            <a href="{{ route('utilities.reset') }}" class="nav-link text-warning {{ request()->routeIs('utilities*') ? 'active' : '' }}">
                <i class="bi bi-arrow-counterclockwise"></i>
                <span class="link-text">Reset Utility</span>
            </a>
        </li>
        @endif

    </ul>
</div>
