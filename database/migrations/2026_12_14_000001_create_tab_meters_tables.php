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
        if (!Schema::hasTable('tab_meters')) {
            Schema::create('tab_meters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tab_id')->unique()->constrained('tabs')->cascadeOnDelete();
                $table->decimal('coin_in', 16, 2)->default(0.00);
                $table->decimal('coin_out', 16, 2)->default(0.00);
                $table->decimal('total_in', 16, 2)->default(0.00);
                $table->decimal('total_out', 16, 2)->default(0.00);
                $table->decimal('manual_add_credit', 16, 2)->default(0.00);
                $table->decimal('cancel_credit', 16, 2)->default(0.00);
                $table->unsignedBigInteger('games_played')->default(0);
                $table->timestamp('last_event_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tab_meter_logs')) {
            Schema::create('tab_meter_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tab_id')->constrained('tabs')->cascadeOnDelete();
                $table->unsignedBigInteger('session_id')->nullable();
                $table->string('category', 30);
                $table->string('event_type', 40);
                $table->string('source', 50);
                $table->string('game_no', 100)->nullable();
                $table->string('game_type', 50)->nullable();
                $table->string('reference', 100)->nullable();
                $table->decimal('coin_in_delta', 16, 2)->default(0.00);
                $table->decimal('coin_out_delta', 16, 2)->default(0.00);
                $table->decimal('total_in_delta', 16, 2)->default(0.00);
                $table->decimal('total_out_delta', 16, 2)->default(0.00);
                $table->decimal('manual_add_credit_delta', 16, 2)->default(0.00);
                $table->decimal('cancel_credit_delta', 16, 2)->default(0.00);
                $table->integer('games_played_delta')->default(0);
                $table->string('notes', 255)->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['tab_id', 'created_at']);
                $table->index(['tab_id', 'category', 'game_no']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tab_meter_logs');
        Schema::dropIfExists('tab_meters');
    }
};
