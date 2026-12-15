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
        Schema::table('game_participations', function (Blueprint $table) {
            // MELHORIA-008: Índice composto para consultas frequentes por jogo e token
            $table->index(['game_id', 'participation_token'], 'idx_game_participation_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_participations', function (Blueprint $table) {
            $table->dropIndex('idx_game_participation_token');
        });
    }
};
