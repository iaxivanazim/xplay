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
        'commission',
        'tie_min',
        'tie_max',
        'pair_min',
        'pair_max',
        'super6_min',
        'super6_max',
        'andar_min',
        'andar_max',
        'bahar_min',
        'bahar_max',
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
        'commission'             => 'decimal:4',
        'tie_min'                => 'decimal:2',
        'tie_max'                => 'decimal:2',
        'pair_min'               => 'decimal:2',
        'pair_max'               => 'decimal:2',
        'super6_min'             => 'decimal:2',
        'super6_max'             => 'decimal:2',
        'andar_min'              => 'decimal:2',
        'andar_max'              => 'decimal:2',
        'bahar_min'              => 'decimal:2',
        'bahar_max'              => 'decimal:2',
        'andar_bahar_game_count' => 'integer',
    ];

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

        return [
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
            'commission'             => $this->commission,
            'tie_min'                => $this->tie_min,
            'tie_max'                => $this->tie_max,
            'pair_min'               => $this->pair_min,
            'pair_max'               => $this->pair_max,
            'super6_min'             => $this->super6_min,
            'super6_max'             => $this->super6_max,
            'andar_min'              => $this->andar_min,
            'andar_max'              => $this->andar_max,
            'bahar_min'              => $this->bahar_min,
            'bahar_max'              => $this->bahar_max,
            'andar_bahar_game_count' => $this->andar_bahar_game_count,
            'is_default'             => (bool) $this->is_default,
            'is_active'              => (bool) $this->is_active,
            'payout_rules'           => $formattedRules,
            'created_at'             => $this->created_at?->toIso8601String(),
            'updated_at'             => $this->updated_at?->toIso8601String(),
        ];
    }
}
