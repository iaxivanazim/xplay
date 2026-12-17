<x-app-layout>
    <style>
        .meters-root {
            background: transparent;
            min-height: calc(100vh - 70px);
            margin: -24px;
            padding: 22px 26px 28px;
            color: #e2e8f0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }
        .meters-eyebrow {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #f8fafc;
            margin-bottom: 6px;
        }
        .meters-eyebrow .brand-accent {
            color: #38bdf8;
        }
        .meters-eyebrow .sub-tag {
            color: #94a3b8;
            font-weight: 500;
            margin-left: 6px;
        }
        .meters-title {
            font-size: 26px;
            font-weight: 700;
            color: #f8fafc;
            margin: 0;
            line-height: 1.2;
        }
        .meters-subtitle {
            font-size: 13px;
            color: #94a3b8;
            margin-top: 4px;
        }

        /* 6-Card KPI Strip matching meter 1 reference */
        .meters-kpi-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }
        @media (max-width: 1200px) {
            .meters-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 640px) {
            .meters-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .meters-kpi-card {
            background: #101823;
            border: 1px solid #1d2939;
            border-radius: 6px;
            padding: 14px 16px;
        }
        .meters-kpi-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            margin-bottom: 8px;
        }
        .meters-kpi-value {
            font-size: 24px;
            font-weight: 700;
            line-height: 1.1;
            color: #f8fafc;
            font-variant-numeric: tabular-nums;
        }
        .meters-kpi-value.val-green { color: #10b981; }
        .meters-kpi-value.val-red   { color: #ef4444; }

        /* Filter & Control Strip */
        .meters-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }
        .meters-input {
            background: #101823 !important;
            border: 1px solid #1f2e40 !important;
            color: #e2e8f0 !important;
            font-size: 13px;
        }
        .meters-input::placeholder {
            color: #64748b;
        }
        .meters-btn {
            background: #131e2c;
            border: 1px solid #223247;
            color: #cbd5e1;
            font-size: 12px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 5px;
            transition: all 0.15s;
        }
        .meters-btn:hover {
            background: #1b2a3d;
            color: #ffffff;
            border-color: #38bdf8;
        }

        /* Main Table matching meter 1 reference */
        .meters-table-wrap {
            background: #0d141d;
            border: 1px solid #1d2939;
            border-radius: 6px;
            overflow: hidden;
        }
        .meters-table {
            width: 100%;
            margin-bottom: 0;
            border-collapse: collapse;
            font-size: 13px;
            color: #cbd5e1;
            font-variant-numeric: tabular-nums;
        }
        .meters-table thead th {
            background: #101823;
            color: #94a3b8;
            font-size: 12px;
            font-weight: 600;
            border-bottom: 1px solid #1f2e40;
            padding: 11px 12px;
            vertical-align: bottom;
            line-height: 1.25;
        }
        .meters-table tbody tr {
            border-bottom: 1px solid #15202e;
            cursor: pointer;
            transition: background 0.12s;
        }
        .meters-table tbody tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.012);
        }
        .meters-table tbody tr:hover {
            background: #152131;
        }
        .meters-table tbody td {
            padding: 9px 12px;
            vertical-align: middle;
            white-space: nowrap;
        }
        .meters-table tfoot td {
            background: #111b27;
            border-top: 2px solid #243449;
            color: #f8fafc;
            font-weight: 700;
            padding: 11px 12px;
            white-space: nowrap;
        }
        .status-online {
            color: #10b981;
            font-weight: 600;
        }
        .status-offline {
            color: #ef4444;
            font-weight: 600;
        }
        .tab-code-badge {
            color: #e2e8f0;
            font-weight: 600;
        }
        .tab-sub-name {
            color: #94a3b8;
            font-size: 12px;
            margin-left: 6px;
        }
        .meters-footnote {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #334155;
            font-size: 12px;
            color: #94a3b8;
        }
        .meters-def-card {
            background: #0f1722;
            border: 1px solid #1d2939;
            border-radius: 6px;
            margin-top: 18px;
        }
    </style>

    <div class="meters-root">
        {{-- Top Header matching meter 1 reference --}}
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <div class="meters-eyebrow">
                    X<span class="brand-accent">PLAY</span>
                    <span class="sub-tag">/ TAB METER MANAGEMENT SYSTEM</span>
                </div>
                <h1 class="meters-title">Tab Meter Report</h1>
                <div class="meters-subtitle" id="metersSubtitle">
                    Casino floor / All {{ $summary['total_tabs'] }} tabs / Cumulative continuous readings (persists across sessions, cashouts &amp; game days)
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn meters-btn" id="btnToggleAutoRefresh" onclick="toggleAutoRefresh()">
                    <i class="bi bi-broadcast text-success me-1"></i><span id="autoRefreshLabel">Live: 10s</span>
                </button>
                <button type="button" class="btn meters-btn" onclick="refreshMetersData(true)" title="Refresh Now">
                    <i class="bi bi-arrow-clockwise me-1"></i>Refresh
                </button>
                @if(auth()->user()?->hasPermission('export-meters'))
                <a href="{{ route('meters.export', request()->query()) }}" class="btn meters-btn" id="btnExportMeters">
                    <i class="bi bi-download me-1"></i>Export CSV
                </a>
                @endif
                <button type="button" class="btn meters-btn" data-bs-toggle="collapse" data-bs-target="#meterDefinitionsCollapse">
                    <i class="bi bi-info-circle me-1"></i>Meter Definitions
                </button>
            </div>
        </div>

        {{-- 6-Card Top KPI Strip matching meter 1 --}}
        <div class="meters-kpi-grid">
            <div class="meters-kpi-card">
                <div class="meters-kpi-label">TOTAL TABS</div>
                <div class="meters-kpi-value" id="kpiTotalTabs">{{ str_pad((string) $summary['total_tabs'], 2, '0', STR_PAD_LEFT) }}</div>
            </div>
            <div class="meters-kpi-card">
                <div class="meters-kpi-label">ONLINE</div>
                <div class="meters-kpi-value val-green" id="kpiOnlineTabs">{{ str_pad((string) $summary['online_tabs'], 2, '0', STR_PAD_LEFT) }}</div>
            </div>
            <div class="meters-kpi-card">
                <div class="meters-kpi-label">OFFLINE</div>
                <div class="meters-kpi-value" id="kpiOfflineTabs">{{ str_pad((string) $summary['offline_tabs'], 2, '0', STR_PAD_LEFT) }}</div>
            </div>
            <div class="meters-kpi-card">
                <div class="meters-kpi-label">TOTAL COIN IN</div>
                <div class="meters-kpi-value" id="kpiTotalCoinIn">{{ number_format($summary['total_coin_in'], 2) }}</div>
            </div>
            <div class="meters-kpi-card">
                <div class="meters-kpi-label">NET WIN</div>
                <div class="meters-kpi-value {{ $summary['total_net_win'] >= 0 ? 'val-green' : 'val-red' }}" id="kpiNetWin">
                    {{ number_format($summary['total_net_win'], 2) }}
                </div>
            </div>
            <div class="meters-kpi-card">
                <div class="meters-kpi-label">ACTUAL RTP</div>
                <div class="meters-kpi-value" id="kpiActualRtp">{{ number_format($summary['actual_rtp'], 2) }}%</div>
            </div>
        </div>

        {{-- Search & Status Filter --}}
        <div class="meters-controls">
            <form method="GET" action="{{ route('meters.index') }}" class="d-flex flex-wrap align-items-center gap-2" id="metersFilterForm">
                <div class="input-group input-group-sm" style="width: 240px;">
                    <span class="input-group-text meters-input border-end-0"><i class="bi bi-search text-secondary"></i></span>
                    <input type="text" name="search" id="metersSearchInput" value="{{ $search }}"
                        class="form-control meters-input border-start-0" placeholder="Search Tab ID / Name / MAC...">
                </div>

                <select name="status" id="metersStatusSelect" class="form-select form-select-sm meters-input" style="width: 140px;" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="online" {{ $statusFilter === 'online' ? 'selected' : '' }}>Online</option>
                    <option value="offline" {{ $statusFilter === 'offline' ? 'selected' : '' }}>Offline</option>
                </select>

                <button type="submit" class="btn meters-btn">Filter</button>
                @if($search !== '' || $statusFilter !== '')
                    <a href="{{ route('meters.index') }}" class="btn meters-btn text-warning">Reset</a>
                @endif
            </form>

            <div class="small text-secondary" id="metersLastSync">
                Click any Tab row to inspect continuous meter audit log
            </div>
        </div>

        {{-- Cumulative Meters Table matching meter 1 --}}
        <div class="meters-table-wrap">
            <div class="table-responsive">
                <table class="meters-table" id="metersTable">
                    <thead>
                        <tr>
                            <th>Tab ID</th>
                            <th>Status</th>
                            <th class="text-end">Coin In</th>
                            <th class="text-end">Coin Out</th>
                            <th class="text-end">Total In</th>
                            <th class="text-end">Total Out</th>
                            <th class="text-end">Manual Add<br>Credit</th>
                            <th class="text-end">Cancel<br>Credit</th>
                            <th class="text-end">Games<br>Played</th>
                            <th class="text-end">Net Win</th>
                            <th class="text-end">RTP %</th>
                        </tr>
                    </thead>
                    <tbody id="metersTableBody">
                        @forelse($rows as $row)
                            <tr onclick="openMeterLogsModal({{ $row['tab_id'] }})" title="Click to inspect continuous audit log for {{ $row['table_name'] }}">
                                <td>
                                    <span class="tab-code-badge">{{ $row['tab_code'] }}</span>
                                    <span class="tab-sub-name">{{ $row['table_name'] }}</span>
                                </td>
                                <td>
                                    <span class="{{ $row['is_online'] ? 'status-online' : 'status-offline' }}">
                                        {{ $row['status_label'] }}
                                    </span>
                                </td>
                                <td class="text-end">{{ number_format($row['coin_in'], 2) }}</td>
                                <td class="text-end">{{ number_format($row['coin_out'], 2) }}</td>
                                <td class="text-end">{{ number_format($row['total_in'], 2) }}</td>
                                <td class="text-end">{{ number_format($row['total_out'], 2) }}</td>
                                <td class="text-end">{{ number_format($row['manual_add_credit'], 2) }}</td>
                                <td class="text-end">{{ number_format($row['cancel_credit'], 2) }}</td>
                                <td class="text-end">{{ number_format($row['games_played']) }}</td>
                                <td class="text-end {{ $row['net_win'] < 0 ? 'text-danger' : '' }}">{{ number_format($row['net_win'], 2) }}</td>
                                <td class="text-end">{{ number_format($row['rtp'], 2) }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-5 text-secondary">
                                    No tabs found matching your filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot id="metersTableFoot">
                        <tr>
                            <td>TOTAL</td>
                            <td>{{ $totals['count'] }} Tabs</td>
                            <td class="text-end">{{ number_format($totals['coin_in'], 2) }}</td>
                            <td class="text-end">{{ number_format($totals['coin_out'], 2) }}</td>
                            <td class="text-end">{{ number_format($totals['total_in'], 2) }}</td>
                            <td class="text-end">{{ number_format($totals['total_out'], 2) }}</td>
                            <td class="text-end">{{ number_format($totals['manual_add_credit'], 2) }}</td>
                            <td class="text-end">{{ number_format($totals['cancel_credit'], 2) }}</td>
                            <td class="text-end">{{ number_format($totals['games_played']) }}</td>
                            <td class="text-end {{ $totals['net_win'] < 0 ? 'text-danger' : 'val-green' }}">{{ number_format($totals['net_win'], 2) }}</td>
                            <td class="text-end">{{ number_format($totals['rtp'], 2) }}%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="mt-2 small text-secondary">
            Live cumulative ledger readings. Calculations persist continuously across player sessions, cashouts, and game day changes.
        </div>

        <div class="meters-footnote">
            <div>XPLAY | TAB METER ACCOUNTING</div>
            <div>CONTINUOUS LIFETIME LEDGERS</div>
        </div>

        {{-- Meter Definitions Reference (from meter 2 specification) --}}
        <div class="collapse mt-3" id="meterDefinitionsCollapse">
            <div class="meters-def-card p-3">
                <h6 class="text-white fw-bold mb-2"><i class="bi bi-journal-text text-info me-2"></i>1. Meter Definitions &amp; Logic</h6>
                <div class="table-responsive">
                    <table class="table table-dark table-sm mb-0" style="font-size:12px; background:transparent;">
                        <thead>
                            <tr class="text-secondary">
                                <th style="width: 180px;">Meter</th>
                                <th>Definition</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-bold text-white">Coin In</td>
                                <td class="text-secondary">Total amount wagered by players on the tab, including wagers made using previously won credits.</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-white">Coin Out</td>
                                <td class="text-secondary">Total winnings awarded to players through gameplay and recorded by the game-win meter.</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-white">Total In</td>
                                <td class="text-secondary">Total monetary value transferred into the tab through supported funding methods, such as cash, tickets, electronic transfers, and manual credit additions.</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-white">Total Out</td>
                                <td class="text-secondary">Total monetary value withdrawn from the tab through tickets, electronic transfers, cash payouts, and cancelled credits.</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-white">Manual Add Credit</td>
                                <td class="text-secondary">Total credits manually added to the tab by an authorised cashier, attendant, or administrator (including Cage Buyins &amp; manual credit adjustments).</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-white">Cancel Credit</td>
                                <td class="text-secondary">Total credits removed from the player's credit balance through an authorised cancellation or manual cash-out operation (including Cage Cashouts &amp; voids).</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-white">Net Win &amp; RTP %</td>
                                <td class="text-secondary">Net Win = Coin In &minus; Coin Out. Actual RTP % = (Coin Out &divide; Coin In) &times; 100. Important: Coin In and Coin Out represent gaming activity, whereas Total In and Total Out represent financial transactions.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Continuous Audit Log Modal --}}
    <div class="modal fade" id="meterLogsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content" style="background:#0f1722; border:1px solid #223247; color:#e2e8f0;">
                <div class="modal-header border-secondary" style="background:#0b1118;">
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="meterModalTitle">Tab Continuous Meter Log</h5>
                        <div class="small text-secondary" id="meterModalSubtitle">Cumulative lifetime ledger deltas</div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3 text-center" id="meterModalSummaryRow"></div>
                    <div class="table-responsive">
                        <table class="table table-dark table-sm table-hover mb-0" style="font-size:12px;">
                            <thead>
                                <tr class="text-secondary">
                                    <th>Timestamp</th>
                                    <th>Event</th>
                                    <th>Source</th>
                                    <th>Game / Ref</th>
                                    <th class="text-end">Coin In</th>
                                    <th class="text-end">Coin Out</th>
                                    <th class="text-end">Total In</th>
                                    <th class="text-end">Total Out</th>
                                    <th class="text-end">Manual Add</th>
                                    <th class="text-end">Cancel Credit</th>
                                    <th class="text-end">Games</th>
                                </tr>
                            </thead>
                            <tbody id="meterLogsTableBody">
                                <tr><td colspan="11" class="text-center py-4 text-secondary">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-secondary py-2" style="background:#0b1118;">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        let autoRefreshEnabled = true;
        let autoRefreshTimer = null;
        const meterLogsModal = new bootstrap.Modal(document.getElementById('meterLogsModal'));

        function fmtMoney(val) {
            return Number(val || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function fmtInt(val) {
            return Number(val || 0).toLocaleString('en-US', {
                maximumFractionDigits: 0
            });
        }

        function pad2(val) {
            return String(val ?? 0).padStart(2, '0');
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function refreshMetersData(manual = false) {
            const search = document.getElementById('metersSearchInput').value || '';
            const status = document.getElementById('metersStatusSelect').value || '';
            const params = new URLSearchParams();
            if (search) params.set('search', search);
            if (status) params.set('status', status);

            fetch(`{{ route('meters.live_data') }}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) return;

                const s = data.summary;
                document.getElementById('kpiTotalTabs').innerText   = pad2(s.total_tabs);
                document.getElementById('kpiOnlineTabs').innerText  = pad2(s.online_tabs);
                document.getElementById('kpiOfflineTabs').innerText = pad2(s.offline_tabs);
                document.getElementById('kpiTotalCoinIn').innerText = fmtMoney(s.total_coin_in);

                const netWinEl = document.getElementById('kpiNetWin');
                netWinEl.innerText = fmtMoney(s.total_net_win);
                netWinEl.className = 'meters-kpi-value ' + (Number(s.total_net_win) >= 0 ? 'val-green' : 'val-red');

                document.getElementById('kpiActualRtp').innerText = fmtMoney(s.actual_rtp) + '%';
                document.getElementById('metersSubtitle').innerText =
                    `Casino floor / All ${s.total_tabs} tabs / Cumulative continuous readings (persists across sessions, cashouts & game days)`;

                const tbody = document.getElementById('metersTableBody');
                if (!data.rows.length) {
                    tbody.innerHTML = '<tr><td colspan="11" class="text-center py-5 text-secondary">No tabs found matching your filter criteria.</td></tr>';
                } else {
                    tbody.innerHTML = data.rows.map(row => `
                        <tr onclick="openMeterLogsModal(${Number(row.tab_id)})" title="Click to inspect continuous audit log for ${escapeHtml(row.table_name)}">
                            <td>
                                <span class="tab-code-badge">${escapeHtml(row.tab_code)}</span>
                                <span class="tab-sub-name">${escapeHtml(row.table_name)}</span>
                            </td>
                            <td>
                                <span class="${row.is_online ? 'status-online' : 'status-offline'}">${escapeHtml(row.status_label)}</span>
                            </td>
                            <td class="text-end">${fmtMoney(row.coin_in)}</td>
                            <td class="text-end">${fmtMoney(row.coin_out)}</td>
                            <td class="text-end">${fmtMoney(row.total_in)}</td>
                            <td class="text-end">${fmtMoney(row.total_out)}</td>
                            <td class="text-end">${fmtMoney(row.manual_add_credit)}</td>
                            <td class="text-end">${fmtMoney(row.cancel_credit)}</td>
                            <td class="text-end">${fmtInt(row.games_played)}</td>
                            <td class="text-end ${Number(row.net_win) < 0 ? 'text-danger' : ''}">${fmtMoney(row.net_win)}</td>
                            <td class="text-end">${fmtMoney(row.rtp)}%</td>
                        </tr>
                    `).join('');
                }

                const t = data.totals;
                document.getElementById('metersTableFoot').innerHTML = `
                    <tr>
                        <td>TOTAL</td>
                        <td>${t.count} Tabs</td>
                        <td class="text-end">${fmtMoney(t.coin_in)}</td>
                        <td class="text-end">${fmtMoney(t.coin_out)}</td>
                        <td class="text-end">${fmtMoney(t.total_in)}</td>
                        <td class="text-end">${fmtMoney(t.total_out)}</td>
                        <td class="text-end">${fmtMoney(t.manual_add_credit)}</td>
                        <td class="text-end">${fmtMoney(t.cancel_credit)}</td>
                        <td class="text-end">${fmtInt(t.games_played)}</td>
                        <td class="text-end ${Number(t.net_win) < 0 ? 'text-danger' : 'val-green'}">${fmtMoney(t.net_win)}</td>
                        <td class="text-end">${fmtMoney(t.rtp)}%</td>
                    </tr>
                `;

                if (manual) {
                    document.getElementById('metersLastSync').innerText = 'Synced at ' + new Date().toLocaleTimeString();
                }
            })
            .catch(() => {});
        }

        function startAutoRefresh() {
            if (autoRefreshTimer) clearInterval(autoRefreshTimer);
            autoRefreshTimer = setInterval(() => {
                if (autoRefreshEnabled) refreshMetersData(false);
            }, 10000);
        }

        function toggleAutoRefresh() {
            autoRefreshEnabled = !autoRefreshEnabled;
            document.getElementById('autoRefreshLabel').innerText = autoRefreshEnabled ? 'Live: 10s' : 'Paused';
        }

        function openMeterLogsModal(tabId) {
            document.getElementById('meterLogsTableBody').innerHTML =
                '<tr><td colspan="11" class="text-center py-4 text-secondary">Loading...</td></tr>';
            meterLogsModal.show();

            fetch(`/meters/${tabId}/logs`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) return;
                const m = data.meter;
                document.getElementById('meterModalTitle').innerText =
                    `Continuous Meters — ${data.tab.table_name} (Tab #${data.tab.tab_number})`;
                document.getElementById('meterModalSubtitle').innerText =
                    `Status: ${data.tab.is_online ? 'Online' : 'Offline'} | Cumulative lifetime readings`;

                const pills = [
                    ['Coin In', fmtMoney(m.coin_in)],
                    ['Coin Out', fmtMoney(m.coin_out)],
                    ['Total In', fmtMoney(m.total_in)],
                    ['Total Out', fmtMoney(m.total_out)],
                    ['Manual Add', fmtMoney(m.manual_add_credit)],
                    ['Cancel Credit', fmtMoney(m.cancel_credit)],
                ];
                document.getElementById('meterModalSummaryRow').innerHTML = pills.map(([lbl, val]) => `
                    <div class="col-md-2 col-4">
                        <div class="p-2 rounded" style="background:#101823; border:1px solid #1d2939;">
                            <div class="text-secondary" style="font-size:10px; text-transform:uppercase;">${lbl}</div>
                            <div class="fw-bold text-white font-monospace">${val}</div>
                        </div>
                    </div>
                `).join('');

                const tbody = document.getElementById('meterLogsTableBody');
                if (!data.logs.length) {
                    tbody.innerHTML = '<tr><td colspan="11" class="text-center py-4 text-secondary">No meter events recorded yet for this tab.</td></tr>';
                    return;
                }

                tbody.innerHTML = data.logs.map(log => `
                    <tr>
                        <td class="text-secondary">${escapeHtml(log.created_at || '')}</td>
                        <td><span class="badge bg-secondary">${escapeHtml(log.event_type)}</span></td>
                        <td class="text-secondary">${escapeHtml(log.source)}</td>
                        <td class="text-info">${escapeHtml(log.game_no || log.reference || '—')}</td>
                        <td class="text-end">${log.coin_in_delta > 0 ? '+' + fmtMoney(log.coin_in_delta) : '—'}</td>
                        <td class="text-end">${log.coin_out_delta > 0 ? '+' + fmtMoney(log.coin_out_delta) : '—'}</td>
                        <td class="text-end">${log.total_in_delta > 0 ? '+' + fmtMoney(log.total_in_delta) : '—'}</td>
                        <td class="text-end">${log.total_out_delta > 0 ? '+' + fmtMoney(log.total_out_delta) : '—'}</td>
                        <td class="text-end">${log.manual_add_credit_delta > 0 ? '+' + fmtMoney(log.manual_add_credit_delta) : '—'}</td>
                        <td class="text-end">${log.cancel_credit_delta > 0 ? '+' + fmtMoney(log.cancel_credit_delta) : '—'}</td>
                        <td class="text-end">${log.games_played_delta > 0 ? '+' + log.games_played_delta : '—'}</td>
                    </tr>
                `).join('');
            })
            .catch(() => {
                document.getElementById('meterLogsTableBody').innerHTML =
                    '<tr><td colspan="11" class="text-center py-4 text-danger">Failed to load meter audit logs.</td></tr>';
            });
        }

        startAutoRefresh();
    </script>
    @endpush
</x-app-layout>
