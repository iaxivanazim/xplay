<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\GameConfig;
use App\Models\GameConfigPayoutRule;
use App\Models\GameType;
use App\Models\PayoutRule;

class DefaultGameConfigSeeder extends Seeder
{
    public function run(): void
    {
        $bac = GameType::where('code', 'BAC')->first();
        $ab  = GameType::where('code', 'AB')->first();
        $rol = GameType::whereIn('code', ['ROL', 'ROU'])->first();

        // 1. European Roulette Default Config
        if ($rol) {
            $rolConfig = GameConfig::firstOrCreate(
                ['name' => 'Standard European Roulette'],
                [
                    'game_type_id'         => $rol->id,
                    'min_bet'              => '10|25|50',
                    'max_bet'              => '500|1000|2000',
                    'roulette_type'        => 'european',
                    'max_board_bet'        => 121600.00,
                    'line_straightup_min'  => 100.00,
                    'line_straightup_max'  => 2000.00,
                    'limit_split_min'      => 100.00,
                    'limit_split_max'      => 2000.00,
                    'limit_trio_min'       => 100.00,
                    'limit_trio_max'       => 2000.00,
                    'limit_corner_min'     => 100.00,
                    'limit_corner_max'     => 2000.00,
                    'limit_6_numbers_min'  => 100.00,
                    'limit_6_numbers_max'  => 2000.00,
                    'limit_dozen_min'      => 100.00,
                    'limit_dozen_max'      => 2000.00,
                    'limit_18_numbers_min' => 100.00,
                    'limit_18_numbers_max' => 2000.00,
                    'is_active'            => 1,
                    'is_default'           => 1,
                ]
            );

            // Attach all Roulette payout rules
            $rolRules = PayoutRule::where('game_type_id', $rol->id)->get();
            foreach ($rolRules as $rule) {
                GameConfigPayoutRule::firstOrCreate(
                    [
                        'game_config_id' => $rolConfig->id,
                        'payout_id'      => $rule->payout_id,
                    ],
                    [
                        'is_active'         => 1,
                        'payout_multiplier' => $rule->payout_multiplier,
                    ]
                );
            }
        }

        // 2. Baccarat Default Config
        if ($bac) {
            $bacConfig = GameConfig::firstOrCreate(
                ['name' => 'Standard Baccarat'],
                [
                    'game_type_id'          => $bac->id,
                    'min_bet'               => '10|50|100',
                    'max_bet'               => '500|2000|5000',
                    'burn_card'             => 1,
                    'baccarat_6_commission' => 1,
                    'max_board_bet'         => 10000.00,
                    'player_min'            => 100.00,
                    'player_max'            => 2000.00,
                    'banker_min'            => 100.00,
                    'banker_max'            => 2000.00,
                    'super_6_min'           => 100.00,
                    'super_6_max'           => 2000.00,
                    'tie_min'               => 100.00,
                    'tie_max'               => 2000.00,
                    'pair_bet_min'          => 100.00,
                    'pair_bet_max'          => 2000.00,
                    'is_active'             => 1,
                    'is_default'            => 1,
                ]
            );

            $bacRules = PayoutRule::where('game_type_id', $bac->id)->get();
            foreach ($bacRules as $rule) {
                GameConfigPayoutRule::firstOrCreate(
                    [
                        'game_config_id' => $bacConfig->id,
                        'payout_id'      => $rule->payout_id,
                    ],
                    [
                        'is_active'         => 1,
                        'payout_multiplier' => $rule->payout_multiplier,
                    ]
                );
            }
        }

        // 3. Andar Bahar Default Config
        if ($ab) {
            $abConfig = GameConfig::firstOrCreate(
                ['name' => 'Standard Andar Bahar'],
                [
                    'game_type_id'           => $ab->id,
                    'min_bet'                => '10|50|100',
                    'max_bet'                => '500|2000|5000',
                    'burn_card'              => 1,
                    'board_bet_min'          => 100.00,
                    'board_bet_max'          => 2000.00,
                    'andar_bahar_game_count' => 0,
                    'is_active'              => 1,
                    'is_default'             => 1,
                ]
            );

            $abRules = PayoutRule::where('game_type_id', $ab->id)->get();
            foreach ($abRules as $rule) {
                GameConfigPayoutRule::firstOrCreate(
                    [
                        'game_config_id' => $abConfig->id,
                        'payout_id'      => $rule->payout_id,
                    ],
                    [
                        'is_active'         => 1,
                        'payout_multiplier' => $rule->payout_multiplier,
                    ]
                );
            }
        }
    }
}
