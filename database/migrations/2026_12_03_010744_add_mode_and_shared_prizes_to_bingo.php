<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->string('mode', 20)->default('in_person')->after('name');
        });

        Schema::create('card_block_prize', function (Blueprint $table) {
            $table->foreignId('card_block_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prize_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['card_block_id', 'prize_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_block_prize');

        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('mode');
        });
    }
};
