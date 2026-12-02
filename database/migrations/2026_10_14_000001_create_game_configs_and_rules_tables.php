<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('game_configs')) {
            Schema::create('game_configs', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->foreignId('game_type_id')->constrained('game_types')->cascadeOnDelete();
                $table->string('min_bet')->default('10');
                $table->string('max_bet')->default('1000');
                $table->decimal('side_min_bet', 12, 2)->nullable();
                $table->decimal('side_max_bet', 12, 2)->nullable();
                $table->unsignedTinyInteger('burn_card')->default(0);
                $table->string('roulette_type', 20)->nullable()->default('european');
                $table->boolean('baccarat_6_commission')->default(0);
                $table->decimal('max_board_bet', 12, 2)->nullable();

                // Roulette specific bet limit fields
                $table->decimal('line_straightup_min', 12, 2)->nullable();
                $table->decimal('line_straightup_max', 12, 2)->nullable();
                $table->decimal('limit_split_min', 12, 2)->nullable();
                $table->decimal('limit_split_max', 12, 2)->nullable();
                $table->decimal('limit_trio_min', 12, 2)->nullable();
                $table->decimal('limit_trio_max', 12, 2)->nullable();
                $table->decimal('limit_corner_min', 12, 2)->nullable();
                $table->decimal('limit_corner_max', 12, 2)->nullable();
                $table->decimal('limit_6_numbers_min', 12, 2)->nullable();
                $table->decimal('limit_6_numbers_max', 12, 2)->nullable();
                $table->decimal('limit_dozen_min', 12, 2)->nullable();
                $table->decimal('limit_dozen_max', 12, 2)->nullable();
                $table->decimal('limit_18_numbers_min', 12, 2)->nullable();
                $table->decimal('limit_18_numbers_max', 12, 2)->nullable();

                // Baccarat specific bet limit fields
                $table->decimal('player_min', 12, 2)->nullable();
                $table->decimal('player_max', 12, 2)->nullable();
                $table->decimal('banker_min', 12, 2)->nullable();
                $table->decimal('banker_max', 12, 2)->nullable();
                $table->decimal('natural_min', 12, 2)->nullable();
                $table->decimal('natural_max', 12, 2)->nullable();
                $table->decimal('limit_tie_min', 12, 2)->nullable();
                $table->decimal('limit_tie_max', 12, 2)->nullable();
                $table->decimal('limit_sidebet_min', 12, 2)->nullable();
                $table->decimal('limit_sidebet_max', 12, 2)->nullable();

                // Andar Bahar specific bet limit fields
                $table->decimal('limit_1st_bet_min', 12, 2)->nullable();
                $table->decimal('limit_1st_bet_max', 12, 2)->nullable();
                $table->decimal('limit_2nd_bet_min', 12, 2)->nullable();
                $table->decimal('limit_2nd_bet_max', 12, 2)->nullable();

                $table->boolean('is_active')->default(1);
                $table->boolean('is_default')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('game_config_payout_rules')) {
            Schema::create('game_config_payout_rules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('game_config_id')->constrained('game_configs')->cascadeOnDelete();
                $table->foreignId('payout_id')->constrained('payout_rules', 'payout_id')->cascadeOnDelete();
                $table->boolean('is_active')->default(1);
                $table->decimal('payout_multiplier', 8, 3)->nullable();
                $table->timestamps();

                $table->unique(['game_config_id', 'payout_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('game_config_payout_rules');
        Schema::dropIfExists('game_configs');
    }
};
