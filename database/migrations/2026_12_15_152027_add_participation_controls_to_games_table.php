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
        Schema::table('games', function (Blueprint $table) {
            // MELHORIA-002: Aprovação manual opcional para participação
            $table->boolean('requires_approval')->default(false)->after('online_participation_type');
            
            // MELHORIA-003: Fechamento independente de inscrições
            $table->boolean('registration_closed')->default(false)->after('requires_approval');
            $table->timestamp('registration_closed_at')->nullable()->after('registration_closed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn(['requires_approval', 'registration_closed', 'registration_closed_at']);
        });
    }
};
