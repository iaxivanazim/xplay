<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\BaccaratHistory;
use App\Models\AndarbaharHistory;
use App\Models\Chip;
use App\Models\RouletteHistory;
use App\Models\GameConfig;
use App\Models\GameTable;
use App\Models\GameType;
use App\Models\Tab;
use App\Services\TabMeterService;

class GameHistoryController extends Controller
{
    private array $gameMap = [
        'BACCARAT'    => [BaccaratHistory::class,   'baccarat_history',   'baccarat'],
        'BAC'         => [BaccaratHistory::class,   'baccarat_history',   'baccarat'],
        'ANDARBAHAR'  => [AndarbaharHistory::class, 'andarbahar_history', 'andarbahar'],
        'ANDAR_BAHAR' => [AndarbaharHistory::class, 'andarbahar_history', 'andarbahar'],
        'ANDAR-BAHAR' => [AndarbaharHistory::class, 'andarbahar_history', 'andarbahar'],
        'AB'          => [AndarbaharHistory::class, 'andarbahar_history', 'andarbahar'],
        'ROULETTE'    => [RouletteHistory::class,   'roulette_history',   'roulette'],
        'ROU'         => [RouletteHistory::class,   'roulette_history',   'roulette'],
        'ROL'         => [RouletteHistory::class,   'roulette_history',   'roulette'],
    ];

    public function index(Request $request)
    {
        $tables    = GameTable::with('gameType')->where('status', 1)->get();
        $gameTypes = GameType::where('status', 1)->get();
        $records   = [];
        $selectedTable = null;
        $selectedGame  = $request->input('game');
        $tableId       = $request->input('table_id', $request->input('tab', $request->input('tab_id')));
        $normalizedGame = null;

        if ($selectedGame && isset($this->gameMap[strtoupper($selectedGame)])) {
            $normalizedGame = $this->gameMap[strtoupper($selectedGame)][2];
        }

        $boardChipPreset = null;

        if ($selectedGame && $tableId) {
            $req = Request::create('', 'GET', $request->all());
            $response      = $this->buildTableHistoryResponse($req, $selectedGame, (int) $tableId, true);
            $records       = $response->getData(true);
            $selectedTable = GameTable::with('gameType')->find($tableId);
            if ($normalizedGame) {
                $boardChipPreset = $records['data'][0]['chip_preset']
                    ?? $this->resolveChipPresetForHistory(null, (int) $tableId, $selectedTable?->id, $normalizedGame)?->toApiArray();
            }
        }

        return view('history.index', compact(
            'tables',
            'gameTypes',
            'records',
            'selectedTable',
            'selectedGame',
            'normalizedGame',
            'boardChipPreset'
        ));
    }

    private function resolveModel(string $game): string
    {
        $key = strtoupper($game);
        abort_if(!isset($this->gameMap[$key]), 404, 'Unknown game type: ' . $game);
        return $this->gameMap[$key][0];
    }

    private function expectedGameCodes(string $normalizedGame): array
    {
        return match ($normalizedGame) {
            'baccarat'   => ['BAC'],
            'andarbahar' => ['AB'],
            'roulette'   => ['ROL', 'ROU'],
            default      => [],
        };
    }

    private function configMatchesGame(?GameConfig $config, string $normalizedGame): bool
    {
        if (!$config) {
            return false;
        }

        $code = strtoupper((string) ($config->gameType?->code ?? ''));
        return $code !== '' && in_array($code, $this->expectedGameCodes($normalizedGame), true);
    }

    private function resolveTabIdentifier(mixed $identifier): ?GameTable
    {
        $key = trim((string) ($identifier ?? ''));
        if ($key === '') {
            return null;
        }

        return GameTable::where('tab_number', $key)->first()
            ?? (ctype_digit($key) ? GameTable::find((int) $key) : null)
            ?? GameTable::where('table_name', $key)->first();
    }

