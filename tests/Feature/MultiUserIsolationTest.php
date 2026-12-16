<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameShare;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Testes de isolamento multiusuário — valida que:
 * - Usuários só acessam seus próprios jogos
 * - Jogos compartilhados funcionam corretamente
 * - Acessos não autorizados são bloqueados
 * - Revogação de acesso funciona
 * - IDs não são descobertos por manipulação de URL
 */
class MultiUserIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $guest;

    private User $unauthorized;

    private Game $ownerGame;

    private Game $otherGame;

    protected function setUp(): void
    {
        parent::setUp();

        // Criar usuários de teste
        $this->owner = User::factory()->create([
            'name' => 'Owner User',
            'email' => 'owner@test.com',
            'password' => Hash::make('password123'),
            'role' => 'organizer',
        ]);

        $this->guest = User::factory()->create([
            'name' => 'Guest User',
            'email' => 'guest@test.com',
            'password' => Hash::make('password123'),
        ]);

        $this->unauthorized = User::factory()->create([
            'name' => 'Unauthorized User',
            'email' => 'unauthorized@test.com',
            'password' => Hash::make('password123'),
        ]);

        // Criar jogos
        $this->ownerGame = Game::create([
            'name' => 'Owner Game',
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
            'owner_id' => $this->owner->id,
        ]);

        $this->otherGame = Game::create([
            'name' => 'Other Game',
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
            'owner_id' => $this->owner->id,
        ]);
    }

    public function test_owner_can_create_game(): void
    {
        $this->actingAs($this->owner);

        $response = $this->post('/games', [
            'name' => 'New Game',
            'mode' => Game::MODE_IN_PERSON,
            'number_min' => 1,
            'number_max' => 75,
            'card_format' => '75',
            'use_letters' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('games', [
            'name' => 'New Game',
            'owner_id' => $this->owner->id,
        ]);
    }

    public function test_guest_cannot_view_owner_game(): void
    {
        $this->actingAs($this->guest);

        $response = $this->get("/games/{$this->ownerGame->id}");
        $response->assertStatus(403); // Forbidden - não autorizado

        $response = $this->get("/games/{$this->otherGame->id}");
        $response->assertStatus(403);
    }

    public function test_unauthorized_cannot_view_owner_game(): void
    {
        $this->actingAs($this->unauthorized);

        $response = $this->get("/games/{$this->ownerGame->id}");
        $response->assertStatus(403);
    }

    public function test_owner_can_share_game_with_guest(): void
    {
        $this->actingAs($this->owner);

        $response = $this->post("/games/{$this->ownerGame->id}/shares", [
            'user_id' => $this->guest->id,
            'role' => 'viewer',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('game_shares', [
            'game_id' => $this->ownerGame->id,
            'user_id' => $this->guest->id,
            'role' => 'viewer',
            'status' => GameShare::STATUS_PENDING,
        ]);
    }

    public function test_guest_can_accept_share_and_view_game(): void
    {
        // Owner compartilha o jogo
        $this->actingAs($this->owner);
        $this->post("/games/{$this->ownerGame->id}/shares", [
            'user_id' => $this->guest->id,
            'role' => 'viewer',
        ]);

        // Guest aceita o convite
        $this->actingAs($this->guest);
        $share = GameShare::where('game_id', $this->ownerGame->id)
            ->where('user_id', $this->guest->id)
            ->first();

        $response = $this->post("/games/{$this->ownerGame->id}/shares/{$share->id}/accept");
        $response->assertRedirect();

        // Guest agora pode visualizar o jogo
        $response = $this->get("/games/{$this->ownerGame->id}");
        $response->assertStatus(200);
    }

    public function test_dashboard_shows_pending_invite_and_accept_grants_access(): void
    {
        $this->actingAs($this->owner);
        $this->post("/games/{$this->ownerGame->id}/shares", [
            'user_id' => $this->guest->id,
            'role' => 'viewer',
        ]);

        $this->actingAs($this->guest);

        // O convite pendente aparece no dashboard do convidado
        $this->get('/')
            ->assertOk()
            ->assertSee('Convites pendentes')
            ->assertSee('Owner Game');

        // Aceite pelo dashboard concede acesso imediato
        $share = GameShare::where('game_id', $this->ownerGame->id)
            ->where('user_id', $this->guest->id)
            ->sole();

        $this->post("/games/{$this->ownerGame->id}/shares/{$share->id}/accept")
            ->assertRedirect(route('games.show', $this->ownerGame));

        $this->get("/games/{$this->ownerGame->id}")->assertOk();
    }

    public function test_pending_share_does_not_grant_access(): void
    {
        // Owner compartilha o jogo
        $this->actingAs($this->owner);
        $this->post("/games/{$this->ownerGame->id}/shares", [
            'user_id' => $this->guest->id,
            'role' => 'viewer',
        ]);

        // Guest NÃO aceita o convite - status permanece pending
        $this->actingAs($this->guest);

        // Guest NÃO pode visualizar o jogo com convite pendente
        $response = $this->get("/games/{$this->ownerGame->id}");
        $response->assertStatus(403);
    }

    public function test_guest_cannot_modify_game(): void
    {
        $this->actingAs($this->guest);

        $response = $this->put("/games/{$this->ownerGame->id}", [
            'name' => 'Hacked Name',
            'owner_id' => $this->guest->id, // Tentativa de alterar proprietário
        ]);

        $response->assertStatus(403);

        // Verificar que o nome não foi alterado
        $this->assertDatabaseHas('games', [
            'id' => $this->ownerGame->id,
            'name' => 'Owner Game',
            'owner_id' => $this->owner->id,
        ]);
    }

    public function test_guest_cannot_access_via_api(): void
    {
        $this->actingAs($this->guest);

        // Tentar acessar API de estado do jogo
        $response = $this->getJson("/games/{$this->ownerGame->id}/state");
        $response->assertStatus(403);

        // Tentar acessar API de cartelas
        $response = $this->getJson("/games/{$this->ownerGame->id}/cards");
        $response->assertStatus(403);
    }

    public function test_guest_cannot_manipulate_id_in_url(): void
    {
        $this->actingAs($this->guest);

        // Tentar acessar jogo por ID (deve retornar 403)
        $response = $this->get("/games/{$this->ownerGame->id}");
        $response->assertStatus(403);

        // Tentar acessar outro jogo por ID
        $response = $this->get("/games/{$this->otherGame->id}");
        $response->assertStatus(403);
    }

    public function test_owner_can_revoke_guest_access(): void
    {
        // Owner compartilha o jogo
        $this->actingAs($this->owner);
        $this->post("/games/{$this->ownerGame->id}/shares", [
            'user_id' => $this->guest->id,
            'role' => 'viewer',
        ]);

        $share = GameShare::where('game_id', $this->ownerGame->id)
            ->where('user_id', $this->guest->id)
            ->first();

        // Guest aceita o convite
        $this->actingAs($this->guest);
        $this->post("/games/{$this->ownerGame->id}/shares/{$share->id}/accept");

        // Guest pode acessar o jogo
        $response = $this->get("/games/{$this->ownerGame->id}");
        $response->assertStatus(200);

        // Owner revoga o acesso
        $this->actingAs($this->owner);
        $response = $this->delete("/games/{$this->ownerGame->id}/shares/{$share->id}");
        $response->assertRedirect();

        // Guest perde acesso imediatamente
        $this->actingAs($this->guest);
        $response = $this->get("/games/{$this->ownerGame->id}");
        $response->assertStatus(403);
    }

    public function test_guest_with_old_session_cannot_access_revoked_game(): void
    {
        // Simular que o guest tinha acesso e depois foi revogado
        $share = GameShare::create([
            'game_id' => $this->ownerGame->id,
            'user_id' => $this->guest->id,
            'role' => 'viewer',
            'status' => GameShare::STATUS_ACTIVE,
            'accepted_at' => now(),
        ]);

        // Simular sessão antiga - usuário ainda está logado
        $this->actingAs($this->guest);

        // Verificar acesso (deve funcionar)
        $response = $this->get("/games/{$this->ownerGame->id}");
        $response->assertStatus(200);

        // Owner revoga o acesso
        $share->update([
            'status' => GameShare::STATUS_REVOKED,
            'revoked_by' => $this->owner->id,
            'revoked_at' => now(),
        ]);

        // Guest tenta acessar com sessão antiga
        $response = $this->get("/games/{$this->ownerGame->id}");
        $response->assertStatus(403);
    }

    public function test_games_are_isolated_in_list(): void
    {
        $this->actingAs($this->guest);

        $response = $this->get('/');
        $response->assertStatus(200);

        // Guest não deve ver jogos do owner
        $response->assertDontSee('Owner Game');
        $response->assertDontSee('Other Game');
    }

    public function test_shared_games_appear_in_guest_list(): void
    {
        // Criar compartilhamento ativo
        GameShare::create([
            'game_id' => $this->ownerGame->id,
            'user_id' => $this->guest->id,
            'role' => 'viewer',
            'status' => GameShare::STATUS_ACTIVE,
            'accepted_at' => now(),
        ]);

        $this->actingAs($this->guest);

        $response = $this->get('/');
        $response->assertStatus(200);

        // Guest deve ver o jogo compartilhado
        $response->assertSee('Owner Game');
        $response->assertSee('Compartilhado');
    }

    public function test_search_does_not_leak_games(): void
    {
        $this->actingAs($this->guest);

        // Tentar buscar jogos (se houver funcionalidade de busca)
        $response = $this->get('/?search=Owner');
        $response->assertStatus(200);

        // Guest não deve encontrar jogos do owner
        $response->assertDontSee('Owner Game');
    }

    public function test_cannot_share_with_self(): void
    {
        $this->actingAs($this->owner);

        $response = $this->post("/games/{$this->ownerGame->id}/shares", [
            'user_id' => $this->owner->id,
            'role' => 'viewer',
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_cannot_share_already_shared_user(): void
    {
        $this->actingAs($this->owner);

        // Compartilhar pela primeira vez
        $this->post("/games/{$this->ownerGame->id}/shares", [
            'user_id' => $this->guest->id,
            'role' => 'viewer',
        ]);

        // Tentar compartilhar novamente
        $response = $this->post("/games/{$this->ownerGame->id}/shares", [
            'user_id' => $this->guest->id,
            'role' => 'viewer',
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_guest_cannot_share_game(): void
    {
        $this->actingAs($this->guest);

        $response = $this->post("/games/{$this->ownerGame->id}/shares", [
            'user_id' => $this->unauthorized->id,
            'role' => 'viewer',
        ]);

        $response->assertStatus(403);
    }

    public function test_guest_cannot_revoke_share(): void
    {
        // Criar compartilhamento
        $share = GameShare::create([
            'game_id' => $this->ownerGame->id,
            'user_id' => $this->guest->id,
            'role' => 'viewer',
            'status' => GameShare::STATUS_ACTIVE,
            'accepted_at' => now(),
        ]);

        $this->actingAs($this->guest);

        // Guest não pode revogar compartilhamento
        $response = $this->delete("/games/{$this->ownerGame->id}/shares/{$share->id}");
        $response->assertStatus(403);
    }
}
