<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameParticipation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAndParticipationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_dashboard_and_organizer_cannot(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $organizer = User::factory()->create(['role' => 'organizer', 'status' => 'active']);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();

        $this->actingAs($organizer)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admin_can_block_and_unblock_a_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $participant = User::factory()->create(['role' => 'participant', 'status' => 'active']);

        $this->actingAs($admin)
            ->post("/admin/users/{$participant->id}/block", ['reason' => 'Violação das regras'])
            ->assertRedirect();

        $participant->refresh();
        $this->assertNotNull($participant->blocked_at);
        $this->assertSame('Violação das regras', $participant->blocked_reason);

        $this->actingAs($admin)
            ->post("/admin/users/{$participant->id}/unblock")
            ->assertRedirect();

        $participant->refresh();
        $this->assertNull($participant->blocked_at);
        $this->assertNull($participant->blocked_reason);
    }

    public function test_admin_cannot_delete_the_last_active_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)
            ->delete("/admin/users/{$admin->id}")
            ->assertRedirect();

        $this->assertFalse($admin->fresh()->trashed());
    }

    public function test_user_and_game_soft_delete_can_be_restored(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $organizer = User::factory()->create(['role' => 'organizer', 'status' => 'active']);
        $game = Game::create([
            'name' => 'Jogo para lixeira',
            'owner_id' => $organizer->id,
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/games/{$game->id}")
            ->assertRedirect();

        $this->assertSoftDeleted($game);

        $this->actingAs($admin)
            ->post("/admin/games/{$game->id}/restore")
            ->assertRedirect();

        $this->assertFalse($game->fresh()->trashed());

        $this->actingAs($admin)
            ->delete("/admin/users/{$organizer->id}")
            ->assertRedirect();

        $this->assertSoftDeleted($organizer);

        $this->actingAs($admin)
            ->post("/admin/users/{$organizer->id}/restore")
            ->assertRedirect();

        $this->assertFalse($organizer->fresh()->trashed());
    }

    public function test_admin_can_create_user_with_organizer_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)
            ->get('/admin/users/create')
            ->assertOk();

        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'Maria Organizer',
                'email' => 'maria@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'organizer',
                'status' => 'active',
            ])
            ->assertRedirect();

        $user = User::where('email', 'maria@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('organizer', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertTrue($user->isOrganizer());
    }

    public function test_admin_can_create_user_with_admin_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'João Admin',
                'email' => 'joao@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'admin',
                'status' => 'active',
            ])
            ->assertRedirect();

        $user = User::where('email', 'joao@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('admin', $user->role);
        $this->assertTrue($user->isAdmin());
    }

    public function test_non_admin_cannot_create_user(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer', 'status' => 'active']);

        $this->actingAs($organizer)
            ->post('/admin/users', [
                'name' => 'Intruso',
                'email' => 'intruso@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'admin',
                'status' => 'active',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_change_user_role_from_organizer_to_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $organizer = User::factory()->create(['role' => 'organizer', 'status' => 'active']);

        $this->actingAs($admin)
            ->post("/admin/users/{$organizer->id}/role", ['role' => 'admin'])
            ->assertRedirect();

        $organizer->refresh();
        $this->assertSame('admin', $organizer->role);
        $this->assertTrue($organizer->isAdmin());
    }

    public function test_admin_cannot_remove_last_admin_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)
            ->post("/admin/users/{$admin->id}/role", ['role' => 'participant'])
            ->assertRedirect();

        $admin->refresh();
        $this->assertSame('admin', $admin->role);
    }

    public function test_quick_participation_generates_only_one_card_per_token(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer', 'status' => 'active']);
        $game = Game::create([
            'name' => 'Bingo rapido',
            'owner_id' => $organizer->id,
            'mode' => Game::MODE_ONLINE,
            'online_participation_type' => 'rapido',
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
        ]);

        $token = 'token-seguro-'.str_repeat('a', 32);

        $this->post("/bingo-rapido/{$game->id}/{$token}/generate", ['name' => 'Ana'])
            ->assertOk();

        $this->post("/bingo-rapido/{$game->id}/{$token}/generate", ['name' => 'Ana'])
            ->assertOk();

        $this->assertSame(1, GameParticipation::where('game_id', $game->id)
            ->count());
        $this->assertSame(1, $game->cards()->count());
    }

    public function test_registered_participant_reuses_account_for_independent_bingos(): void
    {
        $participant = User::factory()->create(['role' => 'participant', 'status' => 'active']);

        $games = collect(['A', 'B'])->map(function (string $name) use ($participant) {
            return Game::create([
                'name' => 'Bingo '.$name,
                'owner_id' => $participant->id,
                'mode' => Game::MODE_ONLINE,
                'online_participation_type' => 'cadastro',
                'number_min' => 1,
                'number_max' => 75,
                'use_letters' => true,
                'card_format' => '75',
                'status' => Game::STATUS_SETUP,
            ]);
        });

        $this->actingAs($participant)
            ->post("/games/{$games[0]->id}/participate", ['name' => 'Joao'])
            ->assertRedirect();

        $this->actingAs($participant)
            ->post("/games/{$games[1]->id}/participate", ['name' => 'Joao'])
            ->assertRedirect();

        $this->assertSame(2, GameParticipation::where('user_id', $participant->id)->count());
        $this->assertSame(1, $games[0]->cards()->count());
        $this->assertSame(1, $games[1]->cards()->count());
    }
}
