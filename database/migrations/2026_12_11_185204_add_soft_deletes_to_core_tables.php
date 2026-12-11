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
        $tables = [
            'cards',
            'prizes',
            'draws',
            'winners',
            'game_participations',
            'game_shares',
            'card_templates',
            'pdf_exports',
            'card_blocks',
            'game_events',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        // Also ensure games and users have deleted_at (they might already)
        if (Schema::hasTable('games') && ! Schema::hasColumn('games', 'deleted_at')) {
            Schema::table('games', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'deleted_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'cards',
            'prizes',
            'draws',
            'winners',
            'game_participations',
            'game_shares',
            'card_templates',
            'pdf_exports',
            'card_blocks',
            'game_events',
            'games',
            'users',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }
};
