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
        'natural_min',
        'natural_max',
        'limit_tie_min',
        'limit_tie_max',
        'limit_sidebet_min',
        'limit_sidebet_max',
        'limit_1st_bet_min',
        'limit_1st_bet_max',
        'limit_2nd_bet_min',
        'limit_2nd_bet_max',
        'andar_bahar_game_count',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'game_type_id'           => 'integer',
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
        'natural_min'            => 'decimal:2',
        'natural_max'            => 'decimal:2',
        'limit_tie_min'          => 'decimal:2',
        'limit_tie_max'          => 'decimal:2',
        'limit_sidebet_min'      => 'decimal:2',
        'limit_sidebet_max'      => 'decimal:2',
        'limit_1st_bet_min'      => 'decimal:2',
        'limit_1st_bet_max'      => 'decimal:2',
        'limit_2nd_bet_min'      => 'decimal:2',
        'limit_2nd_bet_max'      => 'decimal:2',
        'andar_bahar_game_count' => 'integer',
    ];

    /**
     * Authoritative definition of per-game bet limit prefixes mapped to display labels and create defaults.
     */
    public static function limitDefinitions(): array
    {
        return [
            'ROULETTE' => [
                'line_straightup'  => ['label' => 'Line Straightup [x36]', 'default_min' => 10, 'default_max' => 500],
                'limit_split'      => ['label' => 'Limit Split [x18]',     'default_min' => 10, 'default_max' => 1000],
                'limit_trio'       => ['label' => 'Limit Trio [x12]',      'default_min' => 10, 'default_max' => 1500],
                'limit_corner'     => ['label' => 'Limit Corner [x9]',     'default_min' => 10, 'default_max' => 2000],
                'limit_6_numbers'  => ['label' => 'Limit 6 Numbers [x6]',  'default_min' => 10, 'default_max' => 3000],
                'limit_dozen'      => ['label' => 'Limit Dozen [x3]',      'default_min' => 10, 'default_max' => 5000],
                'limit_18_numbers' => ['label' => 'Limit 18 Numbers [x2]', 'default_min' => 10, 'default_max' => 10000],
            ],
            'BAC' => [
                'player'        => ['label' => 'Player',        'default_min' => 10, 'default_max' => 5000],
                'banker'        => ['label' => 'Banker',        'default_min' => 10, 'default_max' => 5000],
                'natural'       => ['label' => 'Natural',       'default_min' => 10, 'default_max' => 1000],
                'limit_tie'     => ['label' => 'Limit Tie',     'default_min' => 10, 'default_max' => 500],
                'limit_sidebet' => ['label' => 'Limit Sidebet', 'default_min' => 10, 'default_max' => 500],
            ],
            'AB' => [
                'limit_1st_bet' => ['label' => 'Limit 1st bet', 'default_min' => 10, 'default_max' => 2500],
                'limit_2nd_bet' => ['label' => 'Limit 2nd bet', 'default_min' => 10, 'default_max' => 2500],
            ],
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
            'game_type'              => $this->gameType?->name,
            'game_code'              => $this->gameType?->code,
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
