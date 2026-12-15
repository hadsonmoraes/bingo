<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Game;
use App\Models\GameParticipation;
use App\Models\Prize;
use App\Models\User;
use App\Services\CardGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParticipationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createGame(User $owner, array $attributes = []): Game
    {
        $game = Game::create(array_merge([
            'name' => 'Bingo de teste',
            'owner_id' => $owner->id,
            'mode' => Game::MODE_ONLINE,
            'online_participation_type' => 'rapido',
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
            'visibility' => Game::VISIBILITY_PUBLIC,
        ], $attributes));

        $game->prizes()->create([
            'name' => 'Prêmio principal',
            'rule' => Prize::RULE_ONE_LINE,
            'sort_order' => 1,
        ]);

        return $game;
    }

    public function test_quick_participation_creates_valid_grid_blocks_snapshot_and_sequential_codes(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $game = $this->createGame($owner);

        $this->post("/bingo-rapido/{$game->id}/token-a/generate", ['name' => 'Participante A'])->assertOk();
        $this->post("/bingo-rapido/{$game->id}/token-b/generate", ['name' => 'Participante B'])->assertOk();

        $cards = $game->cards()->with('blocks')->orderBy('id')->get();
        $this->assertCount(2, $cards);
        $this->assertSame(['C-0001', 'C-0002'], $cards->pluck('code')->all());

        foreach ($cards as $card) {
            $this->assertNotEmpty($card->prize_snapshot);
            $this->assertCount(1, $card->blocks);
            $this->assertNull($card->grid[2][2]);

            foreach (range(0, 4) as $column) {
                $numbers = collect($card->grid)->pluck($column)->filter(fn ($number) => $number !== null);
                $this->assertCount($column === 2 ? 4 : 5, $numbers);
                $this->assertSame($numbers->count(), $numbers->unique()->count());
                $this->assertTrue($numbers->every(fn ($number) => $number >= 1 + $column * 15 && $number <= 15 + $column * 15));
            }
        }

        app(CardGenerator::class)->generateBatch($game, 2, 3, 1);
        $this->assertSame(['C-0003', 'C-0004'], $game->cards()->where('batch', 3)->orderBy('id')->pluck('code')->all());
    }

    public function test_cross_tenant_participation_removal_returns_404_without_changing_records(): void
    {
        $ownerA = User::factory()->create(['role' => 'organizer']);
        $ownerB = User::factory()->create(['role' => 'organizer']);
        $gameA = $this->createGame($ownerA);
        $gameB = $this->createGame($ownerB);

        $this->post("/bingo-rapido/{$gameB->id}/token-b/generate", ['name' => 'Participante B'])->assertOk();
        $participation = $gameB->participations()->sole();
        $card = $participation->card;

        $this->actingAs($ownerA)
            ->delete("/games/{$gameA->id}/participants/{$participation->id}")
            ->assertNotFound();

        $this->assertSame(GameParticipation::STATUS_ACTIVE, $participation->fresh()->status);
        $this->assertNotSame(Card::STATUS_CANCELLED, $card->fresh()->status);
    }

    public function test_finished_or_closed_game_does_not_accept_new_participations(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $finished = $this->createGame($owner, ['status' => Game::STATUS_FINISHED]);
        $closed = $this->createGame($owner, ['registration_closed' => true]);

        $this->post("/bingo-rapido/{$finished->id}/token/generate", ['name' => 'A'])
            ->assertSessionHas('error', 'Este jogo já foi encerrado.');
        $this->post("/bingo-rapido/{$closed->id}/token/generate", ['name' => 'B'])
            ->assertSessionHas('error', 'As inscrições para este jogo estão encerradas.');

        $this->assertSame(0, Card::count());

        $this->actingAs($owner)->post("/games/{$closed->id}/registration/open")->assertRedirect();
        $this->assertTrue($closed->fresh()->isRegistrationOpen());
        $this->actingAs($owner)->post("/games/{$closed->id}/registration/close")->assertRedirect();
        $this->assertFalse($closed->fresh()->isRegistrationOpen());
    }

    public function test_quick_participation_can_be_approved_or_rejected_before_card_generation(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $other = User::factory()->create(['role' => 'organizer']);
        $game = $this->createGame($owner, ['requires_approval' => true]);

        $this->post("/bingo-rapido/{$game->id}/token-a/generate", ['name' => 'Pendente A'])->assertOk()
            ->assertSee('Participação aguardando aprovação');
        $pending = $game->participations()->sole();
        $this->assertSame(GameParticipation::STATUS_PENDING, $pending->status);
        $this->assertNull($pending->card_id);

        $this->actingAs($other)->post("/games/{$game->id}/participants/{$pending->id}/approve")->assertForbidden();
        $this->actingAs($owner)->post("/games/{$game->id}/participants/{$pending->id}/approve")->assertRedirect();

        $approved = $pending->fresh();
        $this->assertSame(GameParticipation::STATUS_ACTIVE, $approved->status);
        $this->assertNotNull($approved->card_id);
        $this->assertCount(1, $approved->card->blocks);

        $this->post("/bingo-rapido/{$game->id}/token-b/generate", ['name' => 'Pendente B'])->assertOk();
        $rejected = $game->participations()->where('participant_name', 'Pendente B')->sole();
        $this->actingAs($owner)->post("/games/{$game->id}/participants/{$rejected->id}/reject")->assertRedirect();
        $this->assertSame(GameParticipation::STATUS_REJECTED, $rejected->fresh()->status);
        $this->assertNull($rejected->fresh()->card_id);
    }

    public function test_registered_participant_follows_approval_and_can_view_the_result(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $participant = User::factory()->create(['role' => 'participant']);
        $game = $this->createGame($owner, [
            'online_participation_type' => 'cadastro',
            'requires_approval' => true,
        ]);

        $this->actingAs($participant)
            ->post("/games/{$game->id}/participate", ['name' => 'Participante'])
            ->assertRedirect(route('participant.show', $game));

        $participation = $game->participations()->sole();
        $this->assertSame(GameParticipation::STATUS_PENDING, $participation->status);
        $this->actingAs($participant)->get(route('participant.show', $game))
            ->assertOk()
            ->assertSee('Participação aguardando aprovação');

        $this->actingAs($owner)->post("/games/{$game->id}/participants/{$participation->id}/approve")->assertRedirect();
        $this->actingAs($participant)->get(route('participant.show', $game))
            ->assertOk()
            ->assertSee($participation->fresh()->card->code);
    }

    public function test_admin_transfers_games_before_deleting_an_organizer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $organizer = User::factory()->create(['role' => 'organizer']);
        $game = $this->createGame($organizer);

        $this->actingAs($admin)->delete("/admin/users/{$organizer->id}")->assertRedirect();

        $this->assertSame($admin->id, $game->fresh()->owner_id);
        $this->assertSoftDeleted($organizer);
        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $admin->id,
            'action' => 'transfer_ownership',
            'subject_id' => $organizer->id,
        ]);
    }
}
