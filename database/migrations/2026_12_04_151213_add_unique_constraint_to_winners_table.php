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
        Schema::table('winners', function (Blueprint $table) {
            // Impede que a mesma cartela seja validada duas vezes para o mesmo prêmio
            // Permite empates: cartelas DIFERENTES (card_id diferente) no mesmo prêmio
            $table->unique(['game_id', 'prize_id', 'card_id'], 'winners_game_prize_card_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('winners', function (Blueprint $table) {
            $table->dropUnique('winners_game_prize_card_unique');
        });
    }
};
