<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('game_configs') && Schema::hasColumn('game_configs', 'max_board_bet')) {
            Schema::table('game_configs', function (Blueprint $table) {
                $table->decimal('max_board_bet', 12, 2)->nullable()->default(null)->change();
            });

            // Ensure no existing Roulette configs hold NULL max_board_bet
            $rouletteTypeIds = DB::table('game_types')
                ->whereIn(DB::raw('UPPER(code)'), ['ROL', 'ROU', 'ROULETTE'])
                ->pluck('id');

            if ($rouletteTypeIds->isNotEmpty()) {
                DB::table('game_configs')
                    ->whereIn('game_type_id', $rouletteTypeIds)
                    ->whereNull('max_board_bet')
                    ->update(['max_board_bet' => 121600.00]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('game_configs') && Schema::hasColumn('game_configs', 'max_board_bet')) {
            DB::table('game_configs')
                ->whereNull('max_board_bet')
                ->update(['max_board_bet' => 121600.00]);

            Schema::table('game_configs', function (Blueprint $table) {
                $table->decimal('max_board_bet', 12, 2)->default('121600')->nullable(false)->change();
            });
        }
    }
};
