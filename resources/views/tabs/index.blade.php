<x-app-layout>
    {{-- Custom Casino Terminal Styling --}}
    <style>
        .cage-header-bar {
            background: #0f1d2d;
            border-bottom: 2px solid #1a324b;
            padding: 10px 18px;
            font-size: 12px;
            color: #94a3b8;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .cage-kpi-val {
            font-weight: 700;
            color: #ffffff;
            font-family: monospace;
            font-size: 13px;
        }
        .cage-credits {
            color: #f59e0b !important;
            font-weight: 800;
        }
        .cage-btn-subtle {
            background: #172a3d;
            color: #e2e8f0;
            border: 1px solid #2a4365;
            font-size: 12px;
            font-weight: 600;
            padding: 5px 14px;
            border-radius: 4px;
            transition: all 0.2s;
        }
        .cage-btn-subtle:hover {
            background: #1e3a5f;
            color: #ffffff;
        }
        .cage-btn-exit {
            background: #b91c1c;
            color: #ffffff;
            border: 1px solid #ef4444;
            font-size: 12px;
            font-weight: 700;
            padding: 5px 16px;
            border-radius: 4px;
        }
        .cage-btn-exit:hover {
            background: #dc2626;
            color: #fff;
        }
        .jackpot-card {
            background: #0f1d2d;
            border: 1px solid #1f364d;
            border-radius: 6px;
            padding: 14px;
        }
        .tab-list-table {
            background: #0d1724;
            border: 1px solid #1c2e42;
            color: #cbd5e1;
            font-size: 12px;
            font-family: 'Segoe UI', sans-serif;
        }
        .tab-list-table thead th {
            background: #132235;
            color: #94a3b8;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.04em;
            border-bottom: 2px solid #233c58;
            padding: 9px 8px;
            white-space: nowrap;
        }
        .tab-list-table tbody td {
            padding: 8px 8px;
            border-bottom: 1px solid #162638;
            vertical-align: middle;
            font-family: monospace;
            font-size: 12px;
        }
        .tab-list-table tbody tr:hover {
            background: #15273c;
        }
        .badge-u {
            background: #065f46;
            color: #34d399;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 3px;
        }
        .badge-l {
            background: #7f1d1d;
            color: #f87171;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 3px;
        }
        .badge-y {
            color: #34d399;
            font-weight: 700;
        }
        .badge-n {
            color: #f87171;
            font-weight: 700;
        }
        .val-positive {
            color: #34d399;
            font-weight: 700;
        }
        .val-negative {
            color: #f87171;
            font-weight: 700;
        }
    </style>

    @php
        $tabPerms = auth()->user()?->permissions()->all() ?? [];
        $canViewDash   = in_array('view-dashboard', $tabPerms, true);
        $canCreateTabs = in_array('create-tabs', $tabPerms, true);
        $canEditTabs   = in_array('edit-tabs', $tabPerms, true);
        $canAssignCfg  = in_array('assign-tab-configs', $tabPerms, true);
        $canViewCfg    = in_array('view-game_configs', $tabPerms, true);
        $canCashin     = in_array('process-cashin', $tabPerms, true);
        $canCashout    = in_array('process-cashout', $tabPerms, true);
        $canLockTabs   = in_array('lock-tabs', $tabPerms, true);
    @endphp

    {{-- TOP KPI BAR --}}
    <div class="cage-header-bar mb-3 rounded-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2">
                <div>
                    <div>User: <strong class="text-white">{{ auth()->user()->name ?? 'Cashier' }}</strong></div>
                    <div>Period: <span class="text-white-50">{{ now()->format('d-m-Y') }}</span></div>
                    <div>Time: <span class="text-white-50">{{ now()->format('H:i') }}</span></div>
                </div>
            </div>

            <div>
                <div>Total in: <span class="cage-kpi-val">{{ number_format($totalIn, 2) }}</span></div>
                <div>Total out: <span class="cage-kpi-val">{{ number_format($totalOut, 2) }}</span></div>
                <div>Difference: <span class="cage-kpi-val {{ $difference >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($difference, 2) }}</span></div>
            </div>

            <div>
                <div>Total bet: <span class="cage-kpi-val">{{ number_format($totalBet, 2) }}</span></div>
                <div>Total win: <span class="cage-kpi-val">{{ number_format($totalWin, 2) }}</span></div>
                <div>Difference: <span class="cage-kpi-val {{ ($totalBet - $totalWin) >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($totalBet - $totalWin, 2) }}</span></div>
            </div>

            <div>
                <div>Opening Float: <span class="cage-kpi-val">0.00</span></div>
                <div>Float Balance: <span class="cage-kpi-val">0.00</span></div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn cage-btn-subtle" onclick="alert('Day & Shift session active');">
                    Day & Shift
                </button>
                @if($canViewDash)
                <a href="{{ route('dashboard') }}" class="btn cage-btn-subtle" title="Switch to Grid View">
                    <i class="bi bi-grid-fill me-1"></i>View (Grid)
                </a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn cage-btn-subtle">Logout</button>
                </form>
                @if($canViewDash)
                <a href="{{ route('dashboard') }}" class="btn cage-btn-exit">Exit</a>
                @endif
            </div>
        </div>
    </div>

    {{-- Session Flash Notifications --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 mb-3" style="background:#0f2e1a; color:#6fcf97;">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 mb-3" style="background:#2e1010; color:#eb5757;">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3">
        {{-- Left Column: Actions Panel --}}
        <div class="col-lg-2">
            <div class="jackpot-card mb-3">
                <div class="text-uppercase fw-bold text-secondary small mb-2">Actions</div>
                @if($canCreateTabs)
                <a href="{{ route('tabs.bulk_create') }}" class="btn btn-warning w-100 btn-sm fw-bold mb-2">
                    <i class="bi bi-collection-fill me-1"></i>Bulk Add Tabs
                </a>
                <a href="{{ route('tabs.create') }}" class="btn btn-outline-warning w-100 btn-sm fw-bold mb-2">
                    <i class="bi bi-plus-lg me-1"></i>New Single Tab
                </a>
                @endif
                @if($canViewCfg)
                <a href="{{ route('game_configs.index') }}" class="btn btn-outline-secondary w-100 btn-sm">
                    <i class="bi bi-gear-wide-connected me-1"></i>Game Configs
                </a>
                @endif
                @if(!$canCreateTabs && !$canViewCfg)
                <div class="text-secondary small">Read-only access</div>
                @endif
            </div>
        </div>

        {{-- Right Column: Main Table matching screenshot --}}
        <div class="col-lg-10">
            {{-- Filter & Count strip --}}
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 px-1">
                <div class="d-flex align-items-center gap-3">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="showCreditSwitch" checked>
                        <label class="form-check-label text-secondary small" for="showCreditSwitch">Show credit</label>
                    </div>
                    <span class="text-secondary small">
                        Machines: <strong class="text-white">{{ $machinesCount }}</strong>
                    </span>
                    <span class="text-secondary small">
                        Active: <strong class="text-success">{{ $activeCount }}</strong>
                        <span class="ms-1" style="color:#10b981;">●●●</span>
                    </span>
                </div>

                {{-- Tab Search --}}
                <form method="GET" action="{{ route('tabs.index') }}" class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 220px;">
                        <span class="input-group-text bg-black border-secondary text-secondary">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="search" class="form-control bg-black text-white border-secondary"
                            placeholder="Search tab/IP/MAC..." value="{{ request('search') }}">
                        @if(request('search'))
                            <a href="{{ route('tabs.index') }}" class="btn btn-outline-secondary border-secondary">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="table-responsive rounded-2 border border-secondary" style="border-color:#1e3247 !important;">
                <table class="table table-dark tab-list-table table-hover mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" title="Unlock / Lock status">U</th>
                            <th class="text-center">NO</th>
                            <th class="text-center" title="Enabled">E</th>
                            <th class="text-center" title="Free / Occupied">F</th>
                            <th class="text-center" title="Active / Online">A</th>
                            <th>NAME</th>
                            <th>DEN...</th>
                            <th class="text-end">CREDITS</th>
                            <th class="text-end">PROMO</th>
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
                    <tbody>
                        @forelse($tabs as $tab)
                            @php
                                $status = $tab->statusRecord;
                                $isUnlocked = ($tab->lock_status === 'unlocked');
                                $isEnabled  = ($tab->status == 1);
                                $isFree     = (!$status || $status->status === 'idle' || $status->current_balance == 0);
                                $isOnline   = $tab->isOnline();

                                $creditsVal = $status ? (float)$status->current_balance : 0.00;
                                $lastBetVal = $status ? (float)$status->shift_last_bet : 0.00;
                                $gamesVal   = $status ? (int)$status->shift_games_count : 0;
                                $inVal      = $status ? (float)$status->shift_total_in : 0.00;
                                $outVal     = $status ? (float)$status->shift_total_out : 0.00;
                                $balanceVal = $inVal - $outVal;
                                $betVal     = $status ? (float)$status->shift_total_bet : 0.00;
                            @endphp
                            <tr>
                                {{-- U --}}
                                <td class="text-center">
                                    <span class="{{ $isUnlocked ? 'badge-u' : 'badge-l' }}">
                                        {{ $isUnlocked ? 'U' : 'L' }}
                                    </span>
                                </td>

                                {{-- NO --}}
                                <td class="text-center fw-bold text-white">{{ $tab->tab_number }}</td>

                                {{-- E --}}
                                <td class="text-center">
                                    <span class="{{ $isEnabled ? 'badge-y' : 'badge-n' }}">
                                        {{ $isEnabled ? 'Y' : 'N' }}
                                    </span>
                                </td>

                                {{-- F --}}
                                <td class="text-center">
                                    <span class="{{ $isFree ? 'badge-y' : 'badge-n' }}">
                                        {{ $isFree ? 'Y' : 'N' }}
                                    </span>
                                </td>

                                {{-- A --}}
                                <td class="text-center">
                                    @php
                                        $telemetry = $status?->recovery_data['telemetry'] ?? null;
                                        $telemetryTooltip = $isOnline 
                                            ? ('Online (Heartbeat OK)' . ($telemetry && isset($telemetry['battery']) ? ' | Battery: ' . $telemetry['battery'] . '%' . (isset($telemetry['wifi_rssi']) ? ' | Wi-Fi: ' . $telemetry['wifi_rssi'] . 'dBm' : '') : ''))
                                            : ('Offline' . (!empty($telemetry['disconnect_reason']) ? ' (' . $telemetry['disconnect_reason'] . ')' : ''));
                                    @endphp
                                    <span class="{{ $isOnline ? 'badge-y' : 'badge-n' }}" title="{{ $telemetryTooltip }}">
                                        {{ $isOnline ? 'Y' : 'N' }}
                                    </span>
                                </td>

                                {{-- NAME --}}
                                <td class="fw-bold text-white" style="font-family:'Segoe UI', sans-serif;">
                                    <span title="IP: {{ $tab->ip_address ?? 'No IP' }} | MAC: {{ $tab->active_mac ?? 'No MAC' }}">
                                        {{ $tab->table_name }}
                                    </span>
                                </td>

                                {{-- DENOMINATION --}}
                                <td>{{ number_format($tab->denomination, 2) }}</td>

                                {{-- CREDITS --}}
                                <td class="text-end fw-bold {{ $creditsVal > 0 ? 'text-warning' : 'text-white-50' }}">
                                    ${{ number_format($creditsVal, 2) }}
                                </td>

                                {{-- PROMO --}}
                                <td class="text-end text-white-50">$0.00</td>

                                {{-- LAST BET --}}
                                <td class="text-end text-secondary">${{ number_format($lastBetVal, 2) }}</td>

                                {{-- GAMES --}}
                                <td class="text-center text-white-50">{{ $gamesVal }}</td>

                                {{-- IN --}}
                                <td class="text-end text-white">${{ number_format($inVal, 2) }}</td>

                                {{-- OUT --}}
                                <td class="text-end text-white">${{ number_format($outVal, 2) }}</td>

                                {{-- BALANCE --}}
                                <td class="text-end {{ $balanceVal >= 0 ? 'val-positive' : 'val-negative' }}">
                                    ${{ number_format($balanceVal, 2) }}
                                </td>

                                {{-- BET --}}
                                <td class="text-end text-white">${{ number_format($betVal, 2) }}</td>

                                {{-- CONFIG --}}
                                <td id="tabConfigCell_{{ $tab->id }}">
                                    <span class="badge" style="background:#1e293b; color:#38bdf8; font-size:10px; font-weight:normal;" title="{{ $tab->gameConfig?->name }}">
                                        {{ $tab->gameConfig?->name ?? 'None' }}
                                    </span>
                                    @if($tab->gameConfigs->count() > 1)
                                        <span class="badge bg-secondary" style="font-size:9px;" title="{{ $tab->gameConfigs->pluck('name')->join(', ') }}">
                                            +{{ $tab->gameConfigs->count() - 1 }}
                                        </span>
                                    @endif
                                    @if($canAssignCfg)
                                    <button type="button"
                                            class="btn btn-link btn-sm p-0 ms-1 text-warning manage-tab-configs-btn"
                                            data-tab-id="{{ $tab->id }}"
                                            title="Manage / Unassign Game Configs">
                                        <i class="bi bi-sliders"></i>
                                    </button>
                                    @endif
                                </td>

                                {{-- ACTIONS --}}
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        @if($canCashin)
                                        {{-- Cashin Button --}}
                                        <button type="button" class="btn btn-outline-success btn-sm px-2"
                                            title="Cashin / Add Balance"
                                            data-bs-toggle="modal" data-bs-target="#cashinModal{{ $tab->id }}">
                                            <i class="bi bi-plus-circle"></i>
                                        </button>
                                        @endif

                                        @if($canCashout && $creditsVal > 0)
                                        {{-- Cashout Button --}}
                                            <button type="button" class="btn btn-outline-warning btn-sm px-2"
                                                title="Cashout Balance (${{ number_format($creditsVal, 2) }})"
                                                data-bs-toggle="modal" data-bs-target="#cashoutModal{{ $tab->id }}">
                                                <i class="bi bi-wallet2"></i>
                                            </button>
                                        @endif

                                        @if($canLockTabs)
                                        {{-- Toggle Lock --}}
                                        <form method="POST" action="{{ route('tabs.toggle_lock', $tab->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-secondary btn-sm px-2"
                                                title="{{ $isUnlocked ? 'Lock Tab' : 'Unlock Tab' }}">
                                                <i class="bi {{ $isUnlocked ? 'bi-lock' : 'bi-unlock' }}"></i>
                                            </button>
                                        </form>
                                        @endif

                                        @if($canEditTabs)
                                        {{-- Edit --}}
                                        <a href="{{ route('tabs.edit', $tab->id) }}" class="btn btn-outline-primary btn-sm px-2" title="Edit Tab">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>

                            {{-- Modal: Cashin --}}
                            <div class="modal fade" id="cashinModal{{ $tab->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content" style="background:#132235; border:1px solid #233c58; color:#fff;">
                                        <div class="modal-header border-secondary">
                                            <h6 class="modal-title text-warning fw-bold">
                                                <i class="bi bi-cash-stack me-2"></i>Cashin: {{ $tab->table_name }} (Tab #{{ $tab->tab_number }})
                                            </h6>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST" action="{{ route('tabs.cashin', $tab->id) }}">
                                            @csrf
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label small text-secondary">Cashin Amount ($)</label>
                                                    <input type="number" step="1" min="1" name="amount" class="form-control bg-black text-warning fs-5 fw-bold border-secondary" placeholder="100.00" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small text-secondary">Player Name (Optional)</label>
                                                    <input type="text" name="player_name" class="form-control bg-black text-white border-secondary" value="{{ $status?->player_name }}" placeholder="e.g. John Doe">
                                                </div>
                                                <div class="row g-2 mb-2">
                                                    <div class="col-6">
                                                        <label class="form-label small text-secondary">Player Phone</label>
                                                        <input type="text" name="player_phone" class="form-control bg-black text-white border-secondary" value="{{ $status?->player_phone }}" placeholder="+1 555-0100">
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label small text-secondary">Player Card ID</label>
                                                        <input type="text" name="player_card_id" class="form-control bg-black text-white border-secondary" value="{{ $status?->player_card_id }}" placeholder="CARD-1234">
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

                            {{-- Modal: Cashout --}}
                            @if($creditsVal > 0)
                            <div class="modal fade" id="cashoutModal{{ $tab->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content" style="background:#132235; border:1px solid #233c58; color:#fff;">
                                        <div class="modal-header border-secondary">
                                            <h6 class="modal-title text-danger fw-bold">
                                                <i class="bi bi-wallet2 me-2"></i>Cashout: {{ $tab->table_name }}
                                            </h6>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST" action="{{ route('tabs.cashout', $tab->id) }}">
                                            @csrf
                                            <div class="modal-body text-center py-4">
                                                <div class="text-secondary small mb-1">Available Tab Balance to Redeem</div>
                                                <div class="fs-2 fw-bold text-warning font-monospace mb-3">
                                                    ${{ number_format($creditsVal, 2) }}
                                                </div>
                                                @if($status?->player_name)
                                                    <div class="badge bg-dark border border-secondary text-white mb-2">
                                                        Player: {{ $status->player_name }}
                                                    </div>
                                                @endif
                                                @if($status?->current_otp)
                                                    <div class="text-secondary small">
                                                        Active PIN: <strong class="text-info font-monospace">{{ $status->current_otp }}</strong>
                                                    </div>
                                                @elseif($status && (float)$status->current_balance > 0)
                                                    <div class="text-secondary small">
                                                        Active PIN: <span class="badge bg-secondary">Not Set (Prompt on 1st Lock)</span>
                                                    </div>
                                                @endif
                                                <div class="alert alert-warning border-0 small mt-3 text-start" style="background:#2a200a; color:#fbbf24;">
                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                    This will record a direct Cage CASHOUT transaction, redeem the full balance, and close the session.
                                                </div>
                                            </div>
                                            <div class="modal-footer border-secondary">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger btn-sm fw-bold">
                                                    <i class="bi bi-cash me-1"></i>Confirm Cashout (${{ number_format($creditsVal, 2) }})
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @endif

                        @empty
                            <tr>
                                <td colspan="17" class="text-center py-4 text-secondary">
                                    No tabs configured yet. <a href="{{ route('tabs.create') }}" class="text-warning">Add your first Tab</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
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
            let activeManageTabId = null;
            const modalEl = document.getElementById('manageTabConfigsModal');
            if (!modalEl) return;
            const manageModal = new bootstrap.Modal(modalEl);

            function updateTableConfigCell(tabId, primaryName, configs) {
                const cell = document.getElementById(`tabConfigCell_${tabId}`);
                if (!cell) return;
                const extraCount = Math.max(0, configs.length - 1);
                const titles = configs.map(c => c.name).join(', ');
                cell.innerHTML = `
                    <span class="badge" style="background:#1e293b; color:#38bdf8; font-size:10px; font-weight:normal;" title="${TabConfigManager.escapeHtml(primaryName || '')}">
                        ${TabConfigManager.escapeHtml(primaryName || 'None')}
                    </span>
                    ${extraCount > 0 ? `<span class="badge bg-secondary" style="font-size:9px;" title="${TabConfigManager.escapeHtml(titles)}">+${extraCount}</span>` : ''}
                    <button type="button"
                            class="btn btn-link btn-sm p-0 ms-1 text-warning manage-tab-configs-btn"
                            data-tab-id="${tabId}"
                            title="Manage / Unassign Game Configs">
                        <i class="bi bi-sliders"></i>
                    </button>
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
                const openBtn = e.target.closest('.manage-tab-configs-btn');
                if (openBtn) {
                    activeManageTabId = openBtn.dataset.tabId;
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
                if (unassignBtn && activeManageTabId && modalEl.contains(unassignBtn)) {
                    postTabListConfigAction(`/tabs/${activeManageTabId}/unassign-config`, { game_config_id: unassignBtn.dataset.configId }, unassignBtn);
                    return;
                }

                const primaryBtn = e.target.closest('.set-primary-config-btn');
                if (primaryBtn && activeManageTabId && modalEl.contains(primaryBtn)) {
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
