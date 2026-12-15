<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Game;
use App\Models\GameParticipation;
use App\Models\Prize;
use App\Models\User;
use App\Services\CardGenerator;
use App\Services\LegacyCardRepair;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyCardRepairTest extends TestCase
{
    use RefreshDatabase;

    private Game $game;

    protected function setUp(): void
    {
        parent::setUp();

        $this->game = Game::create([
            'name' => 'Jogo legado',
            'owner_id' => User::factory()->create()->id,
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

    public function test_dry_run_reports_legacy_cards_without_changing_data(): void
    {
        $this->createLegacyCards();
        $this->artisan('bingo:repair-legacy-cards')
            ->expectsOutputToContain('DRY RUN')
            ->assertSuccessful();

        $this->assertSame(2, Card::count());
        $this->assertSame(0, $this->game->cards()->first()->blocks()->count());
        $this->assertNull($this->game->cards()->first()->prize_snapshot);
    }

    public function test_repair_restores_blocks_and_reissues_invalid_cards_without_deleting_history(): void
    {
        [$validCard, $invalidCard, $participation] = $this->createLegacyCards();
        $accessToken = $invalidCard->access_token;

        $summary = app(LegacyCardRepair::class)->repair();

        $this->assertSame(1, $summary['repaired_in_place']);
        $this->assertSame(1, $summary['reissued']);
        $this->assertSame(3, Card::count());
        $this->assertCount(1, $validCard->fresh()->blocks);
        $this->assertNotEmpty($validCard->fresh()->prize_snapshot);

        $invalidCard->refresh();
        $replacement = $participation->fresh()->card;
        $this->assertSame(Card::STATUS_CANCELLED, $invalidCard->status);
        $this->assertNull($invalidCard->access_token);
        $this->assertNotSame($invalidCard->id, $replacement->id);
        $this->assertSame('C-0002', $replacement->code);
        $this->assertSame($accessToken, $replacement->access_token);
        $this->assertCount(1, $replacement->blocks);
        $this->assertNotEmpty($replacement->prize_snapshot);
    }

    /**
     * @return array{0: Card, 1: Card, 2: GameParticipation}
     */
    private function createLegacyCards(): array
    {
        $validGrid = app(CardGenerator::class)->generateGrid($this->game);
        $validCard = $this->game->cards()->create([
            'code' => 'C-0001',
            'grid' => $validGrid,
            'status' => Card::STATUS_AVAILABLE,
        ]);

        $invalidCard = $this->game->cards()->create([
            'code' => 'C-0000',
            'grid' => [[64, 24, 25, 4, 28], [6, 2, 17, 10, 68], [44, 49, null, 67, 8], [65, 34, 11, 48, 50], [18, 71, 60, 38, 30]],
            'status' => Card::STATUS_IN_PLAY,
            'access_token' => str_repeat('a', 64),
        ]);
        $participation = $this->game->participations()->create([
            'participant_name' => 'Participante legado',
            'participation_token' => str_repeat('b', 64),
            'participation_type' => 'rapido',
            'status' => 'active',
            'joined_at' => now(),
            'card_id' => $invalidCard->id,
        ]);

        return [$validCard, $invalidCard, $participation];
    }
}
