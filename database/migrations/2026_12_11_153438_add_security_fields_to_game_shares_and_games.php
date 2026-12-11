<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->string('public_token', 64)->nullable()->unique()->after('owner_id');
        });

        DB::table('games')->orderBy('id')->get()->each(function (object $game): void {
            DB::table('games')->where('id', $game->id)->update([
                'public_token' => Str::random(48),
            ]);
        });

        Schema::table('game_shares', function (Blueprint $table) {
            $table->boolean('can_invite')->default(false)->after('status');
            $table->timestamp('revoked_at')->nullable()->after('accepted_at');
        });
    }

    public function down(): void
    {
        Schema::table('game_shares', function (Blueprint $table) {
            $table->dropColumn(['can_invite', 'revoked_at']);
        });

        Schema::table('games', function (Blueprint $table) {
            $table->dropUnique(['public_token']);
            $table->dropColumn('public_token');
        });
    }
};
