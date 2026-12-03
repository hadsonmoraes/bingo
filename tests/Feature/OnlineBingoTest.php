<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Prize;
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
        $this->signIn();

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
            ->assertSee('Pedras restantes')
            ->assertSee('Prêmio em disputa');
    }

    public function test_legacy_records_default_to_the_presencial_mode(): void
    {
        DB::table('games')->insert([
            'name' => 'Registro anterior aos modos',
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_IN_PROGRESS,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $game = Game::where('name', 'Registro anterior aos modos')->sole();
        $this->signIn();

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
}
