<x-app-layout>
    {{-- Cage Dashboard Custom CSS --}}
    <style>
        .cage-dashboard-root {
            background: transparent;
            min-height: calc(100vh - 70px);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            margin: -24px;
            padding: 16px 20px;
        }

        /* Top KPI Bar */
        .cage-top-bar {
            background: #0d1a29;
            border: 1px solid #1a2f47;
            border-radius: 6px;
            padding: 10px 18px;
            font-size: 12px;
            color: #94a3b8;
            margin-bottom: 16px;
        }
        .cage-kpi-bold {
            color: #ffffff;
            font-family: monospace;
            font-weight: 700;
            font-size: 13px;
        }

        /* Main Dashboard Two-Column Flex Layout */
        .cage-dashboard-main {
            display: flex;
            gap: 16px;
            align-items: flex-start;
            width: 100%;
            min-width: 0;
        }
        .cage-tabs-area {
            flex: 1 1 0%;
            min-width: 0;
            max-width: 100%;
            width: 100%;
        }
        .cage-sidebar-area {
            flex: 0 0 210px;
            width: 210px;
            min-width: 210px;
            position: sticky;
            top: 16px;
        }
        @media (max-width: 991px) {
            .cage-dashboard-main {
                flex-direction: column;
            }
            .cage-sidebar-area {
                flex: 1 1 auto;
                width: 100%;
                min-width: 0;
                position: static;
            }
        }

        /* 7-Column Grid Layout */
        .tab-grid-container {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 10px;
            width: 100%;
            min-width: 0;
        }
        @media (max-width: 1600px) {
            .tab-grid-container { grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 10px; }
        }
        @media (max-width: 1350px) {
            .tab-grid-container { grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 8px; }
        }
        @media (max-width: 1150px) {
            .tab-grid-container { grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; }
        }
        @media (max-width: 900px) {
            .tab-grid-container { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
        }
        @media (max-width: 680px) {
            .tab-grid-container { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
        }
        @media (max-width: 480px) {
            .tab-grid-container { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
        }

        /* Tab Card Styling */
        .tab-card {
            background: #111f30;
            border-radius: 8px;
            padding: 10px 6px;
            text-align: center;
            cursor: pointer;
            transition: all 0.18s ease-in-out;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 118px;
            user-select: none;
            box-sizing: border-box;
            min-width: 0;
            max-width: 100%;
            overflow: hidden;
        }
        .tab-card:hover {
            transform: translateY(-2px);
            filter: brightness(1.12);
        }

        /* Status Borders */
        .tab-card.border-idle {
            border: 2px solid #10b981; /* Emerald Green - Free (F = 'Y') */
        }
        .tab-card.border-active,
        .tab-card.border-not-free {
            border: 2px solid #ef4444; /* Red - Occupied / In-use (F = 'N') */
            box-shadow: 0 0 14px rgba(239, 68, 68, 0.45);
        }
        .tab-card.border-locked {
            border: 2px solid #f59e0b; /* Golden Amber - Locked (Break Mode) */
            box-shadow: 0 0 14px rgba(245, 158, 11, 0.45);
        }
        .tab-card.border-disabled {
            border: 2px solid #334155; /* Slate */
            opacity: 0.6;
        }

        /* Card Content */
        .tab-card-num {
            font-size: 22px;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.1;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }
        .tab-card-session {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin-bottom: 2px;
            min-width: 0;
            max-width: 100%;
        }
        .tab-card-player {
            font-size: 11px;
            font-weight: 700;
            color: #38bdf8;
            line-height: 1.2;
            margin-bottom: 1px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
            display: block;
        }
        .tab-card-metrics {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            font-size: 10px;
            font-family: monospace;
            line-height: 1.2;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }
        .tab-card-name {
            font-size: 12px;
            color: #94a3b8;
            font-weight: 500;
            letter-spacing: 0.02em;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
            display: block;
        }
        .tab-card-balance {
            font-family: monospace;
            font-size: 15px;
            font-weight: 700;
            color: #38bdf8;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }
        .tab-card.border-active .tab-card-balance,
        .tab-card.border-not-free .tab-card-balance,
        .tab-card.border-locked .tab-card-balance {
            color: #fbbf24;
        }

        /* Right Sidebar Panel */
        .cage-sidebar-panel {
            background: #0d1a29;
            border: 1px solid #1a2f47;
            border-radius: 6px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 520px;
            box-sizing: border-box;
            width: 100%;
        }
        .cage-action-btn {
            background: #172a3d;
            color: #e2e8f0;
            border: 1px solid #2a4365;
            font-size: 13px;
            font-weight: 600;
            padding: 10px 14px;
            border-radius: 6px;
            width: 100%;
            text-align: center;
            display: block;
            text-decoration: none;
            transition: all 0.2s;
            margin-bottom: 10px;
        }
        .cage-action-btn:hover {
            background: #1e3a5f;
            color: #ffffff;
        }
        .cage-btn-exit-solid {
            background: #b91c1c;
            color: #ffffff;
            border: 1px solid #ef4444;
            font-size: 13px;
            font-weight: 700;
            padding: 10px 14px;
            border-radius: 6px;
            width: 100%;
            text-align: center;
            display: block;
            text-decoration: none;
            transition: all 0.2s;
        }
        .cage-btn-exit-solid:hover {
            background: #dc2626;
            color: #ffffff;
        }
    </style>

    <div class="cage-dashboard-root">

        {{-- Flash Alerts --}}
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

        {{-- TOP KPI STRIP (Matching Screenshot) --}}
        <div class="cage-top-bar">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                {{-- Column 1: User / Period / Time --}}
                <div class="d-flex align-items-center gap-2">
                    <div>
                        <div>User: <strong class="text-white">{{ auth()->user()->name ?? 'Cashier' }}</strong></div>
                        <div>Period: <span class="text-white-50">{{ now()->format('d-m-Y') }}</span></div>
                        <div>Time: <span class="text-white-50">{{ now()->format('H:i') }}</span></div>
                    </div>
                </div>

                {{-- Column 2: Total in / out / difference --}}
                <div>
                    <div>Total in: <span class="cage-kpi-bold">{{ number_format($totalIn, 2) }}</span></div>
                    <div>Total out: <span class="cage-kpi-bold">{{ number_format($totalOut, 2) }}</span></div>
                    <div>Difference: <span class="cage-kpi-bold {{ $difference >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($difference, 2) }}</span></div>
                </div>

                {{-- Column 3: Total bet / win / difference --}}
                <div>
                    <div>Total bet: <span class="cage-kpi-bold">{{ number_format($totalBet, 2) }}</span></div>
                    <div>Total win: <span class="cage-kpi-bold">{{ number_format($totalWin, 2) }}</span></div>
                    <div>Difference: <span class="cage-kpi-bold {{ $betWinDiff >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($betWinDiff, 2) }}</span></div>
                </div>

                {{-- Column 4: Machines & Active --}}
                <div>
                    <div>Machines: <strong class="text-white">{{ $machinesCount }}</strong></div>
                    <div>Active: <strong class="text-success">{{ $activeCount }}</strong> <span style="color:#10b981;">●●●</span></div>
                </div>

                {{-- Far Right Gear --}}
                @if(auth()->user()?->hasPermission('view-tabs'))
                <div>
                    <a href="{{ route('tabs.index') }}" class="text-secondary fs-5" title="Settings / Tabs Configuration">
                        <i class="bi bi-gear-fill"></i>
                    </a>
                </div>
                @endif
            </div>
        </div>

        {{-- MAIN BODY: Grid on left + Sidebar on right --}}
        <div class="cage-dashboard-main">
            {{-- Main 7-Column Grid of Tabs --}}
            <div class="cage-tabs-area">
                <div class="tab-grid-container" id="tabGrid">
                    @forelse($tabs as $tab)
                        @php
                            $status = $tab->statusRecord;
                            $session = $tab->currentSession;
                            $balance = $status ? (float)$status->current_balance : 0.00;
                            $hasBalance = ($balance > 0);
                            $isLocked = ($tab->lock_status === 'locked' || $tab->lock_status === 'break');
                            $isDisabled = ($tab->status == 0);

                            // F column status: 'Y' when free/idle (no balance/no player), 'N' when occupied/in-use
                            $isFree = (!$status || $status->status === 'idle' || $balance == 0);
                            $isNotFree = !$isFree; // Value is 'N' for 'F' column

                            // Active tab and active session check:
                            $isActiveTab = ($tab->status == 1);
                            $hasActiveSession = $isActiveTab && (
                                ($session && $session->status === 'active') ||
                                ($status && $status->status === 'active') ||
                                $isNotFree
                            );

                            $playerName = $session?->player_name ?: ($status?->player_name ?: null);
                            $currentBet = $status ? (float)($status->last_bet_amount ?? $status->shift_last_bet ?? 0.00) : 0.00;
                            $currentWin = $status ? (float)($status->last_win_amount ?? 0.00) : 0.00;

                            // Determine border class:
                            // Disabled -> Slate; Locked -> Golden Amber; 'N' for 'F' column -> Red; Free -> Emerald Green
                            $borderClass = 'border-idle';
                            if ($isDisabled) {
                                $borderClass = 'border-disabled';
                            } elseif ($isLocked) {
                                $borderClass = 'border-locked';
                            } elseif ($isNotFree) {
                                $borderClass = 'border-not-free';
                            }
                        @endphp

                        <div class="tab-card {{ $borderClass }}" onclick="openTabDrawer({{ $tab->id }})" title="Click to manage Tab #{{ $tab->tab_number }}{{ $playerName ? ' | Player: ' . $playerName : '' }}">
                            <div class="tab-card-num">
                                {{ $tab->tab_number }}
                                @if($isLocked)
                                    <i class="bi bi-lock-fill text-warning ms-1" style="font-size:13px;" title="{{ $tab->lock_status === 'break' ? 'Break Mode (Locked)' : 'Locked' }}"></i>
                                @endif
                                @php
                                    $telemetry = $status?->recovery_data['telemetry'] ?? null;
                                @endphp
                                @if($telemetry && isset($telemetry['battery']))
                                    <span class="ms-1" style="font-size:10px; font-weight:normal; opacity:0.85;" title="Battery: {{ $telemetry['battery'] }}%{{ !empty($telemetry['is_charging']) ? ' (Charging)' : '' }}{{ isset($telemetry['wifi_rssi']) ? ' | Wi-Fi: ' . $telemetry['wifi_rssi'] . 'dBm' : '' }}">
                                        <i class="bi {{ !empty($telemetry['is_charging']) ? 'bi-battery-charging text-warning' : ($telemetry['battery'] <= 20 ? 'bi-battery text-danger' : 'bi-battery-half text-white-50') }}"></i>{{ $telemetry['battery'] }}%
                                    </span>
                                @endif
                            </div>

                            @if($hasActiveSession)
                                <div class="tab-card-session">
                                    <div class="tab-card-player" title="Player: {{ $playerName ?? 'Player-' . $tab->tab_number }}">
                                        <i class="bi bi-person-fill text-info me-1" style="font-size:10px;"></i>{{ Str::limit($playerName ?? 'Player-' . $tab->tab_number, 14) }}
                                    </div>
                                    <div class="tab-card-metrics" title="Current Bet: ${{ number_format($currentBet, 2) }} | Current Win: ${{ number_format($currentWin, 2) }}">
                                        <span><span class="text-white-50">Bet:</span> <strong class="text-info">${{ number_format($currentBet, 2) }}</strong></span>
                                        <span><span class="text-white-50">Win:</span> <strong class="{{ $currentWin > 0 ? 'text-success' : 'text-white-50' }}">${{ number_format($currentWin, 2) }}</strong></span>
                                    </div>
                                </div>
                            @endif

                            <div class="tab-card-name">{{ $tab->table_name }}</div>
                            <div class="tab-card-balance">${{ number_format($balance, 2) }}</div>
                        </div>
                    @empty
                        <div class="w-100 text-center py-5 text-secondary" style="grid-column: 1 / -1;">
                            No tabs configured. <a href="{{ route('tabs.create') }}" class="text-warning">Deploy tabs</a>.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Right Sidebar --}}
            <div class="cage-sidebar-area">
                <div class="cage-sidebar-panel">
                    <div>
                        <div class="mb-4">
                            <div class="text-secondary small">Opening Float:</div>
                            <div class="cage-kpi-bold fs-5">0.00</div>
                        </div>
                        <div class="mb-4">
                            <div class="text-secondary small">Float Balance:</div>
                            <div class="cage-kpi-bold fs-5">0.00</div>
                        </div>
                    </div>

                    <div>
                        <button type="button" class="cage-action-btn" onclick="alert('Day & Shift active');">
                            Day & Shift
                        </button>

                        @if(auth()->user()?->hasPermission('view-tabs'))
                        <a href="{{ route('tabs.index') }}" class="cage-action-btn" title="Toggle List View">
                            <i class="bi bi-list-ul me-1"></i>View (List)
                        </a>
                        @endif

                        @if(auth()->user()?->hasPermission('view-game_configs'))
                        <a href="{{ route('game_configs.index') }}" class="cage-action-btn" title="Game Configurations">
                            <i class="bi bi-gear-wide-connected me-1"></i>Game Config
                        </a>
                        @endif

                        <form method="POST" action="{{ route('logout') }}" class="mb-2">
                            @csrf
                            <button type="submit" class="cage-action-btn">Logout</button>
                        </form>

                        @if(auth()->user()?->hasPermission('view-tabs'))
                        <a href="{{ route('tabs.index') }}" class="cage-btn-exit-solid">Exit</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- ══════════════════════════════════════════════════════════
         CASHIER TAB MANAGEMENT MODAL / DRAWER
         ══════════════════════════════════════════════════════════ --}}
    <div class="modal fade" id="tabDrawerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="background:#101e2e; border:1px solid #1f364d; color:#e2e8f0; border-radius:10px;">
                
                {{-- Header with Tab Info Banner --}}
                <div class="modal-header border-secondary py-3 px-4" style="background:#0c1724;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="badge rounded-circle p-3 bg-primary fs-5 fw-bold" id="drawer_tab_number">1</div>
                        <div>
                            <h5 class="modal-title fw-bold text-white mb-0" id="drawer_tab_name">Amatic-1</h5>
                            <div class="small text-secondary" id="drawer_tab_network">IP: 192.168.1.101 | MAC: 00:E0:4C:68:00:01</div>
                            <div class="small" id="drawer_tab_telemetry" style="font-size:11px; margin-top:2px;"></div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge" id="drawer_lock_badge" style="font-size:11px;">UNLOCKED</span>
                        <span class="badge bg-success" id="drawer_online_badge" style="font-size:11px;">ONLINE</span>
                        <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="modal"></button>
                    </div>
                </div>

                <div class="modal-body p-4">
                    {{-- Balance & Session Summary Banner --}}
                    <div class="p-3 rounded-2 mb-4 d-flex justify-content-between align-items-center" style="background:#09131d; border:1px solid #1a2f47;">
                        <div>
                            <div class="text-secondary small">CURRENT BALANCE (PURE CASH / NO CHIPS)</div>
                            <div class="fs-2 fw-bold text-warning font-monospace" id="drawer_balance">$0.00</div>
                            <div class="small text-secondary" id="drawer_player_info">No active player assigned</div>
                        </div>
                        <div class="text-end">
                            <div class="text-secondary small">ACTIVE SESSION PIN</div>
                            <div class="fs-3 fw-bold font-monospace text-info" id="drawer_otp">&mdash;&mdash;&mdash;&mdash;</div>
                            <div class="small text-white-50" id="drawer_active_config">Game: Roulette</div>
                        </div>
                    </div>

                    @php
                        $dashPerms = auth()->user()?->permissions()->all() ?? [];
                        $canCashin = in_array('process-cashin', $dashPerms, true);
                        $canCashout = in_array('process-cashout', $dashPerms, true);
                        $canAssignCfg = in_array('assign-tab-configs', $dashPerms, true);
                        $canLockTab = in_array('lock-tabs', $dashPerms, true);
                        $canRestoreTab = in_array('restore-tab-state', $dashPerms, true);
                    @endphp

                    {{-- Action Tabs --}}
                    <ul class="nav nav-pills mb-3 border-bottom border-secondary pb-2" id="drawerTabNav" role="tablist">
                        @if($canCashin)
                        <li class="nav-item">
                            <button class="nav-link btn-sm" id="tab-cashin-btn" data-bs-toggle="pill" data-bs-target="#pane-cashin" type="button">
                                <i class="bi bi-plus-circle me-1"></i>Buyin / Assign Player
                            </button>
                        </li>
                        @endif
                        @if($canCashout)
                        <li class="nav-item">
                            <button class="nav-link btn-sm" id="tab-cashout-btn" data-bs-toggle="pill" data-bs-target="#pane-cashout" type="button">
                                <i class="bi bi-wallet2 me-1"></i>Cashout
                            </button>
                        </li>
                        @endif
                        <li class="nav-item">
                            <button class="nav-link btn-sm" id="tab-config-btn" data-bs-toggle="pill" data-bs-target="#pane-config" type="button">
                                <i class="bi bi-controller me-1"></i>{{ $canAssignCfg ? 'Assign Game Config' : 'Game Configs' }}
                            </button>
                        </li>
                        @if($canLockTab)
                        <li class="nav-item">
                            <button class="nav-link btn-sm" id="tab-lock-btn" data-bs-toggle="pill" data-bs-target="#pane-lock" type="button">
                                <i class="bi bi-shield-lock me-1"></i>Lock / Break
                            </button>
                        </li>
                        @endif
                        @if($canRestoreTab)
                        <li class="nav-item">
                            <button class="nav-link btn-sm text-info" id="tab-recovery-btn" data-bs-toggle="pill" data-bs-target="#pane-recovery" type="button">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Disaster Recovery
                            </button>
                        </li>
                        @endif
                    </ul>

                    <div class="tab-content" id="drawerTabContent">
                        {{-- 1. CASHIN / ASSIGN PLAYER PANE --}}
                        <div class="tab-pane fade show active" id="pane-cashin" role="tabpanel">
                            <form id="cashinForm" method="POST" action="">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label text-secondary small">Buyin Amount ($) <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-black border-secondary text-warning fw-bold">$</span>
                                            <input type="number" step="1" min="1" name="amount" class="form-control bg-black text-warning fs-5 fw-bold border-secondary" placeholder="100.00" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label text-secondary small">Player Name</label>
                                        <input type="text" name="player_name" id="cashin_player_name" class="form-control bg-black text-white border-secondary" placeholder="e.g. John Doe">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label text-secondary small">Player Phone</label>
                                        <input type="text" name="player_phone" id="cashin_player_phone" class="form-control bg-black text-white border-secondary" placeholder="+1 555-0100">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label text-secondary small">Player Card ID / Member ID</label>
                                        <input type="text" name="player_card_id" id="cashin_player_card" class="form-control bg-black text-white border-secondary" placeholder="VIP-CARD-001">
                                    </div>
                                    <div class="col-12">
                                        <div class="alert alert-dark border-secondary small text-secondary mb-2">
                                            <i class="bi bi-shield-check text-success me-1"></i>
                                            Transacted directly through Cage ledger as pure cash. Player will set their desired session PIN upon first locking the tab (Break Mode).
                                        </div>
                                        <button type="submit" class="btn btn-success fw-bold px-4 py-2">
                                            <i class="bi bi-check-lg me-1"></i>Process Buyin &amp; Start Session
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                        {{-- 2. CASHOUT PANE --}}
                        <div class="tab-pane fade" id="pane-cashout" role="tabpanel">
                            <form id="cashoutForm" method="POST" action="">
                                @csrf
                                <div class="text-center py-3">
                                    <div class="text-secondary small mb-1">Balance Available for Cashout</div>
                                    <div class="fs-1 fw-bold text-warning font-monospace mb-3" id="cashout_balance_display">$0.00</div>
                                    
                                    <div class="alert alert-warning border-0 small text-start mx-auto mb-4" style="background:#2a1f0a; color:#fbbf24; max-width:500px;">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                        Clicking below will record a direct Cage CASHOUT ledger transaction, redeem the full currency balance, close the active player session, and return the tab to idle.
                                    </div>

                                    <button type="submit" class="btn btn-danger fw-bold px-5 py-2" id="cashoutSubmitBtn">
                                        <i class="bi bi-wallet2 me-1"></i>Confirm &amp; Redeem Cashout
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- 3. ASSIGN / UNASSIGN GAME CONFIG PANE --}}
                        <div class="tab-pane fade" id="pane-config" role="tabpanel">
                            <div id="configActionAlert" class="alert d-none border-0 py-2 px-3 small mb-3" role="alert"></div>

                            @if($canAssignCfg)
                            <form id="assignConfigForm" method="POST" action="" class="mb-4 pb-3 border-bottom border-secondary">
                                @csrf
                                <div class="mb-2">
                                    <label class="form-label text-secondary small">Add / Assign Game Configuration to this Tab</label>
                                    <select name="game_config_id" id="assign_game_config_select" class="form-select bg-black text-white border-secondary" required>
                                        <option value="">-- Select Game Configuration --</option>
                                        @foreach($gameConfigs as $cfg)
                                            <option value="{{ $cfg->id }}" data-base-label="{{ $cfg->name }} ({{ $cfg->gameType?->name }}) - Limits: {{ $cfg->min_bet }} to {{ $cfg->max_bet }}">
                                                {{ $cfg->name }} ({{ $cfg->gameType?->name }}) - Limits: {{ $cfg->min_bet }} to {{ $cfg->max_bet }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-check mb-3">
                                    <input type="hidden" name="set_as_primary" value="0">
                                    <input class="form-check-input" type="checkbox" name="set_as_primary" value="1" id="assign_set_primary">
                                    <label class="form-check-label text-white small" for="assign_set_primary">
                                        Set as Primary Default Game Config
                                    </label>
                                    <div class="form-text text-secondary" style="font-size:11px;">
                                        Leave unchecked to add this config as an additional game without changing the tab's primary config.
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-warning fw-bold px-4 btn-sm" id="assignConfigSubmitBtn">
                                    <i class="bi bi-plus-circle me-1"></i>Assign Config to Tab
                                </button>
                            </form>
                            @endif

                            <div id="assignedConfigsSection">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="text-white fw-bold mb-0 small text-uppercase">
                                        <i class="bi bi-list-check text-warning me-1"></i>Currently Assigned Game Configs
                                    </h6>
                                    <span class="badge bg-info text-dark" id="assignedConfigsCountBadge">0</span>
                                </div>
                                <div class="text-secondary mb-2" style="font-size:11px;">
                                    Unassign configs that are no longer needed. The primary game config cannot be removed as every tab must keep at least one game config assigned.
                                </div>
                                <div id="assignedConfigsList" class="d-flex flex-column gap-2" style="max-height:220px; overflow-y:auto;"></div>
                            </div>
                        </div>

                        {{-- 4. LOCK / BREAK PANE --}}
                        <div class="tab-pane fade" id="pane-lock" role="tabpanel">
                            <form id="toggleLockForm" method="POST" action="">
                                @csrf
                                <div class="p-3 text-center">
                                    <div class="mb-3">Current Lock Status: <strong class="fs-5 text-white" id="current_lock_label">UNLOCKED</strong></div>
                                    <p class="text-secondary small mb-4">
                                        Locking the tab prevents unauthorized betting while player takes a break. The session, balance, and PIN are strictly preserved.
                                    </p>
                                    <button type="submit" class="btn btn-outline-warning fw-bold px-4 py-2" id="toggleLockBtn">
                                        <i class="bi bi-lock me-1"></i>Toggle Lock / Break
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- 5. DISASTER RECOVERY & FAILURE RESTORATION PANE --}}
                        <div class="tab-pane fade" id="pane-recovery" role="tabpanel">
                            <div class="p-3 rounded" style="background:#09131d; border:1px solid #1a2f47;">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="text-info fw-bold mb-0">
                                        <i class="bi bi-hdd-network me-2"></i>Failure Management &amp; State Recovery Snapshot
                                    </h6>
                                    <span class="badge bg-dark border border-secondary text-secondary" id="recovery_synced_badge">Synced: Just now</span>
                                </div>
                                <p class="text-secondary small mb-3">
                                    In case of network dropout, crash, or tab hardware reboot, this snapshot restores the exact session, PIN, and balance to the Tab hardware.
                                </p>
                                <pre class="p-3 rounded text-warning small font-monospace" style="background:#050c14; border:1px solid #142232; max-height:160px; overflow-y:auto;" id="recovery_json_preview">{ ... }</pre>
                                
                                <button type="button" class="btn btn-outline-info btn-sm fw-bold mt-2" onclick="triggerRestore()">
                                    <i class="bi bi-arrow-repeat me-1"></i>Push Recovery Snapshot to Tab
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-secondary py-2 px-4" style="background:#0c1724;">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    @include('tabs.partials.config_manager_helpers')
    <script>
        let currentTabId = null;
        const drawerModal = new bootstrap.Modal(document.getElementById('tabDrawerModal'));

        function openTabDrawer(tabId) {
            currentTabId = tabId;

            // Set Form action URLs
            const cashinForm = document.getElementById('cashinForm');
            if (cashinForm) cashinForm.action = `/dashboard/tab/${tabId}/cashin`;
            const cashoutForm = document.getElementById('cashoutForm');
            if (cashoutForm) cashoutForm.action = `/dashboard/tab/${tabId}/cashout`;
            const toggleLockForm = document.getElementById('toggleLockForm');
            if (toggleLockForm) toggleLockForm.action = `/dashboard/tab/${tabId}/toggle-lock`;
            const assignConfigForm = document.getElementById('assignConfigForm');
            if (assignConfigForm) assignConfigForm.action = `/dashboard/tab/${tabId}/assign-config`;

            const firstNavTabBtn = document.querySelector('#drawerTabNav .nav-link');
            if (firstNavTabBtn) {
                bootstrap.Tab.getOrCreateInstance(firstNavTabBtn).show();
            }

            // Fetch live tab details
            fetch(`/dashboard/tab/${tabId}/details`)
                .then(res => res.json())
                .then(data => {
                    if (!data.success) return;

                    const t = data.tab;
                    const s = data.status;

                    document.getElementById('drawer_tab_number').innerText = t.tab_number;
                    document.getElementById('drawer_tab_name').innerText = t.table_name;
                    document.getElementById('drawer_tab_network').innerText = `IP: ${t.ip_address || 'Unassigned'} | MAC: ${t.active_mac || 'Unbound'}`;

                    // Online status badge
                    const onlineBadge = document.getElementById('drawer_online_badge');
                    if (t.connection_status === 'online') {
                        onlineBadge.className = 'badge bg-success';
                        onlineBadge.innerText = 'ONLINE';
                    } else {
                        onlineBadge.className = 'badge bg-danger';
                        onlineBadge.innerText = 'OFFLINE';
                    }

                    // Hardware Telemetry
                    const telemEl = document.getElementById('drawer_tab_telemetry');
                    const telem = (s.recovery_data && s.recovery_data.telemetry) ? s.recovery_data.telemetry : null;
                    if (telem) {
                        let parts = [];
                        if (telem.battery !== undefined) {
                            const battIcon = telem.is_charging ? 'bi-battery-charging text-warning' : (telem.battery > 20 ? 'bi-battery-full text-success' : 'bi-battery text-danger');
                            parts.push(`<span><i class="bi ${battIcon} me-1"></i>Battery: <strong>${telem.battery}%</strong>${telem.is_charging ? ' ⚡' : ''}</span>`);
                        }
                        if (telem.wifi_rssi !== undefined) {
                            const wifiColor = telem.wifi_rssi > -65 ? 'text-success' : (telem.wifi_rssi > -80 ? 'text-warning' : 'text-danger');
                            parts.push(`<span><i class="bi bi-wifi ${wifiColor} me-1"></i>Wi-Fi: <strong>${telem.wifi_rssi} dBm</strong></span>`);
                        }
                        if (telem.app_version) {
                            parts.push(`<span class="text-white-50"><i class="bi bi-app me-1"></i>v${telem.app_version}</span>`);
                        }
                        if (telem.tab_connected === false && telem.disconnect_reason) {
                            parts.push(`<span class="badge bg-danger text-white"><i class="bi bi-exclamation-octagon me-1"></i>${telem.disconnect_reason}</span>`);
                        }
                        telemEl.innerHTML = parts.join(' &bull; ') || '<span class="text-secondary">No hardware metrics</span>';
                    } else {
                        telemEl.innerHTML = '<span class="text-secondary"><i class="bi bi-cpu me-1"></i>No hardware telemetry reported yet</span>';
                    }

                    // Lock status badge
                    const lockBadge = document.getElementById('drawer_lock_badge');
                    if (t.lock_status === 'unlocked') {
                        lockBadge.className = 'badge bg-success';
                        lockBadge.innerText = 'UNLOCKED';
                        document.getElementById('current_lock_label').innerText = 'UNLOCKED';
                        document.getElementById('toggleLockBtn').innerHTML = '<i class="bi bi-lock me-1"></i>Lock Tab (Break Mode)';
                    } else {
                        lockBadge.className = 'badge bg-warning text-dark';
                        lockBadge.innerText = t.lock_status.toUpperCase();
                        document.getElementById('current_lock_label').innerText = t.lock_status.toUpperCase();
                        document.getElementById('toggleLockBtn').innerHTML = '<i class="bi bi-unlock me-1"></i>Unlock Tab';
                    }

                    // Balance & Player
                    const bal = parseFloat(s.current_balance || 0).toFixed(2);
                    document.getElementById('drawer_balance').innerText = '$' + bal;
                    document.getElementById('cashout_balance_display').innerText = '$' + bal;

                    if (s.player_name) {
                        document.getElementById('drawer_player_info').innerText = `Player: ${s.player_name} (${s.player_phone || 'No Phone'})`;
                        document.getElementById('cashin_player_name').value = s.player_name;
                        document.getElementById('cashin_player_phone').value = s.player_phone || '';
                        document.getElementById('cashin_player_card').value = s.player_card_id || '';
                    } else {
                        document.getElementById('drawer_player_info').innerText = 'No active player assigned';
                        document.getElementById('cashin_player_name').value = '';
                        document.getElementById('cashin_player_phone').value = '';
                        document.getElementById('cashin_player_card').value = '';
                    }

                    // PIN
                    document.getElementById('drawer_otp').innerText = s.current_otp ? s.current_otp : (bal > 0 ? 'Not Set (1st Lock)' : '------');
                    document.getElementById('drawer_active_config').innerText = `Config: ${t.game_config_name || 'None'}`;

                    // Config selector & assigned configs list
                    TabConfigManager.hideAlert(document.getElementById('configActionAlert'));
                    const setPrimaryEl = document.getElementById('assign_set_primary');
                    if (setPrimaryEl) setPrimaryEl.checked = false;
                    renderDashboardAssignedConfigs(t.assigned_configs || [], t.game_config_id, t.game_config_name);

                    // Enable/disable cashout button based on balance
                    const cashoutBtn = document.getElementById('cashoutSubmitBtn');
                    if (parseFloat(bal) > 0) {
                        cashoutBtn.disabled = false;
                    } else {
                        cashoutBtn.disabled = true;
                    }

                    // Recovery data
                    document.getElementById('recovery_synced_badge').innerText = `Synced: ${s.last_synced_at || 'Just now'}`;
                    document.getElementById('recovery_json_preview').innerText = JSON.stringify(s.recovery_data || {
                        tab_id: t.id,
                        tab_name: t.table_name,
                        balance: bal,
                        otp: s.current_otp,
                        player: s.player_name,
                    }, null, 2);

                    // Show drawer
                    drawerModal.show();
                })
                .catch(err => {
                    console.error('Error fetching tab details:', err);
                });
        }

        function renderDashboardAssignedConfigs(assignedConfigs, primaryConfigId, primaryConfigName) {
            TabConfigManager.renderConfigs({
                listEl: document.getElementById('assignedConfigsList'),
                countBadge: document.getElementById('assignedConfigsCountBadge'),
                selectEl: document.getElementById('assign_game_config_select'),
                headerEl: document.getElementById('drawer_active_config'),
                assignedConfigs,
                primaryConfigId,
                primaryConfigName,
                itemBg: '#09131d',
                borderColor: '#1a2f47',
                showLimits: true,
                readOnly: @json(!$canAssignCfg),
            });
        }

        function postDashboardConfigAction(url, payload, triggerBtn = null) {
            if (!currentTabId) return;
            TabConfigManager.postAction({
                url,
                payload,
                triggerBtn,
                alertEl: document.getElementById('configActionAlert'),
                onUpdate: (data) => renderDashboardAssignedConfigs(data.assigned_configs, data.game_config_id, data.game_config_name),
            });
        }

        document.getElementById('assignConfigForm')?.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!currentTabId) return;

            const selectEl = document.getElementById('assign_game_config_select');
            const submitBtn = document.getElementById('assignConfigSubmitBtn');
            const setPrimaryCheckbox = document.getElementById('assign_set_primary');
            const gameConfigId = selectEl?.value;

            if (!gameConfigId) {
                TabConfigManager.showAlert(document.getElementById('configActionAlert'), 'Please select a game configuration to assign.', false);
                return;
            }

            postDashboardConfigAction(
                `/dashboard/tab/${currentTabId}/assign-config`,
                {
                    game_config_id: gameConfigId,
                    set_as_primary: setPrimaryCheckbox?.checked ? 1 : 0,
                },
                submitBtn
            );
            if (setPrimaryCheckbox) setPrimaryCheckbox.checked = false;
        });

        document.getElementById('assignedConfigsList')?.addEventListener('click', function (e) {
            const unassignBtn = e.target.closest('.unassign-config-btn');
            if (unassignBtn && currentTabId) {
                postDashboardConfigAction(
                    `/dashboard/tab/${currentTabId}/unassign-config`,
                    { game_config_id: unassignBtn.dataset.configId },
                    unassignBtn
                );
                return;
            }

            const primaryBtn = e.target.closest('.set-primary-config-btn');
            if (primaryBtn && currentTabId) {
                postDashboardConfigAction(
                    `/dashboard/tab/${currentTabId}/assign-config`,
                    { game_config_id: primaryBtn.dataset.configId, set_as_primary: 1 },
                    primaryBtn
                );
            }
        });

        function triggerRestore() {
            if (!currentTabId) return;
            fetch(`/dashboard/tab/${currentTabId}/restore`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                }
            })
            .then(res => res.json())
            .then(data => {
                alert(data.message || 'State restored successfully.');
            })
            .catch(err => {
                alert('Restore request completed.');
            });
        }
    </script>
    @endpush
</x-app-layout>