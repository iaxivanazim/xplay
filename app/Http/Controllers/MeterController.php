<?php

namespace App\Http\Controllers;

use App\Models\Tab;
use App\Models\TabMeterLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class MeterController extends Controller
{
    /**
     * Web portal: Continuous Cumulative Tab Meter Report.
     * GET /meters
     */
    public function index(Request $request)
    {
        $snapshot = $this->buildMeterSnapshot($request);

        return view('meters.index', [
            'rows'           => $snapshot['rows'],
            'summary'        => $snapshot['summary'],
            'totals'         => $snapshot['totals'],
            'search'         => (string) $request->input('search', ''),
            'statusFilter'   => (string) $request->input('status', ''),
        ]);
    }

    /**
     * JSON live-refresh endpoint for the Meters page.
     * GET /meters/live-data
     */
    public function liveData(Request $request)
    {
        $snapshot = $this->buildMeterSnapshot($request);

        return response()->json([
            'success'   => true,
            'summary'   => $snapshot['summary'],
            'totals'    => $snapshot['totals'],
            'rows'      => $snapshot['rows'],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Return continuous meter audit logs for a specific Tab.
     * GET /meters/{tab}/logs
     */
    public function logs(Request $request, Tab $tab)
    {
        $limit = min(100, max(1, (int) $request->input('limit', 30)));
        $meter = $tab->meter;

        $logs = TabMeterLog::where('tab_id', $tab->id)
            ->latest('id')
            ->take($limit)
            ->get()
            ->map(fn (TabMeterLog $log) => [
                'id'                      => $log->id,
                'category'                => $log->category,
                'event_type'              => $log->event_type,
                'source'                  => $log->source,
                'session_id'              => $log->session_id,
                'game_no'                 => $log->game_no,
                'game_type'               => $log->game_type,
                'reference'               => $log->reference,
                'coin_in_delta'           => (float) $log->coin_in_delta,
                'coin_out_delta'          => (float) $log->coin_out_delta,
                'total_in_delta'          => (float) $log->total_in_delta,
                'total_out_delta'         => (float) $log->total_out_delta,
                'manual_add_credit_delta' => (float) $log->manual_add_credit_delta,
                'cancel_credit_delta'     => (float) $log->cancel_credit_delta,
                'games_played_delta'      => (int) $log->games_played_delta,
                'notes'                   => $log->notes,
                'created_at'              => $log->created_at?->format('Y-m-d H:i:s'),
            ]);

        return response()->json([
            'success' => true,
            'tab'     => [
                'id'         => $tab->id,
                'tab_number' => $tab->tab_number,
                'table_name' => $tab->table_name,
                'is_online'  => $tab->isOnline(),
            ],
            'meter'   => [
                'coin_in'           => (float) ($meter?->coin_in ?? 0.00),
                'coin_out'          => (float) ($meter?->coin_out ?? 0.00),
                'total_in'          => (float) ($meter?->total_in ?? 0.00),
                'total_out'         => (float) ($meter?->total_out ?? 0.00),
                'manual_add_credit' => (float) ($meter?->manual_add_credit ?? 0.00),
                'cancel_credit'     => (float) ($meter?->cancel_credit ?? 0.00),
                'games_played'      => (int) ($meter?->games_played ?? 0),
                'net_win'           => $meter ? $meter->net_win : 0.00,
                'rtp'               => $meter ? $meter->rtp : 0.00,
            ],
            'logs'    => $logs,
        ]);
    }

    /**
     * Export cumulative meter report as CSV.
     * GET /meters/export
     */
    public function export(Request $request)
    {
        $snapshot = $this->buildMeterSnapshot($request);
        $filename = 'tab_meters_report_' . now()->format('Ymd_His') . '.csv';

        $callback = function () use ($snapshot) {
            $file = fopen('php://output', 'w');

            fputcsv($file, [
                'Tab Code',
                'Tab Name',
                'Status',
                'Coin In',
                'Coin Out',
                'Total In',
                'Total Out',
                'Manual Add Credit',
                'Cancel Credit',
                'Games Played',
                'Net Win',
                'RTP %',
            ]);

            foreach ($snapshot['rows'] as $row) {
                fputcsv($file, [
                    $row['tab_code'],
                    $row['table_name'],
                    $row['status_label'],
                    number_format($row['coin_in'], 2, '.', ''),
                    number_format($row['coin_out'], 2, '.', ''),
                    number_format($row['total_in'], 2, '.', ''),
                    number_format($row['total_out'], 2, '.', ''),
                    number_format($row['manual_add_credit'], 2, '.', ''),
                    number_format($row['cancel_credit'], 2, '.', ''),
                    $row['games_played'],
                    number_format($row['net_win'], 2, '.', ''),
                    number_format($row['rtp'], 2, '.', '') . '%',
                ]);
            }

            $totals = $snapshot['totals'];
            fputcsv($file, [
                'TOTAL',
                $totals['count'] . ' Tabs',
                '',
                number_format($totals['coin_in'], 2, '.', ''),
                number_format($totals['coin_out'], 2, '.', ''),
                number_format($totals['total_in'], 2, '.', ''),
                number_format($totals['total_out'], 2, '.', ''),
                number_format($totals['manual_add_credit'], 2, '.', ''),
                number_format($totals['cancel_credit'], 2, '.', ''),
                $totals['games_played'],
                number_format($totals['net_win'], 2, '.', ''),
                number_format($totals['rtp'], 2, '.', '') . '%',
            ]);

            fclose($file);
        };

        return Response::stream($callback, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename={$filename}",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ]);
    }

    /**
     * API: List continuous meters across all tabs.
     * GET /api/v1/meters
     */
    public function apiIndex(Request $request)
    {
        $snapshot = $this->buildMeterSnapshot($request);

        return response()->json([
            'success'   => true,
            'summary'   => $snapshot['summary'],
            'totals'    => $snapshot['totals'],
            'count'     => count($snapshot['rows']),
            'data'      => $snapshot['rows'],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * API: Get continuous meter readings & recent audit logs for a single tab.
     * GET /api/v1/meters/{tab}
     */
    public function apiShow(Request $request, $tabIdentifier)
    {
        Tab::syncStaleConnections();

        $tab = Tab::with('meter')->find($tabIdentifier)
            ?? Tab::with('meter')->where('tab_number', $tabIdentifier)->first()
            ?? Tab::with('meter')->where('table_name', $tabIdentifier)->first();

        if (!$tab) {
            return response()->json([
                'success' => false,
                'message' => "Tab '{$tabIdentifier}' not found.",
            ], 404);
        }

        $row = $this->formatTabMeterRow($tab);
        $limit = min(100, max(1, (int) $request->input('limit', 20)));
        $logs = TabMeterLog::where('tab_id', $tab->id)->latest('id')->take($limit)->get();

        return response()->json([
            'success' => true,
            'data'    => $row,
            'logs'    => $logs,
        ]);
    }

    /**
     * Build floor-wide KPIs, filtered tab rows, and footer totals.
     */
    private function buildMeterSnapshot(Request $request): array
    {
        Tab::syncStaleConnections();

        $allTabs = Tab::with(['meter', 'statusRecord'])
            ->orderBy('tab_number', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $allRows = $allTabs->map(fn (Tab $tab) => $this->formatTabMeterRow($tab));

        $onlineTabsCount  = $allRows->where('is_online', true)->count();
        $totalTabsCount   = $allRows->count();
        $offlineTabsCount = $totalTabsCount - $onlineTabsCount;

        $floorCoinIn   = round((float) $allRows->sum('coin_in'), 2);
        $floorCoinOut  = round((float) $allRows->sum('coin_out'), 2);
        $floorNetWin   = round($floorCoinIn - $floorCoinOut, 2);
        $floorActualRtp = $floorCoinIn > 0 ? round(($floorCoinOut / $floorCoinIn) * 100, 2) : 0.00;

        $summary = [
            'total_tabs'              => $totalTabsCount,
            'online_tabs'             => $onlineTabsCount,
            'offline_tabs'            => $offlineTabsCount,
            'total_coin_in'           => $floorCoinIn,
            'total_coin_out'          => $floorCoinOut,
            'total_in'                => round((float) $allRows->sum('total_in'), 2),
            'total_out'               => round((float) $allRows->sum('total_out'), 2),
            'total_manual_add_credit' => round((float) $allRows->sum('manual_add_credit'), 2),
            'total_cancel_credit'     => round((float) $allRows->sum('cancel_credit'), 2),
            'total_games_played'      => (int) $allRows->sum('games_played'),
            'total_net_win'           => $floorNetWin,
            'actual_rtp'              => $floorActualRtp,
        ];

        $filteredRows = $allRows;

        if ($request->filled('search')) {
            $needle = strtolower(trim((string) $request->input('search')));
            $filteredRows = $filteredRows->filter(function (array $row) use ($needle) {
                return str_contains(strtolower($row['table_name']), $needle)
                    || str_contains(strtolower($row['tab_code']), $needle)
                    || str_contains((string) $row['tab_number'], $needle)
                    || str_contains(strtolower((string) ($row['ip_address'] ?? '')), $needle)
                    || str_contains(strtolower((string) ($row['active_mac'] ?? '')), $needle);
            });
        }

        if ($request->filled('status')) {
            $statusParam = strtolower(trim((string) $request->input('status')));
            if ($statusParam === 'online') {
                $filteredRows = $filteredRows->where('is_online', true);
            } elseif ($statusParam === 'offline') {
                $filteredRows = $filteredRows->where('is_online', false);
            }
        }

        $filteredRows = $filteredRows->values();

        $totalCoinIn  = round((float) $filteredRows->sum('coin_in'), 2);
        $totalCoinOut = round((float) $filteredRows->sum('coin_out'), 2);
        $totalNetWin  = round($totalCoinIn - $totalCoinOut, 2);
        $overallRtp   = $totalCoinIn > 0 ? round(($totalCoinOut / $totalCoinIn) * 100, 2) : 0.00;

        $totals = [
            'count'             => $filteredRows->count(),
            'coin_in'           => $totalCoinIn,
            'coin_out'          => $totalCoinOut,
            'total_in'          => round((float) $filteredRows->sum('total_in'), 2),
            'total_out'         => round((float) $filteredRows->sum('total_out'), 2),
            'manual_add_credit' => round((float) $filteredRows->sum('manual_add_credit'), 2),
            'cancel_credit'     => round((float) $filteredRows->sum('cancel_credit'), 2),
            'games_played'      => (int) $filteredRows->sum('games_played'),
            'net_win'           => $totalNetWin,
            'rtp'               => $overallRtp,
        ];

        return [
            'rows'    => $filteredRows->all(),
            'summary' => $summary,
            'totals'  => $totals,
        ];
    }

    private function formatTabMeterRow(Tab $tab): array
    {
        $meter    = $tab->meter;
        $isOnline = $tab->isOnline();

        $coinIn          = round((float) ($meter?->coin_in ?? 0.00), 2);
        $coinOut         = round((float) ($meter?->coin_out ?? 0.00), 2);
        $totalIn         = round((float) ($meter?->total_in ?? 0.00), 2);
        $totalOut        = round((float) ($meter?->total_out ?? 0.00), 2);
        $manualAddCredit = round((float) ($meter?->manual_add_credit ?? 0.00), 2);
        $cancelCredit    = round((float) ($meter?->cancel_credit ?? 0.00), 2);
        $gamesPlayed     = (int) ($meter?->games_played ?? 0);
        $netWin          = round($coinIn - $coinOut, 2);
        $rtp             = $coinIn > 0 ? round(($coinOut / $coinIn) * 100, 2) : 0.00;

        $tabNum = (int) ($tab->tab_number ?: $tab->id);

        return [
            'tab_id'            => $tab->id,
            'tab_number'        => $tabNum,
            'tab_code'          => 'TAB-' . str_pad((string) $tabNum, 3, '0', STR_PAD_LEFT),
            'table_name'        => $tab->table_name ?: ('Tab-' . $tabNum),
            'ip_address'        => $tab->ip_address,
            'active_mac'        => $tab->active_mac,
            'is_online'         => $isOnline,
            'status_label'      => $isOnline ? 'Online' : 'Offline',
            'coin_in'           => $coinIn,
            'coin_out'          => $coinOut,
            'total_in'          => $totalIn,
            'total_out'         => $totalOut,
            'manual_add_credit' => $manualAddCredit,
            'cancel_credit'     => $cancelCredit,
            'games_played'      => $gamesPlayed,
            'net_win'           => $netWin,
            'rtp'               => $rtp,
            'last_event_at'     => $meter?->last_event_at?->toIso8601String(),
        ];
    }
}
