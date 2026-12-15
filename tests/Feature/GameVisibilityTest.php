<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Prize;
use App\Models\User;
use App\Services\CardGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function createGame(User $owner, string $visibility): Game
    {
        return Game::create([
            'name' => 'Evento '.$visibility,
            'owner_id' => $owner->id,
            'mode' => Game::MODE_ONLINE,
            'online_participation_type' => 'rapido',
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
            'visibility' => $visibility,
        ]);
    }

    public function test_public_screen_and_state_do_not_require_a_token(): void
    {
        $game = $this->createGame(User::factory()->create(), Game::VISIBILITY_PUBLIC);

        $this->get(route('games.screen', $game))->assertOk();
        $this->getJson(route('games.public-state', $game))
            ->assertOk()
            ->assertJsonPath('game.id', $game->id);
    }

    public function test_private_screen_and_state_require_the_game_token(): void
    {
        $game = $this->createGame(User::factory()->create(), Game::VISIBILITY_PRIVATE);

        $this->get(route('games.screen', $game))->assertNotFound();
        $this->get(route('games.screen', ['game' => $game, 'token' => 'invalid']))->assertNotFound();
        $this->get($game->screenUrl())->assertOk();
        $this->getJson(route('games.public-state', $game))->assertNotFound();
        $this->getJson(route('games.public-state', ['game' => $game, 'token' => $game->public_token]))
            ->assertOk()
            ->assertJsonPath('game.id', $game->id);
    }

    public function test_private_card_accepts_game_token_or_unguessable_card_access_token(): void
    {
        $owner = User::factory()->create();
        $game = $this->createGame($owner, Game::VISIBILITY_PRIVATE);
        $game->prizes()->create(['name' => 'Prêmio', 'rule' => Prize::RULE_ONE_LINE, 'sort_order' => 1]);
        $card = app(CardGenerator::class)->createCard($game, blocksCount: 1);
        $accessToken = $card->getAccessToken();

        $this->get(route('games.cards.public', [$game, $card->code]))->assertNotFound();
        $this->get(route('games.cards.public', ['game' => $game, 'code' => $card->code, 'token' => $game->public_token]))->assertOk();
        $this->get(route('games.cards.public', [$game, $accessToken]))->assertOk();
        $this->getJson(route('games.cards.public.state', [$game, $accessToken]))
            ->assertOk()
            ->assertJsonPath('remaining_count', 75);
    }

    public function test_public_vitrine_lists_only_public_games_without_private_data(): void
    {
        $owner = User::factory()->create();
        $public = $this->createGame($owner, Game::VISIBILITY_PUBLIC);
        $approval = $this->createGame($owner, Game::VISIBILITY_APPROVAL);
        $private = $this->createGame($owner, Game::VISIBILITY_PRIVATE);
        $public->update(['name' => 'Bingo da Escola']);
        $approval->update(['name' => 'Bingo da Aprovação']);
        $private->update(['name' => 'Bingo Secreto']);
        $public->cards()->create(['code' => 'C-0001', 'grid' => [], 'buyer_name' => 'Nome Privado']);

        $this->get(route('public.games.index'))
            ->assertOk()
            ->assertSee('Bingo da Escola')
            ->assertSee('Bingo da Aprovação')
            ->assertDontSee('Bingo Secreto')
            ->assertDontSee('Nome Privado');

        $this->get(route('public.games.index', ['search' => 'Escola']))
            ->assertSee('Bingo da Escola')
            ->assertDontSee('Bingo da Aprovação');

        $this->get(route('public.games.show', $public))->assertOk()->assertSee('Bingo da Escola');
        $this->get(route('public.games.show', $private))->assertNotFound();
        $this->assertTrue($approval->requiresApproval());
    }

    public function test_private_participation_requires_the_game_token(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $game = $this->createGame($owner, Game::VISIBILITY_PRIVATE);
        $game->prizes()->create(['name' => 'Prêmio', 'rule' => Prize::RULE_ONE_LINE, 'sort_order' => 1]);

        $this->get("/bingo-rapido/{$game->id}/token-invalido")
            ->assertNotFound();
        $this->post("/bingo-rapido/{$game->id}/token-invalido/generate", ['name' => 'A'])
            ->assertNotFound();

        $this->post("/bingo-rapido/{$game->id}/{$game->public_token}/generate", ['name' => 'A'])
            ->assertOk();
        $this->assertSame(1, $game->cards()->count());

        $game->update(['online_participation_type' => 'cadastro']);
        $participant = User::factory()->create(['role' => 'participant']);
        $this->actingAs($participant)
            ->post("/games/{$game->id}/participate", ['name' => 'B'])
            ->assertNotFound();
        $this->actingAs($participant)
            ->post("/games/{$game->id}/participate?token={$game->public_token}", ['name' => 'B'])
            ->assertRedirect(route('participant.show', $game));
        $this->assertSame(2, $game->cards()->count());
    }

    public function test_visibility_and_approval_can_be_configured_on_create_and_edit(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);

        $this->actingAs($owner)->post('/games', [
            'name' => 'Jogo configurável',
            'mode' => Game::MODE_ONLINE,
            'online_participation_type' => 'rapido',
            'card_format' => '75',
            'number_min' => 1,
            'number_max' => 75,
            'visibility' => Game::VISIBILITY_APPROVAL,
            'requires_approval' => '1',
        ])->assertRedirect();

        $game = Game::where('name', 'Jogo configurável')->sole();
        $this->assertSame(Game::VISIBILITY_APPROVAL, $game->visibility);
        $this->assertTrue($game->requires_approval);

        $this->actingAs($owner)->put("/games/{$game->id}", [
            'name' => 'Jogo configurável',
            'visibility' => Game::VISIBILITY_PRIVATE,
        ])->assertRedirect();

        $game->refresh();
        $this->assertSame(Game::VISIBILITY_PRIVATE, $game->visibility);
        $this->assertFalse($game->requires_approval);
    }
}
