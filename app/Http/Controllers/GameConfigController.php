<?php

namespace App\Http\Controllers;

use App\Models\Chip;
use App\Models\GameConfig;
use App\Models\GameConfigPayoutRule;
use App\Models\GameType;
use App\Models\PayoutRule;
use App\Rules\PipeSeparatedNumbers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GameConfigController extends Controller
{
    public function index(Request $request)
    {
        $query = GameConfig::with(['gameType', 'chipPreset', 'payoutRules.payoutRule', 'tabs'])
            ->withCount('tabs');

        if ($request->filled('game_type_id')) {
            $query->where('game_type_id', $request->game_type_id);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status);
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $configs = $query->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->appends($request->all());

        $gameTypes = GameType::where('status', 1)->get();

        return view('game_configs.index', compact('configs', 'gameTypes'));
    }

    public function create()
    {
        $gameTypes = GameType::where('status', 1)->get();
        $chipPresets = Chip::where('status', 1)->orderBy('preset_name')->get();
        return view('game_configs.create', compact('gameTypes', 'chipPresets'));
    }

    public function store(Request $request)
    {
        $this->validateConfigRequest($request);

        DB::transaction(function () use ($request) {
            if ($request->boolean('is_default')) {
                GameConfig::where('game_type_id', $request->game_type_id)
                    ->update(['is_default' => 0]);
            }

            $config = GameConfig::create($this->extractConfigAttributes($request));
            $this->syncPayoutRules($config, $request);
        });

        return redirect()->route('game_configs.index')
            ->with('success', 'Game Configuration created successfully.');
    }

    public function edit(GameConfig $gameConfig)
    {
        $gameConfig->load(['gameType', 'chipPreset', 'payoutRules.payoutRule']);
        $gameTypes = GameType::where('status', 1)->get();
        $chipPresets = Chip::where('status', 1)
            ->when($gameConfig->chip_preset_id, fn ($q) => $q->orWhere('id', $gameConfig->chip_preset_id))
            ->orderBy('preset_name')
            ->get();

        // Payout rules for this game type
        $payoutRules = PayoutRule::where('game_type_id', $gameConfig->game_type_id)->get();
        $savedRules = $gameConfig->payoutRules->keyBy('payout_id');

        return view('game_configs.edit', compact('gameConfig', 'gameTypes', 'chipPresets', 'payoutRules', 'savedRules'));
    }

    public function update(Request $request, GameConfig $gameConfig)
    {
        $this->validateConfigRequest($request, $gameConfig);

        DB::transaction(function () use ($request, $gameConfig) {
            if ($request->boolean('is_default')) {
                GameConfig::where('game_type_id', $gameConfig->game_type_id)
                    ->where('id', '!=', $gameConfig->id)
                    ->update(['is_default' => 0]);
            }

            $gameConfig->update($this->extractConfigAttributes($request, $gameConfig));
            $this->syncPayoutRules($gameConfig, $request);
        });

        return redirect()->route('game_configs.index')
            ->with('success', 'Game Configuration updated successfully.');
    }

    public function destroy(GameConfig $gameConfig)
    {
        if ($gameConfig->tabs()->count() > 0 || $gameConfig->primaryTabs()->count() > 0) {
            return redirect()->route('game_configs.index')
                ->with('error', "Cannot delete configuration '{$gameConfig->name}' because it is assigned to active tabs.");
        }

        $gameConfig->delete();

        return redirect()->route('game_configs.index')
            ->with('success', 'Game Configuration deleted successfully.');
    }

    public function setDefault(GameConfig $gameConfig)
    {
        GameConfig::where('game_type_id', $gameConfig->game_type_id)
            ->update(['is_default' => 0]);

        $gameConfig->update(['is_default' => 1]);

        return redirect()->route('game_configs.index')
            ->with('success', "Configuration '{$gameConfig->name}' marked as default for {$gameConfig->gameType?->name}.");
    }

    public function toggleActive(GameConfig $gameConfig)
    {
        $gameConfig->update(['is_active' => !$gameConfig->is_active]);

        $statusStr = $gameConfig->is_active ? 'activated' : 'deactivated';
        return redirect()->route('game_configs.index')
            ->with('success', "Configuration '{$gameConfig->name}' {$statusStr}.");
    }

    public function getPayoutRules(Request $request, $gameTypeId)
    {
        $rules = PayoutRule::where('game_type_id', $gameTypeId)->get();

        if ($request->has('baccarat_6_commission') || $request->has('commission_mode')) {
            $mode = $request->has('baccarat_6_commission')
                ? $request->boolean('baccarat_6_commission')
                : $request->boolean('commission_mode');

            $previewConfig = new GameConfig([
                'game_type_id'          => (int) $gameTypeId,
                'baccarat_6_commission' => $mode,
            ]);
            $previewConfig->setRelation('gameType', GameType::find($gameTypeId));

            $rules = $rules->map(function ($rule) use ($previewConfig) {
                $rule->payout_multiplier = $previewConfig->resolvePayoutMultiplier($rule, $rule->payout_multiplier);
                return $rule;
            });
        }

        return response()->json($rules);
    }

    private function validateConfigRequest(Request $request, ?GameConfig $gameConfig = null): void
    {
        $rules = [
            'name'                   => 'required|string|max:255|unique:game_configs,name' . ($gameConfig ? ',' . $gameConfig->id : ''),
            'device_ip'              => 'nullable|string|max:45',
            'chip_preset_id'         => 'nullable|exists:chips,id',
            'min_bet'                => ['required', new PipeSeparatedNumbers],
            'max_bet'                => ['required', new PipeSeparatedNumbers],
            'burn_card'              => 'nullable|integer|min:0',
            'roulette_type'          => 'nullable|string|in:european,american,french',
            'baccarat_6_commission'  => 'nullable|boolean',
            'max_board_bet'          => 'nullable|numeric|min:0',
            'andar_bahar_game_count' => 'nullable|integer|min:0',
            'is_default'             => 'nullable|boolean',
            'is_active'              => 'nullable|boolean',
        ];

        foreach (GameConfig::limitDefinitions() as $group) {
            foreach (array_keys($group) as $prefix) {
                $rules["{$prefix}_min"] = 'nullable|numeric|min:0';
                $rules["{$prefix}_max"] = 'nullable|numeric|min:0';
            }
        }

        if (!$gameConfig) {
            $rules['game_type_id'] = 'required|exists:game_types,id';
        }

        $request->validate($rules);
        $this->validateMinMaxPairs($request->min_bet, $request->max_bet);
        $this->validateLimitPairRanges($request);
        $this->validateMaxBoardBetThreshold($request, $gameConfig);
    }

    private function validateMaxBoardBetThreshold(Request $request, ?GameConfig $gameConfig = null): void
    {
        $gameTypeId = $gameConfig ? $gameConfig->game_type_id : $request->game_type_id;
        $gameCode   = strtoupper((string) ($gameConfig?->gameType?->code ?? GameType::where('id', $gameTypeId)->value('code') ?? ''));
        $groupKey   = GameConfig::limitGroupKey($gameCode);

        if (!in_array($groupKey, ['BAC', 'ROULETTE'], true)) {
            return;
        }

        $maxBoardBet = $request->has('max_board_bet')
            ? $request->input('max_board_bet')
            : $gameConfig?->max_board_bet;

        if ($maxBoardBet === null || $maxBoardBet === '') {
            return;
        }

        $limitMaxValues = [];
        foreach (array_keys(GameConfig::limitDefinitions()[$groupKey] ?? []) as $prefix) {
            $limitMaxValues[$prefix] = $request->has("{$prefix}_max")
                ? $request->input("{$prefix}_max")
                : $gameConfig?->{"{$prefix}_max"};
        }

        $allRules    = PayoutRule::where('game_type_id', $gameTypeId)->get();
        $activeFlags = $request->input('payout_rules', []);
        $multipliers = $request->input('payout_multipliers', []);

        $requirement = GameConfig::maxBoardBetRequirement(
            $gameCode,
            $allRules,
            is_array($activeFlags) ? $activeFlags : [],
            is_array($multipliers) ? $multipliers : [],
            $limitMaxValues,
            $request->boolean('baccarat_6_commission')
        );

        $minRequired = $requirement['minimum'];
        if ((float) $maxBoardBet + 0.0001 < $minRequired) {
            $formatted = number_format($minRequired, 2, '.', '');
            $message   = $requirement['formula_min'] > 0 && $requirement['formula_min'] >= $requirement['limit_max']
                ? "Max Board Bet ({$maxBoardBet}) must be at least the Total Maximum (80%) value ({$formatted})."
                : "Max Board Bet ({$maxBoardBet}) must not be less than any configured limit max value ({$formatted}).";

            throw \Illuminate\Validation\ValidationException::withMessages([
                'max_board_bet' => $message,
            ]);
        }
    }

    private function validateLimitPairRanges(Request $request): void
    {
        $errors = [];

        foreach (GameConfig::limitDefinitions() as $group) {
            foreach ($group as $prefix => $meta) {
                $min = $request->input("{$prefix}_min");
                $max = $request->input("{$prefix}_max");

                if ($min !== null && $min !== '' && $max !== null && $max !== '' && (float) $max < (float) $min) {
                    $errors["{$prefix}_max"] = "{$meta['label']} max ({$max}) must be greater than or equal to min ({$min}).";
                }
            }
        }

        if (!empty($errors)) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }
    }

    private function extractConfigAttributes(Request $request, ?GameConfig $existing = null): array
    {
        $gameCount = $request->input('andar_bahar_game_count');
        $gameCode  = $existing
            ? $existing->gameType?->code
            : GameType::where('id', $request->game_type_id)->value('code');
        $activeGroup = GameConfig::limitGroupKey($gameCode);

        $attributes = [
            'name'                   => $request->name,
            'device_ip'              => $request->device_ip,
            'chip_preset_id'         => $request->filled('chip_preset_id') ? (int) $request->chip_preset_id : null,
            'min_bet'                => $request->min_bet,
            'max_bet'                => $request->max_bet,
            'burn_card'              => $request->burn_card ?? 0,
            'roulette_type'          => $request->roulette_type ?? 'european',
            'baccarat_6_commission'  => $request->boolean('baccarat_6_commission'),
            'max_board_bet'          => $this->resolveMaxBoardBetValue($request, $activeGroup, $existing),
            'andar_bahar_game_count' => ($gameCount !== null && $gameCount !== '') ? (int) $gameCount : null,
            'is_active'              => $request->boolean('is_active', true),
            'is_default'             => $request->boolean('is_default', false),
        ];

        foreach (GameConfig::limitDefinitions() as $groupKey => $group) {
            $isForThisGame = ($activeGroup === null || $activeGroup === $groupKey);
            foreach (array_keys($group) as $prefix) {
                $attributes["{$prefix}_min"] = $isForThisGame ? $this->nullableDecimal($request->input("{$prefix}_min")) : null;
                $attributes["{$prefix}_max"] = $isForThisGame ? $this->nullableDecimal($request->input("{$prefix}_max")) : null;
            }
        }

        if (!$existing) {
            $attributes['game_type_id'] = $request->game_type_id;
        }

        return $attributes;
    }

    private function resolveMaxBoardBetValue(Request $request, ?string $activeGroup, ?GameConfig $existing = null): ?string
    {
        if ($activeGroup === 'AB') {
            return null;
        }

        if (!$request->has('max_board_bet') && $existing) {
            $existingVal = $existing->max_board_bet;
            if ($activeGroup === 'ROULETTE' && ($existingVal === null || $existingVal === '')) {
                return number_format(GameConfig::DEFAULT_ROULETTE_MAX_BOARD_BET, 2, '.', '');
            }

            return $existingVal !== null ? (string) $existingVal : null;
        }

        $parsed = $this->nullableDecimal($request->input('max_board_bet'));
        if ($activeGroup === 'ROULETTE' && $parsed === null) {
            return number_format(GameConfig::DEFAULT_ROULETTE_MAX_BOARD_BET, 2, '.', '');
        }

        return $parsed;
    }

    private function nullableDecimal(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    private function syncPayoutRules(GameConfig $config, Request $request): void
    {
        $config->loadMissing('gameType');
        $allRules = PayoutRule::where('game_type_id', $config->game_type_id)->get();
        $activeRules = $request->input('payout_rules', []);
        $multipliers = $request->input('payout_multipliers', []);
        $existingRules = $config->payoutRules()->get()->keyBy('payout_id');
        $isBaccarat = strtoupper((string) ($config->gameType?->code ?? '')) === 'BAC';

        foreach ($allRules as $rule) {
            $position = strtoupper(trim((string) ($rule->bet_position ?? '')));
            $existing = $existingRules->get($rule->payout_id);

            // Preserve DB payout_multiplier for Baccarat B/B6; Commission Mode resolves display/API values dynamically
            $multiplier = ($isBaccarat && in_array($position, ['B', 'B6'], true))
                ? ($existing?->payout_multiplier ?? $rule->payout_multiplier)
                : ($multipliers[$rule->payout_id] ?? $rule->payout_multiplier);

            GameConfigPayoutRule::updateOrCreate(
                [
                    'game_config_id' => $config->id,
                    'payout_id'      => $rule->payout_id,
                ],
                [
                    'is_active'         => isset($activeRules[$rule->payout_id]) ? 1 : 0,
                    'payout_multiplier' => $multiplier,
                ]
            );
        }
    }

    private function validateMinMaxPairs(string $minBet, string $maxBet): void
    {
        $mins = array_map('trim', explode('|', $minBet));
        $maxs = array_map('trim', explode('|', $maxBet));

        if (count($mins) !== count($maxs)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'max_bet' => 'Min and Max bet must have the same number of pipe-separated values.'
            ]);
        }

        foreach ($mins as $i => $min) {
            if ((float) $maxs[$i] <= (float) $min) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'max_bet' => "Max bet value #" . ($i + 1) . " ({$maxs[$i]}) must be greater than min bet ({$min})."
                ]);
            }
        }
    }
}
