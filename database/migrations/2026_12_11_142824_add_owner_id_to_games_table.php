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
        Schema::table('games', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });

        // Atribui jogos existentes ao primeiro usuário cadastrado
        $firstUser = DB::table('users')->orderBy('id')->first();
        if ($firstUser) {
            DB::table('games')
                ->whereNull('owner_id')
                ->update(['owner_id' => $firstUser->id]);
        }
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
        });
    }
};
