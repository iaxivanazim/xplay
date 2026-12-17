<x-app-layout>
    {{-- Custom Casino Terminal Styling --}}
    <style>
        .tabs-page-root {
            margin: -24px;
            padding: 16px 20px 26px;
            min-height: calc(100vh - 70px);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            overflow-x: clip;
        }
        .cage-header-bar {
            background: #0d1a29;
            border: 1px solid #1a2f47;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 12px;
            color: #94a3b8;
        }
        .cage-kpi-val {
            font-weight: 700;
            color: #ffffff;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 13px;
            font-variant-numeric: tabular-nums;
        }
        .cage-btn-subtle {
            background: #172a3d;
            color: #e2e8f0;
            border: 1px solid #2a4365;
            font-size: 12px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 6px;
            transition: all 0.15s ease;
            text-decoration: none;
        }
        .cage-btn-subtle:hover {
            background: #1e3a5f;
            color: #ffffff;
            border-color: #3b82f6;
        }
        .tabs-toolbar {
            background: #0d1724;
            border: 1px solid #1c2e42;
            border-radius: 8px;
            padding: 10px 14px;
        }
        .tabs-filter-input {
            background: #08101a !important;
            border: 1px solid #23384f !important;
            color: #e2e8f0 !important;
            font-size: 12px;
        }
        .tabs-filter-input::placeholder {
            color: #64748b;
        }
        .tabs-table-wrap {
            background: #0d1724;
            border: 1px solid #1e3247;
            border-radius: 8px;
            overflow: visible;
        }
        .tab-list-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            background: transparent;
            color: #cbd5e1;
            font-size: 11.5px;
            margin-bottom: 0;
        }
        .tab-list-table thead th {
            background: #132235;
            color: #94a3b8;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.03em;
            border-bottom: 2px solid #233c58;
            padding: 9px 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: middle;
        }
        .tab-list-table thead th:first-child {
            border-top-left-radius: 7px;
        }
        .tab-list-table thead th:last-child {
            border-top-right-radius: 7px;
        }
        .tab-list-table tbody td {
            padding: 7px 4px;
            border-bottom: 1px solid #162638;
            vertical-align: middle;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 11.5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .tab-list-table tbody td.actions-cell {
            overflow: visible;
        }
        .tab-list-table tbody tr {
            transition: background 0.12s ease;
        }
        .tab-list-table tbody tr:hover {
            background: #15273c;
        }
        .tab-row-idle     { box-shadow: inset 3px 0 0 #10b981; }
        .tab-row-occupied { box-shadow: inset 3px 0 0 #ef4444; }
        .tab-row-locked   { box-shadow: inset 3px 0 0 #f59e0b; }
        .tab-row-disabled { box-shadow: inset 3px 0 0 #475569; opacity: 0.7; }

        .tab-name-main {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-weight: 700;
            color: #f8fafc;
            font-size: 12px;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .tab-name-sub {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            color: #64748b;
            font-size: 10px;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .tab-cfg-wrap {
            display: flex;
            align-items: center;
            gap: 4px;
            min-width: 0;
        }
        .tab-cfg-badge {
            display: inline-block;
            background: #1e293b;
            color: #38bdf8;
            font-size: 10px;
            font-weight: 500;
            padding: 2px 6px;
            border-radius: 4px;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .badge-u {
            display: inline-block;
            background: #065f46;
            color: #34d399;
            font-weight: 800;
            font-size: 10px;
            padding: 2px 5px;
            border-radius: 3px;
        }
        .badge-l {
            display: inline-block;
            background: #7f1d1d;
            color: #f87171;
            font-weight: 800;
            font-size: 10px;
            padding: 2px 5px;
            border-radius: 3px;
        }
        .badge-y { color: #34d399; font-weight: 700; }
        .badge-n { color: #f87171; font-weight: 700; }
        .val-positive { color: #34d399; font-weight: 700; }
        .val-negative { color: #f87171; font-weight: 700; }
        .tab-action-btn {
            padding: 2px 4px;
            font-size: 11px;
            line-height: 1.2;
        }
        .credit-masked {
            color: #475569 !important;
            letter-spacing: 0.08em;
        }

        /* Responsive fallback only on smaller screens (< 992px) */
        @media (max-width: 991.98px) {
            .tabs-table-wrap {
                overflow-x: auto;
            }
            .tab-list-table {
                min-width: 960px;
            }
        }
    </style>

    @php
        $tabPerms = auth()->user()?->permissions()->all() ?? [];
        $canViewDash   = in_array('view-dashboard', $tabPerms, true);
        $canCreateTabs = in_array('create-tabs', $tabPerms, true);
        $canEditTabs   = in_array('edit-tabs', $tabPerms, true);
        $canDeleteTabs = in_array('delete-tabs', $tabPerms, true);
        $canAssignCfg  = in_array('assign-tab-configs', $tabPerms, true);
        $canViewCfg    = in_array('view-game_configs', $tabPerms, true);
        $canCashin     = in_array('process-cashin', $tabPerms, true);
        $canCashout    = in_array('process-cashout', $tabPerms, true);
        $canLockTabs   = in_array('lock-tabs', $tabPerms, true);

        $onlineTabsCount = $tabs->filter(fn ($t) => $t->isOnline())->count();
        $hasActiveFilters = request()->filled('search') || request()->filled('status') || request()->filled('lock_status');
    @endphp

    <div class="tabs-page-root">

        {{-- TOP KPI & ACTION HEADER --}}
        <div class="cage-header-bar mb-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap align-items-center gap-4">
                    <div>
                        <div class="text-warning fw-bold" style="font-size:13px;">
                            <i class="bi bi-tablet me-1"></i>Tab Config &amp; Floor Status
                        </div>
                        <div class="small">
                            User: <strong class="text-white">{{ auth()->user()->name ?? 'Cashier' }}</strong>
                            &bull; <span class="text-white-50">{{ now()->format('d-m-Y H:i') }}</span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-4">
                        <div>
                            <div>Total In: <span class="cage-kpi-val">${{ number_format($totalIn, 2) }}</span></div>
                            <div>Total Out: <span class="cage-kpi-val">${{ number_format($totalOut, 2) }}</span></div>
                            <div>Cage Diff: <span class="cage-kpi-val {{ $difference >= 0 ? 'text-success' : 'text-danger' }}">${{ number_format($difference, 2) }}</span></div>
                        </div>

                        <div>
                            <div>Total Bet: <span class="cage-kpi-val">${{ number_format($totalBet, 2) }}</span></div>
                            <div>Total Win: <span class="cage-kpi-val">${{ number_format($totalWin, 2) }}</span></div>
                            <div>Bet/Win Diff: <span class="cage-kpi-val {{ ($totalBet - $totalWin) >= 0 ? 'text-success' : 'text-danger' }}">${{ number_format($totalBet - $totalWin, 2) }}</span></div>
                        </div>

                        <div>
                            <div>Machines: <strong class="text-white">{{ $machinesCount }}</strong></div>
                            <div>In-Use: <strong class="text-warning">{{ $activeCount }}</strong></div>
                            <div>Online: <strong class="text-success">{{ $onlineTabsCount }}</strong></div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if($canCreateTabs)
                        <a href="{{ route('tabs.bulk_create') }}" class="btn btn-warning btn-sm fw-bold">
                            <i class="bi bi-collection-fill me-1"></i>Bulk Add Tabs
                        </a>
                        <a href="{{ route('tabs.create') }}" class="btn btn-outline-warning btn-sm fw-bold">
                            <i class="bi bi-plus-lg me-1"></i>New Single Tab
                        </a>
                    @endif
                    @if($canViewCfg)
                        <a href="{{ route('game_configs.index') }}" class="cage-btn-subtle">
                            <i class="bi bi-gear-wide-connected me-1"></i>Game Configs
                        </a>
                    @endif
                    @if($canViewDash)
                        <a href="{{ route('dashboard') }}" class="cage-btn-subtle" title="Switch to Grid View">
                            <i class="bi bi-grid-fill me-1"></i>View (Grid)
                        </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Session Flash Notifications --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 mb-3 py-2 px-3 small" style="background:#0f2e1a; color:#6fcf97;">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 mb-3 py-2 px-3 small" style="background:#2e1010; color:#eb5757;">
                <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- FILTER & CONTROLS STRIP --}}
        <div class="tabs-toolbar mb-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <form method="GET" action="{{ route('tabs.index') }}" class="d-flex flex-wrap align-items-center gap-2" id="tabsFilterForm">
                    <div class="input-group input-group-sm" style="width: 220px;">
                        <span class="input-group-text tabs-filter-input border-end-0 text-secondary">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text"
                               name="search"
                               id="tabsLiveSearchInput"
                               class="form-control tabs-filter-input border-start-0"
                               placeholder="Search # / name / IP / MAC..."
                               value="{{ request('search') }}">
                    </div>

                    <select name="status" class="form-select form-select-sm tabs-filter-input" style="width: 125px;" onchange="this.form.submit()">
                        <option value="">All Status</option>
                        <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Enabled (Y)</option>
                        <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Disabled (N)</option>
                    </select>

                    <select name="lock_status" class="form-select form-select-sm tabs-filter-input" style="width: 130px;" onchange="this.form.submit()">
                        <option value="">All Locks</option>
                        <option value="unlocked" {{ request('lock_status') === 'unlocked' ? 'selected' : '' }}>Unlocked (U)</option>
                        <option value="locked" {{ request('lock_status') === 'locked' ? 'selected' : '' }}>Locked (L)</option>
                        <option value="break" {{ request('lock_status') === 'break' ? 'selected' : '' }}>Break Mode</option>
                    </select>

                    <button type="submit" class="btn btn-outline-warning btn-sm">Filter</button>

                    @if($hasActiveFilters)
                        <a href="{{ route('tabs.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    @endif
                </form>

                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="d-none d-xl-flex align-items-center gap-2 text-secondary" style="font-size:11px;">
                        <span><strong class="text-white">U</strong> Lock</span>&bull;
                        <span><strong class="text-white">E</strong> Enabled</span>&bull;
                        <span><strong class="text-white">F</strong> Free</span>&bull;
                        <span><strong class="text-white">A</strong> Online</span>
                    </div>

                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="showCreditSwitch" checked>
                        <label class="form-check-label text-secondary small" for="showCreditSwitch">Show credit</label>
                    </div>
                </div>
            </div>
        </div>

        {{-- FULL-WIDTH ZERO-SCROLL TABLE --}}
        <div class="tabs-table-wrap">
            <table class="table table-dark tab-list-table table-hover mb-0" id="tabsListTable">
                <colgroup>
                    <col style="width: 2.8%;">   {{-- U --}}
                    <col style="width: 3.2%;">   {{-- NO --}}
                    <col style="width: 2.3%;">   {{-- E --}}
                    <col style="width: 2.3%;">   {{-- F --}}
                    <col style="width: 2.4%;">   {{-- A --}}
                    <col style="width: 11.5%;">  {{-- NAME --}}
                    <col style="width: 5.0%;">   {{-- DEN... --}}
                    <col style="width: 7.0%;">   {{-- CREDITS --}}
                    <col style="width: 6.5%;">   {{-- LAST BET --}}
                    <col style="width: 5.0%;">   {{-- GAMES --}}
                    <col style="width: 6.5%;">   {{-- IN --}}
                    <col style="width: 6.5%;">   {{-- OUT --}}
                    <col style="width: 7.0%;">   {{-- BALANCE --}}
                    <col style="width: 6.5%;">   {{-- BET --}}
                    <col style="width: 12.5%;">  {{-- CONFIG --}}
                    <col style="width: 13.0%;">  {{-- ACTIONS --}}
                </colgroup>
                <thead>
                    <tr>
                        <th class="text-center" title="Unlock / Lock status">U</th>
                        <th class="text-center" title="Tab Number">NO</th>
                        <th class="text-center" title="Enabled (Y/N)">E</th>
                        <th class="text-center" title="Free / Occupied (Y/N)">F</th>
                        <th class="text-center" title="Active / Online (Y/N)">A</th>
                        <th>NAME</th>
                        <th class="text-end" title="Denomination">DEN...</th>
                        <th class="text-end">CREDITS</th>
                        <th class="text-end">LAST BET</th>
                        <th class="text-center">GAMES</th>
                        <th class="text-end">IN</th>
                        <th class="text-end">OUT</th>
                        <th class="text-end">BALANCE</th>
                        <th class="text-end">BET</th>
                        <th>CONFIG</th>
                        <th class="text-center">ACTIONS</th>
                    </tr>
                </thead>
                <tbody id="tabsTableBody">
                    @forelse($tabs as $tab)
                        @php
                            $status     = $tab->statusRecord;
                            $session    = $tab->currentSession;
                            $isUnlocked = ($tab->lock_status === 'unlocked');
                            $isEnabled  = ((int) $tab->status === 1);
                            $creditsVal = $status ? (float) $status->current_balance : 0.00;
                            $isFree     = (!$status || $status->status === 'idle' || $creditsVal == 0.0);
                            $isOnline   = $tab->isOnline();

                            $lastBetVal = $status ? (float) ($status->last_bet_amount ?? $status->shift_last_bet ?? 0.00) : 0.00;
                            $gamesVal   = $status ? (int) $status->shift_games_count : 0;
                            $inVal      = $status ? (float) $status->shift_total_in : 0.00;
                            $outVal     = $status ? (float) $status->shift_total_out : 0.00;
                            $balanceVal = $inVal - $outVal;
                            $betVal     = $status ? (float) $status->shift_total_bet : 0.00;

                            $rowClass = 'tab-row-idle';
                            if (!$isEnabled) {
                                $rowClass = 'tab-row-disabled';
                            } elseif (!$isUnlocked) {
                                $rowClass = 'tab-row-locked';
                            } elseif (!$isFree) {
                                $rowClass = 'tab-row-occupied';
                            }

                            $playerName = $session?->player_name ?: ($status?->player_name ?: '');
                            $telemetry = $status?->recovery_data['telemetry'] ?? null;
                            $telemetryTooltip = $isOnline
                                ? ('Online (Heartbeat OK)' . ($telemetry && isset($telemetry['battery']) ? ' | Battery: ' . $telemetry['battery'] . '%' . (isset($telemetry['wifi_rssi']) ? ' | Wi-Fi: ' . $telemetry['wifi_rssi'] . 'dBm' : '') : ''))
                                : ('Offline' . (!empty($telemetry['disconnect_reason']) ? ' (' . $telemetry['disconnect_reason'] . ')' : ''));
                            $searchIndex = strtolower(implode(' ', array_filter([
                                (string) $tab->tab_number,
                                $tab->table_name,
                                $tab->ip_address,
                                $tab->active_mac,
                                $playerName,
                                $tab->gameConfig?->name,
                            ])));
                        @endphp
                        <tr class="tab-data-row {{ $rowClass }}" data-search="{{ $searchIndex }}">
                            {{-- U --}}
                            <td class="text-center">
                                <span class="{{ $isUnlocked ? 'badge-u' : 'badge-l' }}" title="{{ strtoupper($tab->lock_status) }}">
                                    {{ $isUnlocked ? 'U' : 'L' }}
                                </span>
                            </td>

                            {{-- NO --}}
                            <td class="text-center fw-bold text-white">{{ $tab->tab_number }}</td>

                            {{-- E --}}
                            <td class="text-center">
                                <span class="{{ $isEnabled ? 'badge-y' : 'badge-n' }}" title="{{ $isEnabled ? 'Enabled' : 'Disabled' }}">
                                    {{ $isEnabled ? 'Y' : 'N' }}
                                </span>
                            </td>

                            {{-- F --}}
                            <td class="text-center">
                                <span class="{{ $isFree ? 'badge-y' : 'badge-n' }}" title="{{ $isFree ? 'Free' : 'Occupied' }}">
                                    {{ $isFree ? 'Y' : 'N' }}
                                </span>
                            </td>

                            {{-- A --}}
                            <td class="text-center">
                                <span class="{{ $isOnline ? 'badge-y' : 'badge-n' }}" title="{{ $telemetryTooltip }}">
                                    {{ $isOnline ? 'Y' : 'N' }}
                                </span>
                            </td>

                            {{-- NAME --}}
                            <td title="IP: {{ $tab->ip_address ?? 'Unassigned' }} | MAC: {{ $tab->active_mac ?? 'Unbound' }}{{ $playerName ? ' | Player: ' . $playerName : '' }}">
                                <div class="tab-name-main">{{ $tab->table_name }}</div>
                                <div class="tab-name-sub">
                                    @if($playerName)
                                        <span class="text-info">{{ $playerName }}</span>
                                    @else
                                        {{ $tab->ip_address ?: 'No IP' }}
                                    @endif
                                </div>
                            </td>

                            {{-- DENOMINATION --}}
                            <td class="text-end">{{ number_format((float) $tab->denomination, 2) }}</td>

                            {{-- CREDITS --}}
                            <td class="text-end fw-bold credit-sensitive {{ $creditsVal > 0 ? 'text-warning' : 'text-white-50' }}"
                                data-raw-value="${{ number_format($creditsVal, 2) }}">
                                ${{ number_format($creditsVal, 2) }}
                            </td>

                            {{-- LAST BET --}}
                            <td class="text-end text-secondary credit-sensitive"
                                data-raw-value="${{ number_format($lastBetVal, 2) }}">
                                ${{ number_format($lastBetVal, 2) }}
                            </td>

                            {{-- GAMES --}}
                            <td class="text-center text-white-50">{{ number_format($gamesVal) }}</td>

                            {{-- IN --}}
                            <td class="text-end text-white credit-sensitive"
                                data-raw-value="${{ number_format($inVal, 2) }}">
                                ${{ number_format($inVal, 2) }}
                            </td>

                            {{-- OUT --}}
                            <td class="text-end text-white credit-sensitive"
                                data-raw-value="${{ number_format($outVal, 2) }}">
                                ${{ number_format($outVal, 2) }}
                            </td>

                            {{-- BALANCE --}}
                            <td class="text-end credit-sensitive {{ $balanceVal >= 0 ? 'val-positive' : 'val-negative' }}"
                                data-raw-value="${{ number_format($balanceVal, 2) }}">
                                ${{ number_format($balanceVal, 2) }}
                            </td>

                            {{-- BET --}}
                            <td class="text-end text-white credit-sensitive"
                                data-raw-value="${{ number_format($betVal, 2) }}">
                                ${{ number_format($betVal, 2) }}
                            </td>

                            {{-- CONFIG --}}
                            <td id="tabConfigCell_{{ $tab->id }}">
                                <div class="tab-cfg-wrap">
                                    <span class="tab-cfg-badge" title="{{ $tab->gameConfigs->pluck('name')->join(', ') ?: ($tab->gameConfig?->name ?? 'None') }}">
                                        {{ $tab->gameConfig?->name ?? 'None' }}
                                    </span>
                                    @if($tab->gameConfigs->count() > 1)
                                        <span class="badge bg-secondary flex-shrink-0" style="font-size:9px; padding:2px 4px;" title="{{ $tab->gameConfigs->pluck('name')->join(', ') }}">
                                            +{{ $tab->gameConfigs->count() - 1 }}
                                        </span>
                                    @endif
                                    @if($canAssignCfg)
                                        <button type="button"
                                                class="btn btn-link btn-sm p-0 text-warning flex-shrink-0 manage-tab-configs-btn"
                                                data-tab-id="{{ $tab->id }}"
                                                title="Manage / Unassign Game Configs">
                                            <i class="bi bi-sliders"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>

                            {{-- ACTIONS --}}
                            <td class="text-center actions-cell">
                                <div class="d-inline-flex align-items-center" style="gap: 2px;">
                                    @if($canCashin)
                                        <button type="button"
                                                class="btn btn-outline-success btn-sm tab-action-btn open-cashin-btn"
                                                title="Cashin / Add Balance"
                                                data-tab-id="{{ $tab->id }}"
                                                data-tab-number="{{ $tab->tab_number }}"
                                                data-table-name="{{ $tab->table_name }}"
                                                data-player-name="{{ $status?->player_name }}"
                                                data-player-phone="{{ $status?->player_phone }}"
                                                data-player-card-id="{{ $status?->player_card_id }}">
                                            <i class="bi bi-plus-circle"></i>
                                        </button>
                                    @endif

                                    @if($canCashout && $creditsVal > 0)
                                        <button type="button"
                                                class="btn btn-outline-warning btn-sm tab-action-btn open-cashout-btn"
                                                title="Cashout Balance (${{ number_format($creditsVal, 2) }})"
                                                data-tab-id="{{ $tab->id }}"
                                                data-table-name="{{ $tab->table_name }}"
                                                data-balance="{{ number_format($creditsVal, 2) }}"
                                                data-player-name="{{ $status?->player_name }}"
                                                data-otp="{{ $status?->current_otp }}">
                                            <i class="bi bi-wallet2"></i>
                                        </button>
                                    @endif

                                    @if($canLockTabs)
                                        <form method="POST" action="{{ route('tabs.toggle_lock', $tab->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-outline-secondary btn-sm tab-action-btn"
                                                    title="{{ $isUnlocked ? 'Lock Tab' : 'Unlock Tab' }}">
                                                <i class="bi {{ $isUnlocked ? 'bi-lock' : 'bi-unlock text-warning' }}"></i>
                                            </button>
                                        </form>
                                    @endif

                                    @if($canEditTabs)
                                        <a href="{{ route('tabs.edit', $tab->id) }}"
                                           class="btn btn-outline-primary btn-sm tab-action-btn"
                                           title="Edit Tab">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endif

                                    @if($canEditTabs || $canDeleteTabs)
                                        <div class="dropdown d-inline">
                                            <button class="btn btn-outline-secondary btn-sm tab-action-btn"
                                                    type="button"
                                                    data-bs-toggle="dropdown"
                                                    aria-expanded="false"
                                                    title="More actions">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark" style="font-size:12px; min-width:165px;">
                                                @if($canEditTabs)
                                                    @if($isEnabled)
                                                        <li>
                                                            <form method="POST" action="{{ route('tabs.deactivate', $tab->id) }}">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item text-warning">
                                                                    <i class="bi bi-pause-circle me-2"></i>Disable Tab
                                                                </button>
                                                            </form>
                                                        </li>
                                                    @else
                                                        <li>
                                                            <form method="POST" action="{{ route('tabs.restore', $tab->id) }}">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item text-success">
                                                                    <i class="bi bi-play-circle me-2"></i>Enable Tab
                                                                </button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                    @if($tab->active_mac)
                                                        <li>
                                                            <form method="POST" action="{{ route('tabs.unregister_mac', $tab->id) }}">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item text-info">
                                                                    <i class="bi bi-hdd-network me-2"></i>Unregister MAC
                                                                </button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                @endif
                                                @if($canDeleteTabs)
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <form method="POST" action="{{ route('tabs.destroy', $tab->id) }}"
                                                              onsubmit="return confirm('Delete Tab {{ $tab->table_name }}?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                    class="dropdown-item {{ $creditsVal > 0 ? 'disabled text-secondary' : 'text-danger' }}"
                                                                    {{ $creditsVal > 0 ? 'disabled' : '' }}>
                                                                <i class="bi bi-trash me-2"></i>Delete Tab
                                                            </button>
                                                        </form>
                                                    </li>
                                                @endif
                                            </ul>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="16" class="text-center py-4 text-secondary">
                                No tabs configured yet.
                                @if($canCreateTabs)
                                    <a href="{{ route('tabs.create') }}" class="text-warning">Add your first Tab</a>.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Shared Modal: Cashin --}}
    <div class="modal fade" id="sharedCashinModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background:#132235; border:1px solid #233c58; color:#fff;">
                <div class="modal-header border-secondary">
                    <h6 class="modal-title text-warning fw-bold">
                        <i class="bi bi-cash-stack me-2"></i>Cashin: <span id="cashinModalTabTitle">Tab</span>
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="sharedCashinForm" action="">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Cashin Amount ($)</label>
                            <input type="number" step="1" min="1" name="amount" id="sharedCashinAmount"
                                   class="form-control bg-black text-warning fs-5 fw-bold border-secondary"
                                   placeholder="100.00" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Player Name (Optional)</label>
                            <input type="text" name="player_name" id="sharedCashinPlayerName"
                                   class="form-control bg-black text-white border-secondary" placeholder="e.g. John Doe">
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small text-secondary">Player Phone</label>
                                <input type="text" name="player_phone" id="sharedCashinPlayerPhone"
                                       class="form-control bg-black text-white border-secondary" placeholder="+1 555-0100">
                            </div>
                            <div class="col-6">
                                <label class="form-label small text-secondary">Player Card ID</label>
                                <input type="text" name="player_card_id" id="sharedCashinPlayerCardId"
                                       class="form-control bg-black text-white border-secondary" placeholder="CARD-1234">
                            </div>
                        </div>
                        <div class="small text-secondary fst-italic">
                            <i class="bi bi-shield-check me-1"></i>Player will generate their desired session PIN upon first locking the tab (Break Mode).
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success btn-sm fw-bold">
                            <i class="bi bi-check-lg me-1"></i>Process Cashin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Shared Modal: Cashout --}}
    <div class="modal fade" id="sharedCashoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background:#132235; border:1px solid #233c58; color:#fff;">
                <div class="modal-header border-secondary">
                    <h6 class="modal-title text-danger fw-bold">
                        <i class="bi bi-wallet2 me-2"></i>Cashout: <span id="cashoutModalTabTitle">Tab</span>
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="sharedCashoutForm" action="">
                    @csrf
                    <div class="modal-body text-center py-4">
                        <div class="text-secondary small mb-1">Available Tab Balance to Redeem</div>
                        <div class="fs-2 fw-bold text-warning font-monospace mb-3" id="cashoutModalBalance">$0.00</div>
                        <div id="cashoutModalPlayerWrap" class="mb-2 d-none">
                            <span class="badge bg-dark border border-secondary text-white" id="cashoutModalPlayerBadge"></span>
                        </div>
                        <div class="text-secondary small" id="cashoutModalOtpWrap"></div>
                        <div class="alert alert-warning border-0 small mt-3 text-start" style="background:#2a200a; color:#fbbf24;">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            This will record a direct Cage CASHOUT transaction, redeem the full balance, and close the session.
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger btn-sm fw-bold" id="cashoutModalConfirmBtn">
                            <i class="bi bi-cash me-1"></i>Confirm Cashout
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Shared Modal: Manage Tab Game Configs (Assign / Unassign / Set Primary) --}}
    <div class="modal fade" id="manageTabConfigsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="background:#132235; border:1px solid #233c58; color:#fff;">
                <div class="modal-header border-secondary">
                    <h6 class="modal-title text-warning fw-bold">
                        <i class="bi bi-controller me-2"></i>Manage Game Configs: <span id="tabCfgModalTitle">Tab</span>
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="tabCfgModalAlert" class="alert d-none border-0 py-2 px-3 small mb-3" role="alert"></div>

                    <form id="tabListAssignConfigForm" class="mb-4 pb-3 border-bottom border-secondary">
                        @csrf
                        <div class="row g-2 align-items-end">
                            <div class="col-md-7">
                                <label class="form-label small text-secondary mb-1">Add Game Configuration</label>
                                <select id="tabListAssignSelect" class="form-select form-select-sm bg-black text-white border-secondary" required>
                                    <option value="">-- Select Game Configuration --</option>
                                    @foreach($gameConfigs as $cfg)
                                        <option value="{{ $cfg->id }}" data-base-label="{{ $cfg->name }} ({{ $cfg->gameType?->name }})">
                                            {{ $cfg->name }} ({{ $cfg->gameType?->name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" id="tabListSetPrimaryCheck">
                                    <label class="form-check-label small text-white" for="tabListSetPrimaryCheck">
                                        Set as Primary
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-warning btn-sm fw-bold w-100" id="tabListAssignBtn">
                                    <i class="bi bi-plus-circle me-1"></i>Assign
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-uppercase text-white">Assigned Game Configs</span>
                        <span class="badge bg-info text-dark" id="tabListCfgCountBadge">0</span>
                    </div>
                    <div class="text-secondary mb-2" style="font-size:11px;">
                        Unassign configs that are no longer needed. The primary game config cannot be removed as every tab must have at least one config assigned.
                    </div>
                    <div id="tabListAssignedConfigsContainer" class="d-flex flex-column gap-2" style="max-height:240px; overflow-y:auto;"></div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    @include('tabs.partials.config_manager_helpers')
    <script>
        (function () {
            const showCreditSwitch = document.getElementById('showCreditSwitch');
            const liveSearchInput  = document.getElementById('tabsLiveSearchInput');
            const cashinModalEl    = document.getElementById('sharedCashinModal');
            const cashoutModalEl   = document.getElementById('sharedCashoutModal');
            const cfgModalEl       = document.getElementById('manageTabConfigsModal');

            const cashinModal  = cashinModalEl ? new bootstrap.Modal(cashinModalEl) : null;
            const cashoutModal = cashoutModalEl ? new bootstrap.Modal(cashoutModalEl) : null;
            const manageModal  = cfgModalEl ? new bootstrap.Modal(cfgModalEl) : null;

            let activeManageTabId = null;

            // 1. Working "Show credit" switch with localStorage persistence
            function applyCreditVisibility(visible) {
                document.querySelectorAll('.credit-sensitive').forEach(cell => {
                    if (visible) {
                        cell.textContent = cell.dataset.rawValue || cell.textContent;
                        cell.classList.remove('credit-masked');
                    } else {
                        cell.textContent = '••••';
                        cell.classList.add('credit-masked');
                    }
                });
            }

            if (showCreditSwitch) {
                const savedPref = localStorage.getItem('xplay_tabs_show_credit');
                if (savedPref !== null) {
                    showCreditSwitch.checked = savedPref === '1';
                }
                applyCreditVisibility(showCreditSwitch.checked);
                showCreditSwitch.addEventListener('change', function () {
                    localStorage.setItem('xplay_tabs_show_credit', this.checked ? '1' : '0');
                    applyCreditVisibility(this.checked);
                });
            }

            // 2. Instant live row search filter (on top of server search)
            if (liveSearchInput) {
                liveSearchInput.addEventListener('input', function () {
                    const q = this.value.trim().toLowerCase();
                    document.querySelectorAll('.tab-data-row').forEach(row => {
                        const haystack = row.dataset.search || '';
                        row.style.display = (!q || haystack.includes(q)) ? '' : 'none';
                    });
                });
            }

            // 3. Shared Cashin, Cashout & Manage Configs Modals
            function updateTableConfigCell(tabId, primaryName, configs) {
                const cell = document.getElementById(`tabConfigCell_${tabId}`);
                if (!cell) return;
                const extraCount = Math.max(0, configs.length - 1);
                const titles = configs.map(c => c.name).join(', ') || primaryName || 'None';
                cell.innerHTML = `
                    <div class="tab-cfg-wrap">
                        <span class="tab-cfg-badge" title="${TabConfigManager.escapeHtml(titles)}">
                            ${TabConfigManager.escapeHtml(primaryName || 'None')}
                        </span>
                        ${extraCount > 0 ? `<span class="badge bg-secondary flex-shrink-0" style="font-size:9px; padding:2px 4px;" title="${TabConfigManager.escapeHtml(titles)}">+${extraCount}</span>` : ''}
                        @if($canAssignCfg)
                        <button type="button"
                                class="btn btn-link btn-sm p-0 text-warning flex-shrink-0 manage-tab-configs-btn"
                                data-tab-id="${tabId}"
                                title="Manage / Unassign Game Configs">
                            <i class="bi bi-sliders"></i>
                        </button>
                        @endif
                    </div>
                `;
            }

            function renderTabListConfigs(tabId, primaryId, primaryName, configs) {
                const list = Array.isArray(configs) ? configs : [];
                TabConfigManager.renderConfigs({
                    listEl: document.getElementById('tabListAssignedConfigsContainer'),
                    countBadge: document.getElementById('tabListCfgCountBadge'),
                    selectEl: document.getElementById('tabListAssignSelect'),
                    assignedConfigs: list,
                    primaryConfigId: primaryId,
                    primaryConfigName: primaryName,
                    itemBg: '#0d1724',
                    borderColor: '#233c58',
                    showLimits: false,
                });
                updateTableConfigCell(tabId, primaryName, list);
            }

            function postTabListConfigAction(url, payload, btn = null) {
                if (!activeManageTabId) return;
                TabConfigManager.postAction({
                    url,
                    payload,
                    triggerBtn: btn,
                    alertEl: document.getElementById('tabCfgModalAlert'),
                    onUpdate: (data) => renderTabListConfigs(activeManageTabId, data.game_config_id, data.game_config_name, data.assigned_configs),
                });
            }

            document.addEventListener('click', function (e) {
                const cashinBtn = e.target.closest('.open-cashin-btn');
                if (cashinBtn && cashinModal) {
                    const d = cashinBtn.dataset;
                    document.getElementById('cashinModalTabTitle').textContent = `${d.tableName} (Tab #${d.tabNumber})`;
                    document.getElementById('sharedCashinForm').action = `/tabs/${d.tabId}/cashin`;
                    document.getElementById('sharedCashinAmount').value = '';
                    document.getElementById('sharedCashinPlayerName').value = d.playerName || '';
                    document.getElementById('sharedCashinPlayerPhone').value = d.playerPhone || '';
                    document.getElementById('sharedCashinPlayerCardId').value = d.playerCardId || '';
                    cashinModal.show();
                    return;
                }

                const cashoutBtn = e.target.closest('.open-cashout-btn');
                if (cashoutBtn && cashoutModal) {
                    const d = cashoutBtn.dataset;
                    document.getElementById('cashoutModalTabTitle').textContent = d.tableName;
                    document.getElementById('sharedCashoutForm').action = `/tabs/${d.tabId}/cashout`;
                    document.getElementById('cashoutModalBalance').textContent = `$${d.balance}`;
                    document.getElementById('cashoutModalConfirmBtn').innerHTML = `<i class="bi bi-cash me-1"></i>Confirm Cashout ($${TabConfigManager.escapeHtml(d.balance)})`;

                    const playerWrap = document.getElementById('cashoutModalPlayerWrap');
                    const playerBadge = document.getElementById('cashoutModalPlayerBadge');
                    if (d.playerName) {
                        playerBadge.textContent = `Player: ${d.playerName}`;
                        playerWrap.classList.remove('d-none');
                    } else {
                        playerWrap.classList.add('d-none');
                    }

                    const otpWrap = document.getElementById('cashoutModalOtpWrap');
                    otpWrap.innerHTML = d.otp
                        ? `Active PIN: <strong class="text-info font-monospace">${TabConfigManager.escapeHtml(d.otp)}</strong>`
                        : `Active PIN: <span class="badge bg-secondary">Not Set (Prompt on 1st Lock)</span>`;

                    cashoutModal.show();
                    return;
                }

                const openCfgBtn = e.target.closest('.manage-tab-configs-btn');
                if (openCfgBtn && manageModal) {
                    activeManageTabId = openCfgBtn.dataset.tabId;
                    TabConfigManager.hideAlert(document.getElementById('tabCfgModalAlert'));
                    document.getElementById('tabListSetPrimaryCheck').checked = false;
                    fetch(`/tabs/${activeManageTabId}/configs`, { headers: { 'Accept': 'application/json' } })
                        .then(res => res.json())
                        .then(data => {
                            if (!data.success) return;
                            document.getElementById('tabCfgModalTitle').textContent = `${data.table_name} (Tab #${data.tab_number})`;
                            renderTabListConfigs(activeManageTabId, data.game_config_id, data.game_config_name, data.assigned_configs || []);
                            manageModal.show();
                        });
                    return;
                }

                const unassignBtn = e.target.closest('.unassign-config-btn');
                if (unassignBtn && activeManageTabId && cfgModalEl?.contains(unassignBtn)) {
                    postTabListConfigAction(`/tabs/${activeManageTabId}/unassign-config`, { game_config_id: unassignBtn.dataset.configId }, unassignBtn);
                    return;
                }

                const primaryBtn = e.target.closest('.set-primary-config-btn');
                if (primaryBtn && activeManageTabId && cfgModalEl?.contains(primaryBtn)) {
                    postTabListConfigAction(`/tabs/${activeManageTabId}/assign-configs`, { game_config_id: primaryBtn.dataset.configId, mode: 'add', set_as_primary: 1 }, primaryBtn);
                }
            });

            document.getElementById('tabListAssignConfigForm')?.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!activeManageTabId) return;
                const selectEl = document.getElementById('tabListAssignSelect');
                const setPrimaryEl = document.getElementById('tabListSetPrimaryCheck');
                const btn = document.getElementById('tabListAssignBtn');
                if (!selectEl?.value) {
                    TabConfigManager.showAlert(document.getElementById('tabCfgModalAlert'), 'Please select a game configuration.', false);
                    return;
                }
                postTabListConfigAction(
                    `/tabs/${activeManageTabId}/assign-configs`,
                    {
                        game_config_id: selectEl.value,
                        mode: 'add',
                        set_as_primary: setPrimaryEl?.checked ? 1 : 0,
                    },
                    btn
                );
                if (setPrimaryEl) setPrimaryEl.checked = false;
            });
        })();
    </script>
    @endpush
</x-app-layout>