    private function tabMatchStrings(GameTable $tab, ?int $fallbackId = null): array
    {
        $values = [
            (string) $tab->id,
            $tab->tab_number !== null ? (string) $tab->tab_number : null,
            $tab->table_name !== null ? (string) $tab->table_name : null,
            $fallbackId !== null ? (string) $fallbackId : null,
        ];

        return array_values(array_unique(array_filter($values, fn ($v) => $v !== null && $v !== '')));
    }

    private function resolveConfigForTabAndGame(?GameTable $tab, string $normalizedGame): ?GameConfig
    {
        $expectedCodes = $this->expectedGameCodes($normalizedGame);
        if (empty($expectedCodes)) {
            return null;
        }

        if ($tab) {
            $tabConfig = $tab->gameConfigs()
                ->with('gameType')
                ->whereHas('gameType', fn ($q) => $q->whereIn('code', $expectedCodes))
                ->first();
            if ($tabConfig) {
                return $tabConfig;
            }

            if ($tab->game_config_id) {
                $primary = GameConfig::with('gameType')->find($tab->game_config_id);
                if ($this->configMatchesGame($primary, $normalizedGame)) {
                    return $primary;
                }
            }
        }

        return GameConfig::with('gameType')
            ->whereHas('gameType', fn ($q) => $q->whereIn('code', $expectedCodes))
            ->orderBy('id')
            ->first();
    }

    private function resolveHistoryIdentifiers(array $data, string $normalizedGame): array
    {
        $tabFromPayload = $this->resolveTabIdentifier($data['tab_id'] ?? null);
        $resolvedConfig = null;
        $resolvedTab    = null;

        if (!empty($data['table_id'])) {
            if (!is_numeric($data['table_id'])) {
                return ['error' => ['table_id' => ['The specified table_id must be a valid integer ID.']]];
            }

            $tableId      = (int) $data['table_id'];
            $configById   = GameConfig::with('gameType')->find($tableId);
            $tabByTableId = GameTable::find($tableId);

            if ($this->configMatchesGame($configById, $normalizedGame)) {
                $resolvedConfig = $configById;
                $resolvedTab    = $tabFromPayload ?? $tabByTableId;
                if (empty($data['tab_id']) && $resolvedTab) {
                    $data['tab_id'] = (string) ($resolvedTab->tab_number ?? $resolvedTab->id);
                }
            } elseif ($tabByTableId && (!$tabFromPayload || $tabFromPayload->id === $tabByTableId->id)) {
                // Backward compatibility when a caller passes Tab.id as table_id
                $resolvedTab    = $tabFromPayload ?? $tabByTableId;
                $resolvedConfig = $this->resolveConfigForTabAndGame($resolvedTab, $normalizedGame);
                if (empty($data['tab_id'])) {
                    $data['tab_id'] = (string) ($resolvedTab->tab_number ?? $resolvedTab->id);
                }
            } elseif ($configById) {
                $configGameName = $configById->gameType?->name ?? 'another game';
                return [
                    'error' => [
                        'table_id' => [
                            "GameConfig #{$configById->id} ({$configById->name}) belongs to {$configGameName}, not {$normalizedGame}.",
                        ],
                    ],
                ];
            } else {
                return ['error' => ['table_id' => ['The specified table_id does not exist in game configs or tabs.']]];
            }

            $data['table_id'] = $tableId;
        } elseif ($tabFromPayload) {
            $resolvedTab    = $tabFromPayload;
            $resolvedConfig = $this->resolveConfigForTabAndGame($resolvedTab, $normalizedGame);
            $data['table_id'] = $resolvedConfig?->id ?? $resolvedTab->id;
        } else {
            $resolvedConfig = $this->resolveConfigForTabAndGame(null, $normalizedGame);
            $fallbackTab    = GameTable::query()->orderBy('id')->first();
            if (!$resolvedConfig && !$fallbackTab) {
                return ['error' => ['table_id' => ['No active game configs or tabs exist to associate this history record with.']]];
            }
            $resolvedTab      = $fallbackTab;
            $data['table_id'] = $resolvedConfig?->id ?? $fallbackTab->id;
        }

        $data['game_config_id']  = $resolvedConfig?->id;
        $data['resolved_tab_id'] = $resolvedTab?->id;

        return ['data' => $data];
    }

