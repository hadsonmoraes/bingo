<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('games')
            ->select('id')
            ->where(fn ($query) => $query->whereNull('public_token')->orWhere('public_token', ''))
            ->orderBy('id')
            ->chunkById(100, function ($games): void {
                foreach ($games as $game) {
                    DB::table('games')->where('id', $game->id)->update([
                        'public_token' => Str::random(48),
                    ]);
                }
            });

        Schema::table('games', function (Blueprint $table) {
            $table->string('visibility', 20)->default('public')->change();
        });
    }

    public function down(): void
    {
        // Tokens gerados não são removidos para não invalidar links já compartilhados.
    }
};
