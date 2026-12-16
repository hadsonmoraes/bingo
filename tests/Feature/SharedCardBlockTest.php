<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Prize;
use App\Models\User;
use App\Services\CardGenerator;
use App\Services\GameStateService;
use App\Services\WinnerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedCardBlockTest extends TestCase
{
    use RefreshDatabase;

    private function createGame(int $prizesCount = 2, string $mode = Game::MODE_IN_PERSON): Game
    {
        $game = Game::create([
            'name' => 'Bloco compartilhado',
            'mode' => $mode,
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
        ]);

        $rules = [Prize::RULE_FULL_CARD, Prize::RULE_ONE_LINE, Prize::RULE_TWO_LINES, Prize::RULE_FOUR_CORNERS];
        for ($position = 1; $position <= $prizesCount; $position++) {
            $game->prizes()->create([
                'name' => "Prêmio {$position}",
                'rule' => $rules[$position - 1],
                'sort_order' => $position,
            ]);
        }

        return $game;
    }

    public function test_generation_accepts_one_block_shared_by_all_prizes(): void
    {
        $this->signIn();
        $game = $this->createGame(4);

        $this->post("/games/{$game->id}/cards/generate", [
            'quantity' => 1,
            'blocks_count' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $card = $game->cards()->sole();
        $block = $card->blocks()->sole();
        $this->assertSame($card->grid, $block->grid);
        $this->assertSame(
            $game->prizes()->pluck('id')->all(),
            $block->prizes()->orderBy('prizes.id')->pluck('prizes.id')->all(),
        );

        $this->get("/games/{$game->id}/cards/print?card={$card->code}")
            ->assertOk()
            ->assertSee('Todos os prêmios')
            ->assertSee('Bloco B1')
            ->assertDontSee('Bloco 4');
    }

    public function test_generation_still_accepts_multiple_shared_blocks(): void
    {
        $this->signIn();
        $game = $this->createGame(3);

        $this->post("/games/{$game->id}/cards/generate", [
            'quantity' => 1,
            'blocks_count' => 2,
        ])->assertSessionHasNoErrors();

        $blocks = $game->cards()->sole()->blocks;
        $this->assertCount(2, $blocks);
        foreach ($blocks as $block) {
            $this->assertSame(3, $block->prizes()->count());
        }
    }

    public function test_one_block_has_independent_results_for_different_prize_positions(): void
    {
        $this->signIn();
        $game = $this->createGame();
        $card = app(CardGenerator::class)->createCard($game, blocksCount: 1);
        $block = $card->blocks()->sole();
        $mainPrize = $game->prizes()->where('sort_order', 1)->sole();
        $linePrize = $game->prizes()->where('sort_order', 2)->sole();
        $this->post("/games/{$game->id}/start");

        $row = collect($block->grid[0])->filter()->values();
        foreach ($row as $number) {
            $this->postJson("/games/{$game->id}/draws", ['number' => $number])->assertOk();
        }
        $this->postJson("/games/{$game->id}/winners/validate", [
            'card_code' => $card->code,
            'prize_id' => $linePrize->id,
            'winner_name' => 'Ganhador da linha',
        ])->assertOk();

        $this->assertSame($mainPrize->id, app(GameStateService::class)->currentPrize($game->refresh())->id);

        $remaining = collect($block->grid)->flatten()->filter()->diff($row)->values();
        foreach ($remaining as $number) {
            $this->postJson("/games/{$game->id}/draws", ['number' => $number])->assertOk();
        }
        $this->postJson("/games/{$game->id}/winners/validate", [
            'card_code' => $card->code,
            'prize_id' => $mainPrize->id,
            'winner_name' => 'Ganhador da cartela cheia',
        ])->assertOk();

        $winners = $game->winners()->orderBy('id')->get();
        $this->assertCount(2, $winners);
        $this->assertSame([$linePrize->id, $mainPrize->id], $winners->pluck('prize_id')->all());
        $this->assertSame([$block->id, $block->id], $winners->pluck('card_block_id')->all());
    }

    public function test_legacy_single_grid_can_compete_for_a_later_prize(): void
    {
        $this->signIn();
        $game = $this->createGame();
        $card = app(CardGenerator::class)->createCard($game);
        $originalGrid = $card->grid;
        $card->blocks()->delete();
        $card->refresh();
        $linePrize = $game->prizes()->where('sort_order', 2)->sole();
        $this->post("/games/{$game->id}/start");

        foreach (collect($originalGrid[0])->filter()->values() as $number) {
            $this->postJson("/games/{$game->id}/draws", ['number' => $number])->assertOk();
        }
        $this->postJson("/games/{$game->id}/winners/validate", [
            'card_code' => $card->code,
            'prize_id' => $linePrize->id,
        ])->assertOk();

        $this->assertSame($originalGrid, $card->refresh()->grid);
        $this->assertDatabaseHas('winners', [
            'game_id' => $game->id,
            'prize_id' => $linePrize->id,
            'card_id' => $card->id,
            'card_block_id' => null,
        ]);
    }

    public function test_online_detection_awards_different_prizes_to_the_same_block(): void
    {
        $this->signIn();
        $game = $this->createGame(mode: Game::MODE_ONLINE);
        $game->update(['card_format' => 'custom', 'number_max' => 25, 'use_letters' => false]);
        $card = app(CardGenerator::class)->createCard($game, blocksCount: 1);
        $block = $card->blocks()->sole();
        $mainPrize = $game->prizes()->where('sort_order', 1)->sole();
        $linePrize = $game->prizes()->where('sort_order', 2)->sole();
        $winnerService = app(WinnerService::class);
        $this->post("/games/{$game->id}/start");

        foreach (collect($block->grid[0])->filter()->values() as $index => $number) {
            $game->draws()->create(['number' => $number, 'sequence' => $index + 1]);
        }
        $firstWinners = $winnerService->detectCurrentPrizeWinners($game);

        $this->assertCount(1, $firstWinners);
        $this->assertSame($linePrize->id, $firstWinners->first()->prize_id);
        $this->assertSame($mainPrize->id, app(GameStateService::class)->currentPrize($game->refresh())->id);

        $drawnCount = $game->draws()->count();
        $remaining = collect($block->grid)->flatten()->filter()->diff($game->draws()->pluck('number'))->values();
        foreach ($remaining as $index => $number) {
            $game->draws()->create(['number' => $number, 'sequence' => $drawnCount + $index + 1]);
        }
        $secondWinners = $winnerService->detectCurrentPrizeWinners($game->refresh());

        $this->assertCount(1, $secondWinners);
        $this->assertSame($mainPrize->id, $secondWinners->first()->prize_id);
        $this->assertSame(2, $game->winners()->where('card_block_id', $block->id)->count());
    }

    public function test_prizes_accept_explicit_positions_and_reject_duplicate_positions(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'organizer']));
        $game = $this->createGame(0);

        $this->post("/games/{$game->id}/prizes", [
            'name' => 'Segunda colocação',
            'rule' => Prize::RULE_ONE_LINE,
            'sort_order' => 2,
        ])->assertSessionHasNoErrors();
        $this->post("/games/{$game->id}/prizes", [
            'name' => 'Primeira colocação',
            'rule' => Prize::RULE_FULL_CARD,
            'sort_order' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            ['Primeira colocação', 'Segunda colocação'],
            $game->prizes()->pluck('name')->all(),
        );
        $this->assertSame('Segunda colocação', app(GameStateService::class)->currentPrize($game)->name);

        $this->from("/games/{$game->id}/prizes")
            ->post("/games/{$game->id}/prizes", [
                'name' => 'Posição duplicada',
                'rule' => Prize::RULE_ONE_LINE,
                'sort_order' => 1,
            ])->assertSessionHasErrors('sort_order');
        $this->assertSame(2, $game->prizes()->count());
    }
}
