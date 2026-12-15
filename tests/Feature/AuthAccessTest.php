<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Game;
use App\Models\User;
use App\Services\CardGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * O painel exige login, mas as telas públicas (TV/projetor e
 * acompanhamento de cartela via QR Code) permanecem acessíveis
 * sem autenticação.
 */
class AuthAccessTest extends TestCase
{
    use RefreshDatabase;

    private Game $game;

    private Card $card;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();

        $this->game = Game::create([
            'name' => 'Bingo da TV',
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_IN_PROGRESS,
            'owner_id' => $this->owner->id,
        ]);

        $this->card = app(CardGenerator::class)->createCard($this->game);
    }

    public function test_public_screen_is_accessible_without_login(): void
    {
        $this->get(route('games.screen', $this->game))->assertStatus(200);
    }

    public function test_public_card_tracking_is_accessible_without_login(): void
    {
        $this->get(route('games.cards.public', [$this->game, $this->card->code]))->assertStatus(200);
        $this->get(route('games.cards.public.state', [$this->game, $this->card->code]))->assertStatus(200);
    }

    public function test_guests_cannot_manage_games(): void
    {
        $this->get(route('games.create'))->assertRedirect(route('login'));
        $this->get(route('games.show', $this->game))->assertRedirect(route('login'));
        $this->get(route('games.state', $this->game))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_manage_games(): void
    {
        $this->actingAs($this->owner);

        $this->get(route('games.index'))->assertStatus(200);
        $this->get(route('games.show', $this->game))->assertStatus(200);
    }

    public function test_invalidated_session_redirects_protected_routes_to_login(): void
    {
        $this->actingAs($this->owner);
        auth()->logout();
        session()->invalidate();

        $this->get(route('games.index'))->assertRedirect(route('login'));
    }
}