    public function store(Request $request, string $game)
    {
        $model          = $this->resolveModel($game);
        $normalizedGame = $this->gameMap[strtoupper($game)][2];
        $data           = $request->all();

        // Parse bet_position (supports array/object, JSON string, or "key:val,..." format)
        if (isset($data['bet_position']) && is_string($data['bet_position'])) {
            $data['bet_position'] = $this->parseKeyValueString($data['bet_position']);
        } elseif (empty($data['bet_position']) || !is_array($data['bet_position'])) {
            $data['bet_position'] = [];
        }

        // Parse side_win in format "player_pair,lucky6", JSON string, or array
        if (array_key_exists('side_win', $data) && $data['side_win'] !== null) {
            $data['side_win'] = $this->parseListField($data['side_win']);
        }

        // Parse card list fields if passed as comma strings or JSON strings
        foreach (['player_cards', 'banker_cards', 'andar_cards', 'bahar_cards'] as $cardField) {
            if (array_key_exists($cardField, $data)) {
                $data[$cardField] = $this->parseListField($data[$cardField]);
            }
        }

        $numericValidator = Validator::make($data, [
            'bet_amount'     => 'nullable|numeric',
            'win_amount'     => 'nullable|numeric',
            'current_credit' => 'nullable|numeric',
            'shoe_no'        => 'nullable|integer|min:0',
        ]);
        if ($numericValidator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $numericValidator->errors(),
            ], 422);
        }

        // Ensure date_time is always populated and valid
        if (empty($data['date_time'])) {
            $data['date_time'] = now();
        } else {
            try {
                $data['date_time'] = Carbon::parse($data['date_time']);
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors'  => ['date_time' => ['Invalid date_time format. Use YYYY-MM-DD HH:MM:SS or ISO 8601.']],
                ], 422);
            }
        }

        // Fallback game_no / round_no
        if (empty($data['game_no'])) {
            $data['game_no'] = $data['round_no'] ?? (strtoupper(substr($game, 0, 3)) . '-' . time());
        }

        // Resolve station GameConfig and Tab tightly while remaining backward-compatible with Tab.id callers
        $resolution = $this->resolveHistoryIdentifiers($data, $normalizedGame);
        if (isset($resolution['error'])) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $resolution['error'],
            ], 422);
        }
        $data = $resolution['data'];

        // Normalize winner string
        if (isset($data['winner']) && is_string($data['winner'])) {
            $w = strtolower(trim($data['winner']));
            if ($w === 'p') $data['winner'] = 'player';
            elseif ($w === 'b' && $normalizedGame === 'baccarat') $data['winner'] = 'banker';
            elseif ($w === 't') $data['winner'] = 'tie';
            elseif ($w === 'a') $data['winner'] = 'andar';
            elseif ($w === 'b' && $normalizedGame === 'andarbahar') $data['winner'] = 'bahar';
            else $data['winner'] = substr(trim($data['winner']), 0, 20);
        }

        // Set numeric defaults
        $data['bet_amount']     = $data['bet_amount'] ?? 0;
        $data['win_amount']     = $data['win_amount'] ?? 0;
        $data['current_credit'] = $data['current_credit'] ?? 0;

        // Ensure non-nullable game-specific columns always have valid values
        if ($model === AndarbaharHistory::class) {
            $jokerCard = $data['joker_card'] ?? '';
            if (is_array($jokerCard)) {
                $jokerCard = reset($jokerCard) ?: '';
            }
            $data['joker_card']  = is_scalar($jokerCard) ? substr(trim((string) $jokerCard), 0, 10) : '';
            $data['andar_cards'] = $data['andar_cards'] ?? [];
            $data['bahar_cards'] = $data['bahar_cards'] ?? [];
            $data['winner']      = is_scalar($data['winner'] ?? null) ? (string) $data['winner'] : '';
        } elseif ($model === BaccaratHistory::class) {
            $data['player_cards'] = $data['player_cards'] ?? [];
            $data['banker_cards'] = $data['banker_cards'] ?? [];
            $data['winner']       = is_scalar($data['winner'] ?? null) ? (string) $data['winner'] : '';
        } elseif ($model === RouletteHistory::class) {
            $validator = Validator::make($data, [
                'winning_number' => 'required|integer|min:0|max:36',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors'  => $validator->errors(),
                ], 422);
            }
            if (empty($data['winning_colour'])) {
                $data['winning_colour'] = \App\Services\RouletteEngine::getColor((int)$data['winning_number']);
            }
            if (empty($data['roulette_type'])) {
                $data['roulette_type'] = 'European';
            }
        }

        $record = $model::create($data);

        if (
            $record->resolved_tab_id
            && ($request->filled('tab_id') || $request->filled('table_id'))
            && ((float) $record->bet_amount > 0 || (float) $record->win_amount > 0)
        ) {
            $resolvedTab = Tab::with('statusRecord')->find($record->resolved_tab_id);
            if ($resolvedTab) {
                $explicitGameNo = ($request->filled('game_no') || $request->filled('round_no'))
                    ? ($record->game_no ?? null)
                    : null;

                app(TabMeterService::class)->recordGameplayRound(
                    tab: $resolvedTab,
                    betAmount: (float) $record->bet_amount,
                    winAmount: (float) $record->win_amount,
                    gameNo: $explicitGameNo,
                    gameType: strtoupper($normalizedGame),
                    sessionId: $resolvedTab->statusRecord?->current_session_id,
                    source: TabMeterService::SOURCE_HISTORY_API,
                    notes: "History {$normalizedGame} round",
                    metadata: ['history_id' => $record->id]
                );
            }
        }

        return response()->json([
            'success' => true,
            'id'      => $record->id,
            'data'    => $record,
        ], 201);
    }

    private function parseListField(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        $trimmed = trim($value);
        if (str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                return array_values($decoded);
            }
        }

        return array_values(array_filter(array_map('trim', explode(',', $trimmed)), fn ($v) => $v !== ''));
    }

    private function parseKeyValueString(string $str): array
    {
        $trimmed = trim($str);
        if ($trimmed === '') {
            return [];
        }

        if ((str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}')) ||
            (str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']'))) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        $parts  = explode(',', $trimmed);
        $result = [];
        foreach ($parts as $part) {
            if (str_contains($part, ':')) {
                [$key, $val] = explode(':', $part, 2);
                $result[trim($key)] = trim($val);
            } elseif (trim($part) !== '') {
                $result[] = trim($part);
            }
        }
        return $result;
    }

    public function byTable(Request $request, string $game, int $id)
    {
        return $this->buildTableHistoryResponse($request, $game, $id, $request->boolean('tab_only'));
    }

    private function applyTabScope($query, ?GameTable $tab, int $fallbackId): void
    {
        $query->where(function ($sub) use ($tab, $fallbackId) {
            if ($tab) {
                $sub->where('resolved_tab_id', $tab->id);
                $tabStrings = $this->tabMatchStrings($tab, $fallbackId);
                if (!empty($tabStrings)) {
                    $sub->orWhereIn('tab_id', $tabStrings);
                }
            } else {
                $sub->where('tab_id', (string) $fallbackId);
            }

            $sub->orWhere(function ($legacy) use ($fallbackId) {
                $legacy->where('table_id', $fallbackId)
                    ->where(function ($emptyTab) {
                        $emptyTab->whereNull('tab_id')->orWhere('tab_id', '');
                    });
            });
        });
    }

    private function buildTableHistoryResponse(Request $request, string $game, int $id, bool $tabOnly = false)
    {
        $model          = $this->resolveModel($game);
        $normalizedGame = $this->gameMap[strtoupper($game)][2];
        $tab            = GameTable::find($id);
        $configById     = !$tabOnly ? GameConfig::with('gameType')->find($id) : null;
        $matchesConfig  = $this->configMatchesGame($configById, $normalizedGame);

        $gameNo = $request->input('game_no');

        $applyWinnerFilter = function ($q) use ($request, $model) {
            if (!$request->winner) {
                return;
            }
            if ($model === RouletteHistory::class) {
                $w = strtolower($request->winner);
                if (is_numeric($w)) {
                    $q->where('winning_number', (int) $w);
                } else {
                    $q->where('winning_colour', $w);
                }
            } else {
                $w = strtolower($request->winner);
                $q->where(function ($sub) use ($w) {
                    $sub->whereRaw('LOWER(winner) = ?', [$w]);
                    if ($w === 'player') $sub->orWhere('winner', 'P');
                    if ($w === 'banker') $sub->orWhere('winner', 'B');
                    if ($w === 'tie')    $sub->orWhere('winner', 'T');
                    if ($w === 'andar')  $sub->orWhere('winner', 'A');
                    if ($w === 'bahar')  $sub->orWhere('winner', 'B');
                });
            }
        };

        $applyCommonFilters = function ($q) use ($request, $id, $tab, $matchesConfig, $applyWinnerFilter) {
            if ($matchesConfig) {
                $q->where(function ($sub) use ($id) {
                    $sub->where('game_config_id', $id)->orWhere('table_id', $id);
                });
            } else {
                $this->applyTabScope($q, $tab, $id);
            }

            if ($request->tab_id) {
                $q->where('tab_id', $request->tab_id);
            }
            if ($request->date) {
                $q->whereDate('date_time', $request->date);
            }
            $applyWinnerFilter($q);
        };

        // If no game_no, get the latest one from the target that matches filters
        if (!$gameNo) {
            $latestQuery = $model::query();
            $applyCommonFilters($latestQuery);
            $latest = $latestQuery->orderBy('date_time', 'desc')->orderBy('id', 'desc')->first();
            $gameNo = $latest ? $latest->game_no : null;
        }

        $query = $model::query();
        $applyCommonFilters($query);
        if ($gameNo) {
            $query->where('game_no', $gameNo);
        }
        $data = $query->orderBy('date_time', 'desc')->orderBy('id', 'desc')->get();

        $presetCache = [];
        $data = $data->map(function ($record) use ($normalizedGame, $id, &$presetCache) {
            $cacheKey = ($record->game_config_id ?? 'null') . '|' . ($record->resolved_tab_id ?? 'null') . '|' . ($record->table_id ?? $id);
            if (!array_key_exists($cacheKey, $presetCache)) {
                $presetCache[$cacheKey] = $this->resolveChipPresetForHistory(
                    $record->game_config_id ?? null,
                    $record->table_id ?? $id,
                    $record->resolved_tab_id ?? null,
                    $normalizedGame
                )?->toApiArray();
            }

            $payload = $record->toArray();
            $payload['chip_preset'] = $presetCache[$cacheKey];

            return $payload;
        });

        // Get navigation list (distinct game_nos ordered by time) that match filters
        $gameNosQuery = $model::query();
        $applyCommonFilters($gameNosQuery);
        $gameNos = $gameNosQuery->select('game_no')
            ->groupBy('game_no')
            ->orderByRaw('MAX(date_time) DESC, MAX(id) DESC')
            ->pluck('game_no')
            ->toArray();

        $currentIndex = array_search($gameNo, $gameNos);
        $prevGameNo = ($currentIndex !== false && isset($gameNos[$currentIndex + 1])) ? $gameNos[$currentIndex + 1] : null;
        $nextGameNo = ($currentIndex !== false && $currentIndex > 0) ? $gameNos[$currentIndex - 1] : null;

        // Wrap in a structure similar to pagination for compatibility
        return response()->json([
            'data'         => $data,
            'current_page' => $currentIndex !== false ? $currentIndex + 1 : 1,
            'last_page'    => count($gameNos),
            'total'        => count($gameNos),
            'from'         => $currentIndex !== false ? $currentIndex + 1 : 0,
            'to'           => $currentIndex !== false ? $currentIndex + 1 : 0,
            'per_page'     => 1,
            'game_no'      => $gameNo,
            'prev_game_no' => $prevGameNo,
            'next_game_no' => $nextGameNo,
            'all_game_nos' => $gameNos,
        ]);
    }

    public function byTab(Request $request, string $game, string $tabId)
    {
        $model = $this->resolveModel($game);
        $tab   = $this->resolveTabIdentifier($tabId);

        $data = $model::where(function ($q) use ($tabId, $tab) {
                $q->where('tab_id', $tabId);
                if ($tab) {
                    $q->orWhere('resolved_tab_id', $tab->id);
                    $tabStrings = $this->tabMatchStrings($tab, $tab->id);
                    if (!empty($tabStrings)) {
                        $q->orWhereIn('tab_id', $tabStrings);
                    }
                    $q->orWhere(function ($legacy) use ($tab) {
                        $legacy->where('table_id', $tab->id)
                            ->where(function ($emptyTab) {
                                $emptyTab->whereNull('tab_id')->orWhere('tab_id', '');
                            });
                    });
                }
            })
            ->when($request->table_id, fn ($q) => $q->where('table_id', $request->table_id))
            ->when($request->game_config_id, fn ($q) => $q->where('game_config_id', $request->game_config_id))
            ->orderBy('date_time', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($request->per_page ?? 50);

        return response()->json($data);
    }

    public function show(string $game, int $recordId)
    {
        $model = $this->resolveModel($game);
        $normalizedGame = $this->gameMap[strtoupper($game)][2];
        $record = $model::findOrFail($recordId);

        $chipPreset = $this->resolveChipPresetForHistory(
            $record->game_config_id ?? null,
            $record->table_id ?? null,
            $record->resolved_tab_id ?? null,
            $normalizedGame
        );

        $payload = $record->toArray();
        $payload['chip_preset'] = $chipPreset?->toApiArray();

        return response()->json($payload);
    }

    /**
     * Resolve the configured Chip Preset for the record/tab/game-type board.
     */
    private function resolveChipPresetForHistory(
        ?int $gameConfigId,
        mixed $tableOrTabId,
        ?int $resolvedTabId,
        string $normalizedGame
    ): ?Chip {
        $expectedCodes = $this->expectedGameCodes($normalizedGame);
        if (empty($expectedCodes)) {
            return null;
        }

        if ($gameConfigId) {
            $cfg = GameConfig::with(['gameType', 'chipPreset'])->find($gameConfigId);
            if ($this->configMatchesGame($cfg, $normalizedGame) && $cfg?->chipPreset) {
                return $cfg->chipPreset;
            }
        }

        $tabIdCandidate = $resolvedTabId ?? (is_numeric($tableOrTabId) ? (int) $tableOrTabId : null);
        if ($tabIdCandidate) {
            $tab = Tab::find($tabIdCandidate);
            if ($tab) {
                $assignedConfig = $tab->gameConfigs()
                    ->with(['gameType', 'chipPreset'])
                    ->whereHas('gameType', fn ($q) => $q->whereIn('code', $expectedCodes))
                    ->whereNotNull('chip_preset_id')
                    ->orderByDesc('is_default')
                    ->orderByDesc('is_active')
                    ->orderBy('game_configs.id')
                    ->first();
                if ($assignedConfig?->chipPreset) {
                    return $assignedConfig->chipPreset;
                }

                if ($tab->game_config_id) {
                    $primary = GameConfig::with(['gameType', 'chipPreset'])->find($tab->game_config_id);
                    if ($this->configMatchesGame($primary, $normalizedGame) && $primary?->chipPreset) {
                        return $primary->chipPreset;
                    }
                }
            }
        }

        if (is_numeric($tableOrTabId)) {
            $cfgByTable = GameConfig::with(['gameType', 'chipPreset'])->find((int) $tableOrTabId);
            if ($this->configMatchesGame($cfgByTable, $normalizedGame) && $cfgByTable?->chipPreset) {
                return $cfgByTable->chipPreset;
            }
        }

        return GameConfig::with(['gameType', 'chipPreset'])
            ->whereHas('gameType', fn ($q) => $q->whereIn('code', $expectedCodes))
            ->whereNotNull('chip_preset_id')
            ->orderByDesc('is_default')
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->first()
            ?->chipPreset;
    }
}
