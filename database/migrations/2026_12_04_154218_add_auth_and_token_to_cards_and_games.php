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
        Schema::table('cards', function (Blueprint $table) {
            // Token único para acesso público à cartela (QR Code)
            $table->string('access_token', 64)->unique()->nullable()->after('prize_snapshot');
        });

        Schema::table('games', function (Blueprint $table) {
            // Exigir autenticação para acessar cartela pública via QR Code
            $table->boolean('require_auth_for_public_card')->default(false)->after('na_boa_threshold');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropColumn('access_token');
        });

        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('require_auth_for_public_card');
        });
    }
};
