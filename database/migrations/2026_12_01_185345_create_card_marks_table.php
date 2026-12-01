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
        Schema::create('card_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_block_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->timestamps();

            $table->unique(['card_id', 'card_block_id', 'number']);
            $table->index(['card_id', 'card_block_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('card_marks');
    }
};
