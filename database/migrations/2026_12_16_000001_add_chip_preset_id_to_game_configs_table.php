<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_configs', function (Blueprint $table) {
            if (!Schema::hasColumn('game_configs', 'chip_preset_id')) {
                $table->foreignId('chip_preset_id')
                    ->nullable()
                    ->after('game_type_id')
                    ->constrained('chips')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('game_configs', function (Blueprint $table) {
            if (Schema::hasColumn('game_configs', 'chip_preset_id')) {
                $table->dropConstrainedForeignId('chip_preset_id');
            }
        });
    }
};
