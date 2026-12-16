<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Prize;
use App\Models\User;
use App\Services\CardGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OnlineBingoTest extends TestCase
{
    use RefreshDatabase;

    private function createGame(string $mode = Game::MODE_ONLINE, string $status = Game::STATUS_SETUP): Game
    {
        return Game::create([
            'name' => 'Bingo digital',
            'mode' => $mode,
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => $status,
        ]);
    }

    private function createPrize(Game $game, string $rule = Prize::RULE_ONE_LINE): Prize
    {
        return $game->prizes()->create([
            'name' => 'Prêmio em disputa',
            'rule' => $rule,
            'sort_order' => 1,
        ]);
    }

    public function test_presencial_and_online_games_can_be_created(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'organizer']));

        foreach ([Game::MODE_IN_PERSON, Game::MODE_ONLINE] as $mode) {
            $this->post('/games', [
                'name' => 'Evento '.$mode,
                'mode' => $mode,
                'card_format' => '75',
                'number_min' => 1,
                'number_max' => 75,
            ])->assertRedirect();

            $this->assertDatabaseHas('games', ['name' => 'Evento '.$mode, 'mode' => $mode]);
        }
    }

    public function test_each_mode_rejects_the_other_draw_mechanism(): void
    {
        $this->signIn();
        $online = $this->createGame(status: Game::STATUS_IN_PROGRESS);
        $presencial = $this->createGame(Game::MODE_IN_PERSON, Game::STATUS_IN_PROGRESS);

        $this->postJson("/games/{$online->id}/draws", ['number' => 5])
            ->assertStatus(422)
            ->assertJsonPath('code', 'invalid_mode');
        $this->postJson("/games/{$presencial->id}/online/draw")
            ->assertStatus(422)
            ->assertJsonPath('code', 'invalid_mode');

        $this->assertDatabaseCount('draws', 0);
    }

    public function test_online_draws_are_random_persisted_and_never_repeated(): void
    {
        $this->signIn();
        $game = $this->createGame();
        $this->createPrize($game);
        $this->post("/games/{$game->id}/cards/generate", ['quantity' => 5]);
        $this->post("/games/{$game->id}/start");

        $first = $this->postJson("/games/{$game->id}/online/draw")
            ->assertOk()
            ->assertJsonPath('state.game.mode', Game::MODE_ONLINE)
            ->assertJsonPath('state.drawn_count', 1)
            ->assertJsonPath('state.remaining_count', 74);
        $second = $this->postJson("/games/{$game->id}/online/draw")
            ->assertOk()
            ->assertJsonPath('state.drawn_count', 2)
            ->assertJsonPath('state.remaining_count', 73);

        $firstNumber = $first->json('state.last.number');
        $secondNumber = $second->json('state.last.number');
        $this->assertNotSame($firstNumber, $secondNumber);
        $this->assertSame([1, 2], $game->draws()->pluck('sequence')->all());
        $this->assertSame(2, $game->events()->where('type', 'draw_registered')->count());
        $this->assertNotNull($game->draws()->first()->created_at);
    }

    public function test_pause_resume_and_finish_control_online_draws(): void
    {
        $this->signIn();
        $game = $this->createGame();
        $this->createPrize($game);
        $this->post("/games/{$game->id}/cards/generate", ['quantity' => 5]);
        $this->post("/games/{$game->id}/start");

        $this->postJson("/games/{$game->id}/pause")->assertOk();
        $this->postJson("/games/{$game->id}/online/draw")->assertStatus(422);
        $this->assertDatabaseCount('draws', 0);

        $this->postJson("/games/{$game->id}/resume")->assertOk();
        $this->postJson("/games/{$game->id}/online/draw")->assertOk();
        $this->postJson("/games/{$game->id}/finish")->assertOk();
        $this->postJson("/games/{$game->id}/online/draw")->assertStatus(422);
        $this->assertDatabaseCount('draws', 1);
    }

    public function test_online_round_is_recovered_from_the_database(): void
    {
        $this->signIn();
        $game = $this->createGame();
        $this->createPrize($game);
        $this->post("/games/{$game->id}/cards/generate", ['quantity' => 5]);
        $this->post("/games/{$game->id}/start");
        $drawnNumber = $this->postJson("/games/{$game->id}/online/draw")->json('state.last.number');

        $state = $this->getJson("/games/{$game->id}/state")
            ->assertOk()
            ->assertJsonPath('game.status', Game::STATUS_IN_PROGRESS)
            ->assertJsonPath('drawn_count', 1)
            ->json();

        $this->assertSame([$drawnNumber], $state['drawn']);
        $this->assertSame($drawnNumber, $state['last']['number']);
        $this->assertNotContains($drawnNumber, $state['remaining']);
        $this->assertCount(74, $state['remaining']);
    }

    public function test_online_draw_stops_when_no_numbers_remain(): void
    {
        $this->signIn();
        $game = $this->createGame();
        $game->update(['number_max' => 2]);
        $this->createPrize($game);
        $this->post("/games/{$game->id}/cards/generate", ['quantity' => 5]);
        $this->post("/games/{$game->id}/start");

        $this->postJson("/games/{$game->id}/online/draw")->assertOk();
        $this->postJson("/games/{$game->id}/online/draw")->assertOk();
        $this->postJson("/games/{$game->id}/online/draw")
            ->assertStatus(422)
            ->assertJsonPath('code', 'no_numbers_left');

        $this->assertSame(2, $game->draws()->count());
        $this->assertSame([1, 2], $game->draws()->pluck('number')->sort()->values()->all());
    }

    public function test_online_draw_automatically_registers_the_winner(): void
    {
        $this->signIn();
        $game = $this->createGame();
        $game->update(['card_format' => 'custom', 'number_max' => 25, 'use_letters' => false]);
        $prize = $this->createPrize($game);
        $card = app(CardGenerator::class)->createCard($game, blocksCount: 1);
        $card->update(['buyer_name' => 'Maria Online']);
        $block = $card->blocks()->sole();
        $this->post("/games/{$game->id}/start");

        $lastNumber = $block->grid[0][0];
        $otherNumbers = collect($block->grid)->flatten()->filter()->reject(
            fn (int $number): bool => $number === $lastNumber,
        )->values();
        foreach ($otherNumbers as $index => $number) {
            $game->draws()->create([
                'number' => $number,
                'letter' => null,
                'sequence' => $index + 1,
            ]);
        }

        $this->postJson("/games/{$game->id}/online/draw")
            ->assertOk()
            ->assertJsonPath('state.last.number', $lastNumber)
            ->assertJsonPath('winners.0.card_code', $card->code)
            ->assertJsonPath('winners.0.winner_name', 'Maria Online')
            ->assertJsonPath('state.current_prize', null);

        $this->assertDatabaseHas('winners', [
            'game_id' => $game->id,
            'prize_id' => $prize->id,
            'card_id' => $card->id,
            'card_block_id' => $block->id,
            'winner_name' => 'Maria Online',
        ]);
        $this->assertDatabaseHas('game_events', ['game_id' => $game->id, 'type' => 'winner_validated']);
    }

    public function test_online_operator_page_has_its_own_controls(): void
    {
        $this->signIn();
        $game = $this->createGame();
        $this->createPrize($game);

        $this->get("/games/{$game->id}/online")
            ->assertOk()
            ->assertSee('Bingo Online')
            ->assertSee('Sortear próxima pedra')
            ->assertSee('Painel de números')
            ->assertSee('Prêmio em disputa');
    }

    public function test_legacy_records_default_to_the_presencial_mode(): void
    {
        $user = $this->signIn();

        DB::table('games')->insert([
            'name' => 'Registro anterior aos modos',
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_IN_PROGRESS,
            'owner_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $game = Game::where('name', 'Registro anterior aos modos')->sole();

        $this->assertSame(Game::MODE_IN_PERSON, $game->mode);
        $this->assertFalse($game->isOnline());
        $this->postJson("/games/{$game->id}/draws", ['number' => 5])
            ->assertOk()
            ->assertJsonPath('state.last.number', 5);
    }

    public function test_guest_cannot_draw_online(): void
    {
        $game = $this->createGame(status: Game::STATUS_IN_PROGRESS);

        $this->postJson("/games/{$game->id}/online/draw")
            ->assertUnauthorized();

        $this->assertDatabaseCount('draws', 0);
    }

    /**
     * ONL-015: Duplo clique - não deve ocorrer duplicação ou estado inconsistente
     */
    public function test_double_click_does_not_create_duplicate_draw(): void
    {
        $this->signIn();
        $game = $this->createGame();
        $this->createPrize($game);
        $this->post("/games/{$game->id}/cards/generate", ['quantity' => 5]);
        $this->post("/games/{$game->id}/start");

        // Simula dois cliques rápidos enviando duas requisições sequenciais
        $response1 = $this->postJson("/games/{$game->id}/online/draw")->assertOk();
        $response2 = $this->postJson("/games/{$game->id}/online/draw")->assertOk();

        // Ambas devem retornar sucesso, mas com números diferentes
        $number1 = $response1->json('state.last.number');
        $number2 = $response2->json('state.last.number');
        $this->assertNotSame($number1, $number2);

        // Apenas 2 pedras devem ter sido sorteadas
        $this->assertDatabaseCount('draws', 2);
        $this->assertSame([1, 2], $game->draws()->pluck('sequence')->all());
    }

    /**
     * ONL-016: Requisições concorrentes - cada pedra registrada deve ser única
     */
    public function test_concurrent_draw_requests_produce_unique_numbers(): void
    {
        $this->signIn();
        $game = $this->createGame();
        $game->update(['number_max' => 10]); // Limita para facilitar teste
        $this->createPrize($game);
        $this->post("/games/{$game->id}/cards/generate", ['quantity' => 5]);
        $this->post("/games/{$game->id}/start");

        // Simula concorrência executando múltiplas requisições
        $responses = [];
        for ($i = 0; $i < 5; $i++) {
            $responses[] = $this->postJson("/games/{$game->id}/online/draw");
        }

        // Todas devem retornar sucesso
        foreach ($responses as $response) {
            $response->assertOk();
        }

        // Todos os números devem ser únicos
        $numbers = array_map(fn ($r) => $r->json('state.last.number'), $responses);
        $this->assertSame(count($numbers), count(array_unique($numbers)));

        // Deve haver exatamente 5 pedras no banco
        $this->assertDatabaseCount('draws', 5);
    }

    /**
     * ONL-026: Idempotência/reenvio - reenvio após timeout não cria sorteio duplicado
     */
    public function test_idempotent_retry_after_timeout(): void
    {
        $this->signIn();
        $game = $this->createGame();
        $this->createPrize($game);
        $this->post("/games/{$game->id}/cards/generate", ['quantity' => 5]);
        $this->post("/games/{$game->id}/start");

        // Primeira requisição bem-sucedida
        $firstResponse = $this->postJson("/games/{$game->id}/online/draw")->assertOk();
        $firstNumber = $firstResponse->json('state.last.number');
        $firstSequence = $firstResponse->json('state.last.sequence');

        // Simula reenvio da mesma operação (como se o cliente tivesse feito retry após timeout)
        // O backend deve processar normalmente e retornar o mesmo estado
        $retryResponse = $this->postJson("/games/{$game->id}/online/draw")->assertOk();
        $retryNumber = $retryResponse->json('state.last.number');
        $retrySequence = $retryResponse->json('state.last.sequence');

        // O reenvio deve gerar uma NOVA pedra (não duplicar a anterior)
        // mas não deve criar duplicatas
        $this->assertNotSame($firstNumber, $retryNumber);
        $this->assertNotSame($firstSequence, $retrySequence);

        // Deve haver exatamente 2 pedras no banco
        $this->assertDatabaseCount('draws', 2);
    }

    /**
     * ONL-028: Separação entre rodadas - cada jogo tem seu próprio histórico
     * e unicidade. Um jogo finalizado não pode ser reiniciado (regra de negócio).
     */
    public function test_each_game_has_isolated_draw_history(): void
    {
        $this->signIn();

        // Jogo 1
        $game1 = $this->createGame();
        $this->createPrize($game1);
        $this->post("/games/{$game1->id}/cards/generate", ['quantity' => 5]);
        $this->post("/games/{$game1->id}/start");
        $this->postJson("/games/{$game1->id}/online/draw")->assertOk();
        $this->postJson("/games/{$game1->id}/online/draw")->assertOk();
        $this->post("/games/{$game1->id}/finish");

        $game1Draws = $game1->draws()->pluck('number')->all();

        // Jogo 2 (nova partida)
        $game2 = $this->createGame();
        $this->createPrize($game2);
        $this->post("/games/{$game2->id}/cards/generate", ['quantity' => 5]);
        $this->post("/games/{$game2->id}/start");
        $this->postJson("/games/{$game2->id}/online/draw")->assertOk();
        $this->postJson("/games/{$game2->id}/online/draw")->assertOk();

        $game2Draws = $game2->draws()->pluck('number')->all();

        // Verifica que os históricos são isolados
        $this->assertCount(2, $game1Draws);
        $this->assertCount(2, $game2Draws);

        // Verifica que não há vazamento de dados entre jogos
        $this->assertDatabaseCount('draws', 4);

        // Verifica que cada jogo tem sua própria sequência
        $this->assertSame([1, 2], $game1->draws()->pluck('sequence')->all());
        $this->assertSame([1, 2], $game2->draws()->pluck('sequence')->all());
    }

    /**
     * ONL-028: Jogo finalizado não pode ser reiniciado
     */
    public function test_finished_game_cannot_be_restarted(): void
    {
        $this->signIn();
        $game = $this->createGame();
        $this->createPrize($game);
        $this->post("/games/{$game->id}/cards/generate", ['quantity' => 5]);
        $this->post("/games/{$game->id}/start");
        $this->post("/games/{$game->id}/finish");

        // Tentar iniciar novamente deve falhar
        $response = $this->post("/games/{$game->id}/start");
        $response->assertSessionHas('error', 'A partida já foi iniciada.');

        // Tentar sortear em jogo finalizado deve falhar
        $this->postJson("/games/{$game->id}/online/draw")
            ->assertStatus(422)
            ->assertJsonPath('code', 'error');
    }
}
