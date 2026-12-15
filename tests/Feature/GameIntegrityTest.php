<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Prize;
use App\Models\User;
use App\Services\CardGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private Game $game;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = User::factory()->create();
        $this->game = Game::create([
            'name' => 'Jogo integridade',
            'owner_id' => $owner->id,
            'mode' => Game::MODE_ONLINE,
            'online_participation_type' => 'rapido',
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
        ]);
        $this->game->prizes()->create([
            'name' => 'Prêmio',
            'rule' => Prize::RULE_ONE_LINE,
            'sort_order' => 1,
        ]);
    }

    public function test_game_retrieved_does_not_write_public_token(): void
    {
        $game = Game::create([
            'name' => 'Jogo sem token',
            'owner_id' => User::factory()->create()->id,
            'mode' => Game::MODE_ONLINE,
            'online_participation_type' => 'rapido',
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
        ]);

        $game->forceFill(['public_token' => null])->saveQuietly();
        $updatedAt = $game->updated_at;

        $found = Game::find($game->id);
        $this->assertNull($found->public_token);
        $this->assertEquals($updatedAt, $found->updated_at);
    }

    public function test_card_sequence_uses_highest_numeric_code_even_with_soft_deleted(): void
    {
        $generator = app(CardGenerator::class);

        // Cria cartelas e depois ajusta os códigos para simular ordem fora de sequência
        $cardA = $generator->createCard($this->game);
        $cardB = $generator->createCard($this->game);
        $cardA->update(['code' => 'C-0003']);
        $cardB->update(['code' => 'C-0002']);

        // C-0009 soft-deleted
        $card9 = $generator->createCard($this->game);
        $card9->update(['code' => 'C-0009']);
        $card9->delete();

        // Nova cartela deve ser C-0010 (maior código histórico, incluindo excluídos)
        $next = $generator->createCard($this->game);
        $this->assertSame('C-0010', $next->code);
    }

    public function test_first_card_starts_at_c0001(): void
    {
        $owner = User::factory()->create();
        $game = Game::create([
            'name' => 'Novo jogo',
            'owner_id' => $owner->id,
            'mode' => Game::MODE_ONLINE,
            'online_participation_type' => 'rapido',
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
        ]);
        $game->prizes()->create(['name' => 'Prêmio', 'rule' => Prize::RULE_ONE_LINE, 'sort_order' => 1]);

        $card = app(CardGenerator::class)->createCard($game);
        $this->assertSame('C-0001', $card->code);
    }
}
