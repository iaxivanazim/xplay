<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameConfig extends Model
{
    protected $table = 'game_configs';

    protected $fillable = [
        'name',
        'device_ip',
        'game_type_id',
        'chip_preset_id',
        'min_bet',
        'max_bet',
        'burn_card',
        'roulette_type',
        'baccarat_6_commission',
        'max_board_bet',
        'line_straightup_min',
        'line_straightup_max',
        'limit_split_min',
        'limit_split_max',
        'limit_trio_min',
        'limit_trio_max',
        'limit_corner_min',
        'limit_corner_max',
        'limit_6_numbers_min',
        'limit_6_numbers_max',
        'limit_dozen_min',
        'limit_dozen_max',
        'limit_18_numbers_min',
        'limit_18_numbers_max',
        'player_min',
        'player_max',
        'banker_min',
        'banker_max',
        'super_6_min',
        'super_6_max',
        'tie_min',
        'tie_max',
        'pair_bet_min',
        'pair_bet_max',
        'board_bet_min',
        'board_bet_max',
        'andar_bahar_game_count',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'game_type_id'           => 'integer',
        'chip_preset_id'         => 'integer',
        'burn_card'              => 'integer',
        'is_active'              => 'boolean',
        'is_default'             => 'boolean',
        'baccarat_6_commission'  => 'boolean',
        'max_board_bet'          => 'decimal:2',
        'line_straightup_min'    => 'decimal:2',
        'line_straightup_max'    => 'decimal:2',
        'limit_split_min'        => 'decimal:2',
        'limit_split_max'        => 'decimal:2',
        'limit_trio_min'         => 'decimal:2',
        'limit_trio_max'         => 'decimal:2',
        'limit_corner_min'       => 'decimal:2',
        'limit_corner_max'       => 'decimal:2',
        'limit_6_numbers_min'    => 'decimal:2',
        'limit_6_numbers_max'    => 'decimal:2',
        'limit_dozen_min'        => 'decimal:2',
        'limit_dozen_max'        => 'decimal:2',
        'limit_18_numbers_min'   => 'decimal:2',
        'limit_18_numbers_max'   => 'decimal:2',
        'player_min'             => 'decimal:2',
        'player_max'             => 'decimal:2',
        'banker_min'             => 'decimal:2',
        'banker_max'             => 'decimal:2',
        'super_6_min'            => 'decimal:2',
        'super_6_max'            => 'decimal:2',
        'tie_min'                => 'decimal:2',
        'tie_max'                => 'decimal:2',
        'pair_bet_min'           => 'decimal:2',
        'pair_bet_max'           => 'decimal:2',
        'board_bet_min'          => 'decimal:2',
        'board_bet_max'          => 'decimal:2',
        'andar_bahar_game_count' => 'integer',
    ];

    public const DEFAULT_ROULETTE_MAX_BOARD_BET = 121600.00;

    protected static function booted(): void
    {
        static::saving(function (GameConfig $config) {
            $code = $config->relationLoaded('gameType')
                ? $config->gameType?->code
                : ($config->game_type_id ? GameType::where('id', $config->game_type_id)->value('code') : null);

            $group = self::limitGroupKey($code);

            if ($group === 'ROULETTE' && ($config->max_board_bet === null || $config->max_board_bet === '')) {
                $config->max_board_bet = self::DEFAULT_ROULETTE_MAX_BOARD_BET;
            } elseif ($group === 'AB') {
                $config->max_board_bet = null;
            }
        });
    }

    /**
     * Authoritative definition of per-game bet limit prefixes mapped to display labels and create defaults.
     */
    public static function limitDefinitions(): array
    {
        return [
            'ROULETTE' => [
                'line_straightup'  => ['label' => 'Line Straightup [x36]', 'default_min' => 100, 'default_max' => 2000],
                'limit_split'      => ['label' => 'Limit Split [x18]',     'default_min' => 100, 'default_max' => 2000],
                'limit_trio'       => ['label' => 'Limit Trio [x12]',      'default_min' => 100, 'default_max' => 2000],
                'limit_corner'     => ['label' => 'Limit Corner [x9]',     'default_min' => 100, 'default_max' => 2000],
                'limit_6_numbers'  => ['label' => 'Limit 6 Numbers [x6]',  'default_min' => 100, 'default_max' => 2000],
                'limit_dozen'      => ['label' => 'Limit Dozen [x3]',      'default_min' => 100, 'default_max' => 2000],
                'limit_18_numbers' => ['label' => 'Limit 18 Numbers [x2]', 'default_min' => 100, 'default_max' => 2000],
            ],
            'BAC' => [
                'player'   => ['label' => 'Player',   'default_min' => 100, 'default_max' => 2000],
                'banker'   => ['label' => 'Banker',   'default_min' => 100, 'default_max' => 2000],
                'super_6'  => ['label' => 'Super 6',  'default_min' => 100, 'default_max' => 2000],
                'tie'      => ['label' => 'Tie',      'default_min' => 100, 'default_max' => 2000],
                'pair_bet' => ['label' => 'Pair bet', 'default_min' => 100, 'default_max' => 2000],
            ],
            'AB' => [
                'board_bet' => ['label' => 'Board Bet', 'default_min' => 100, 'default_max' => 2000],
            ],
        ];
    }

    /**
     * Map payout rule bet positions to the corresponding bet limit prefix for a game type.
     * For Roulette Total Maximum (80%), only Straight Up, Split, Street, Corner, and Line apply.
     */
    public static function ruleLimitMapForGame(?string $gameCode): array
    {
        return match (self::limitGroupKey($gameCode)) {
            'ROULETTE' => [
                'STRAIGHT' => 'line_straightup',
                'SPLIT'    => 'limit_split',
                'STREET'   => 'limit_trio',
                'CORNER'   => 'limit_corner',
                'LINE'     => 'limit_6_numbers',
            ],
            default => [],
        };
    }

    /**
     * Compute Total Maximum (80%) = total(payout * max value) * 0.8 (applicable to ROULETTE).
     */
    public static function calculateTotalMaximum80(
        ?string $gameCode,
        iterable $rules,
        array $activeRuleFlags,
        array $customMultipliers,
        array $limitMaxValues,
        bool $isNoCommission = false
    ): float {
        $map = self::ruleLimitMapForGame($gameCode);
        if (empty($map)) {
            return 0.0;
        }

        $tempConfig = new self(['baccarat_6_commission' => $isNoCommission]);
        $tempConfig->setRelation('gameType', new GameType(['code' => $gameCode]));

        $total = 0.0;

        foreach ($rules as $rule) {
            $payoutId = $rule->payout_id;
            if (!($activeRuleFlags[$payoutId] ?? false)) {
                continue;
            }

            $pos = strtoupper(trim((string) ($rule->bet_position ?? '')));
            $limitPrefix = $map[$pos] ?? null;
            if ($limitPrefix === null) {
                continue;
            }

            $maxVal = (float) ($limitMaxValues[$limitPrefix] ?? 0);
            $effectivePayout = (float) ($tempConfig->resolvePayoutMultiplier(
                $rule,
                $customMultipliers[$payoutId] ?? $rule->payout_multiplier
            ) ?? 0);

            $total += ($effectivePayout * $maxVal);
        }

        return round($total * 0.8, 2);
    }

    /**
     * Return the highest numeric bet limit max value across a config's limit fields.
     */
    public static function highestConfiguredLimitMax(array $limitMaxValues): float
    {
        $highest = 0.0;

        foreach ($limitMaxValues as $value) {
            if ($value === null || $value === '' || !is_numeric($value)) {
                continue;
            }
            $highest = max($highest, (float) $value);
        }

        return round($highest, 2);
    }

    /**
     * Determine the minimum required max_board_bet combining any 80% formula and highest limit max.
     *
     * @return array{formula_min: float, limit_max: float, minimum: float}
     */
    public static function maxBoardBetRequirement(
        ?string $gameCode,
        iterable $rules,
        array $activeRuleFlags,
        array $customMultipliers,
        array $limitMaxValues,
        bool $isNoCommission = false
    ): array {
        $formulaMin = self::calculateTotalMaximum80(
            $gameCode,
            $rules,
            $activeRuleFlags,
            $customMultipliers,
            $limitMaxValues,
            $isNoCommission
        );
        $limitMax = self::highestConfiguredLimitMax($limitMaxValues);

        return [
            'formula_min' => $formulaMin,
            'limit_max'   => $limitMax,
            'minimum'     => round(max($formulaMin, $limitMax), 2),
        ];
    }

    public static function limitGroupKey(?string $gameCode): ?string
    {
        $code = strtoupper(trim((string) $gameCode));
        if (in_array($code, ['ROL', 'ROU', 'ROULETTE'], true)) {
            return 'ROULETTE';
        }

        return in_array($code, ['BAC', 'AB'], true) ? $code : null;
    }

    public function gameType()
    {
        return $this->belongsTo(GameType::class, 'game_type_id');
    }

    public function chipPreset()
    {
        return $this->belongsTo(Chip::class, 'chip_preset_id');
    }

    public function payoutRules()
    {
        return $this->hasMany(GameConfigPayoutRule::class, 'game_config_id');
    }

    public function activePayoutRules()
    {
        return $this->hasMany(GameConfigPayoutRule::class, 'game_config_id')
            ->where('is_active', 1)
            ->with('payoutRule');
    }

    public function tabs()
    {
        return $this->belongsToMany(Tab::class, 'tab_game_configs', 'game_config_id', 'tab_id')
            ->withPivot('is_active', 'assigned_by', 'assigned_at')
            ->withTimestamps();
    }

    public function primaryTabs()
    {
        return $this->hasMany(Tab::class, 'game_config_id');
    }

    public function baccaratHistories()
    {
        return $this->hasMany(BaccaratHistory::class, 'game_config_id');
    }

    public function andarbaharHistories()
    {
        return $this->hasMany(AndarbaharHistory::class, 'game_config_id');
    }

    public function rouletteHistories()
    {
        return $this->hasMany(RouletteHistory::class, 'game_config_id');
    }

    /**
     * Resolve effective payout multiplier without altering stored DB rows.
     * For Baccarat (BAC):
     * - Standard Commission (baccarat_6_commission = 0): B = 0.950, B6 = 0.950
     * - No Commission (baccarat_6_commission = 1): B = 1.000, B6 = 0.50
     */
    public function resolvePayoutMultiplier(?PayoutRule $rule, mixed $storedMultiplier = null): ?string
    {
        $position = strtoupper(trim((string) ($rule?->bet_position ?? '')));
        $gameCode = strtoupper(trim((string) ($this->gameType?->code ?? '')));

        if ($gameCode === 'BAC' && in_array($position, ['B', 'B6'], true)) {
            if ($this->baccarat_6_commission) {
                return $position === 'B' ? '1.000' : '0.50';
            }

            return '0.950';
        }

        $value = $storedMultiplier ?? $rule?->payout_multiplier;

        return $value !== null ? (string) $value : null;
    }

    /**
     * Serialize full GameConfig payload including effective payout rules.
     */
    public function toApiArray(bool $onlyActiveRules = false, bool $compactRuleKeys = false): array
    {
        $rules = $onlyActiveRules
            ? $this->payoutRules->where('is_active', 1)
            : $this->payoutRules;

        $formattedRules = $rules->map(function ($r) use ($compactRuleKeys) {
            $multiplier = $this->resolvePayoutMultiplier($r->payoutRule, $r->payout_multiplier);

            if ($compactRuleKeys) {
                return [
                    'rule_id'    => $r->payout_id,
                    'bet_name'   => $r->payoutRule?->bet_name,
                    'position'   => $r->payoutRule?->bet_position,
                    'multiplier' => $multiplier,
                ];
            }

            return [
                'payout_id'         => $r->payout_id,
                'bet_name'          => $r->payoutRule?->bet_name,
                'bet_position'      => $r->payoutRule?->bet_position,
                'payout_multiplier' => $multiplier,
                'is_active'         => (bool) $r->is_active,
            ];
        })->values()->all();

        $payload = [
            'id'                     => $this->id,
            'name'                   => $this->name,
            'game_type_id'           => (int) $this->game_type_id,
            'chip_preset_id'         => $this->chip_preset_id !== null ? (int) $this->chip_preset_id : null,
            'game_type'              => $this->gameType?->name,
            'game_code'              => $this->gameType?->code,
            'chip_preset'            => $this->chipPreset?->toApiArray(),
            'device_ip'              => $this->device_ip,
            'min_bet'                => $this->min_bet,
            'max_bet'                => $this->max_bet,
            'burn_card'              => $this->burn_card !== null ? (int) $this->burn_card : null,
            'roulette_type'          => $this->roulette_type,
            'baccarat_6_commission'  => (bool) $this->baccarat_6_commission,
            'max_board_bet'          => $this->max_board_bet,
            'andar_bahar_game_count' => $this->andar_bahar_game_count,
            'is_default'             => (bool) $this->is_default,
            'is_active'              => (bool) $this->is_active,
        ];

        foreach (self::limitDefinitions() as $group) {
            foreach (array_keys($group) as $prefix) {
                $payload["{$prefix}_min"] = $this->{"{$prefix}_min"};
                $payload["{$prefix}_max"] = $this->{"{$prefix}_max"};
            }
        }

        $payload['payout_rules'] = $formattedRules;
        $payload['created_at']   = $this->created_at?->toIso8601String();
        $payload['updated_at']   = $this->updated_at?->toIso8601String();

        return $payload;
    }
}
