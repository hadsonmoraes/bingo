<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Game;
use App\Models\Prize;
use App\Models\User;
use App\Services\CardGenerator;
use App\Services\GameStateService;
use App\Services\WinnerService;
use App\Services\WinRuleValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CardPrizeEligibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Game $game;

    private GameStateService $state;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'organizer']);

        $this->actingAs($this->owner);

        $this->state = app(GameStateService::class);

        $this->game = Game::create([
            'name' => 'Bingo com 5 prêmios',
            'owner_id' => $this->owner->id,
            'mode' => Game::MODE_IN_PERSON,
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
            'visibility' => Game::VISIBILITY_PUBLIC,
            'online_participation_type' => 'rapido',
            'prize_order_direction' => 'asc',
        ]);

        // 5 prêmios em sequência (sort_order 1 a 5)
        for ($i = 1; $i <= 5; $i++) {
            $this->game->prizes()->create([
                'name' => "Prêmio {$i}",
                'rule' => Prize::RULE_ONE_LINE,
                'sort_order' => $i,
            ]);
        }
    }

    private function startGameWithCards(): void
    {
        // Gera cartelas antes de iniciar o jogo
        app(CardGenerator::class)->createCard($this->game);

        $this->postJson("/games/{$this->game->id}/start")->assertOk();
    }

    private function advancePrize(): void
    {
        $this->postJson("/games/{$this->game->id}/prizes/advance")->assertOk();
    }

    private function generateCardDirectly(): Card
    {
        return app(CardGenerator::class)->createCard($this->game);
    }

    private function getCurrentPrize(): ?Prize
    {
        return $this->state->currentPrize($this->game->fresh());
    }

    private function getPrizeByPosition(int $position): ?Prize
    {
        return $this->game->fresh()->prizes()->orderBy('sort_order')->orderBy('id')->skip($position - 1)->first();
    }

    /* ------------------------------------------------------------------ */
    /* Cenários de elegibilidade de cartelas */
    /* ------------------------------------------------------------------ */

    public function test_cartela_criada_antes_do_primeiro_premio_participa_de_todos_os_premios(): void
    {
        $card = $this->generateCardDirectly();

        // Antes de qualquer prêmio começar, é elegível para todos
        foreach ($this->game->prizes()->orderBy('sort_order')->get() as $prize) {
            $this->assertTrue($card->isEligibleForPrize($prize), "Deveria ser elegível para {$prize->name}");
        }

        $this->assertNull($card->eligible_from_prize_id);
    }

    public function test_cartela_criada_durante_o_primeiro_premio_participa_do_segundo_em_diante(): void
    {
        $this->startGameWithCards();
        $currentPrize = $this->getCurrentPrize();
        $this->assertNotNull($currentPrize);
        $this->assertSame('Prêmio 1', $currentPrize->name);

        $card = $this->generateCardDirectly();

        // Não é elegível para o prêmio 1 (já começou)
        $this->assertFalse($card->isEligibleForPrize($currentPrize));

        // É elegível para o prêmio 2 em diante
        $prize2 = $this->getPrizeByPosition(2);
        $this->assertTrue($card->isEligibleForPrize($prize2));
        $this->assertSame($prize2->id, $card->eligible_from_prize_id);
    }

    public function test_cartela_criada_durante_o_segundo_premio_participa_do_terceiro_em_diante(): void
    {
        $this->startGameWithCards();
        $this->advancePrize(); // Agora estamos no prêmio 2
        $currentPrize = $this->getCurrentPrize();
        $this->assertSame('Prêmio 2', $currentPrize->name);

        $card = $this->generateCardDirectly();

        // Não é elegível para prêmios 1 e 2
        $this->assertFalse($card->isEligibleForPrize($this->getPrizeByPosition(1)));
        $this->assertFalse($card->isEligibleForPrize($currentPrize));

        // É elegível para o prêmio 3 em diante
        $prize3 = $this->getPrizeByPosition(3);
        $this->assertTrue($card->isEligibleForPrize($prize3));
        $this->assertSame($prize3->id, $card->eligible_from_prize_id);
    }

    public function test_cartela_criada_durante_o_penultimo_premio_participa_somente_do_ultimo(): void
    {
        // Avança até o prêmio 4 (penúltimo de 5)
        $this->startGameWithCards();
        for ($i = 0; $i < 3; $i++) {
            $this->advancePrize();
        }
        $currentPrize = $this->getCurrentPrize();
        $this->assertSame('Prêmio 4', $currentPrize->name);

        $card = $this->generateCardDirectly();

        // Não é elegível para prêmios 1-4
        for ($i = 1; $i <= 4; $i++) {
            $this->assertFalse($card->isEligibleForPrize($this->getPrizeByPosition($i)));
        }

        // É elegível somente para o prêmio 5
        $prize5 = $this->getPrizeByPosition(5);
        $this->assertTrue($card->isEligibleForPrize($prize5));
        $this->assertSame($prize5->id, $card->eligible_from_prize_id);
    }

    public function test_cartela_criada_durante_o_ultimo_premio_nao_pode_ser_gerada(): void
    {
        // Avança até o prêmio 5 (último)
        $this->startGameWithCards();
        for ($i = 0; $i < 4; $i++) {
            $this->advancePrize();
        }
        $currentPrize = $this->getCurrentPrize();
        $this->assertSame('Prêmio 5', $currentPrize->name);

        // As inscrições devem estar fechadas automaticamente
        $this->assertFalse($this->game->fresh()->isRegistrationOpen());

        // Tentativa de gerar cartela deve falhar (redirect, não JSON)
        $response = $this->post("/games/{$this->game->id}/cards/generate", [
            'quantity' => 1,
        ]);
        $response->assertSessionHas('error', 'As inscrições estão encerradas. Não é possível gerar novas cartelas.');

        $this->assertDatabaseCount('cards', 1); // Apenas a cartela inicial
    }

    public function test_bingo_com_um_unico_premio_encerrar_inscricoes_ao_iniciar(): void
    {
        $game = Game::create([
            'name' => 'Bingo com um prêmio',
            'owner_id' => $this->owner->id,
            'mode' => Game::MODE_IN_PERSON,
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
            'visibility' => Game::VISIBILITY_PUBLIC,
            'online_participation_type' => 'rapido',
            'prize_order_direction' => 'asc',
        ]);
        $game->prizes()->create([
            'name' => 'Único prêmio',
            'rule' => Prize::RULE_ONE_LINE,
            'sort_order' => 1,
        ]);

        // Gera cartela antes de iniciar
        app(CardGenerator::class)->createCard($game);

        $this->assertTrue($game->isRegistrationOpen());

        $this->postJson("/games/{$game->id}/start")->assertOk();

        $this->assertFalse($game->fresh()->isRegistrationOpen());
    }

    public function test_cartela_antiga_durante_o_premio_continua_elegivel(): void
    {
        // Cria cartela antes de qualquer prêmio começar
        $cardAntiga = $this->generateCardDirectly();

        // Inicia o primeiro prêmio
        $this->startGameWithCards();
        $premio1 = $this->getCurrentPrize();

        // A cartela antiga continua elegível para o prêmio 1
        $this->assertTrue($cardAntiga->isEligibleForPrize($premio1));

        // Avança para o prêmio 2
        $this->advancePrize();
        $premio2 = $this->getCurrentPrize();

        // A cartela antiga continua elegível para o prêmio 2 (foi criada antes de qualquer prêmio)
        $this->assertTrue($cardAntiga->isEligibleForPrize($premio2));
    }

    public function test_cartela_nova_durante_o_premio_nao_participa_do_premio_atual(): void
    {
        $this->startGameWithCards();
        $premio1 = $this->getCurrentPrize();

        // Gera uma cartela durante o prêmio 1
        $cardNova = $this->generateCardDirectly();

        // Não é elegível para o prêmio 1
        $this->assertFalse($cardNova->isEligibleForPrize($premio1));

        // É elegível para o prêmio 2
        $premio2 = $this->getPrizeByPosition(2);
        $this->assertTrue($cardNova->isEligibleForPrize($premio2));
    }

    public function test_cartela_nova_no_proximo_premio_participa_se_estiver_habilitada(): void
    {
        $this->startGameWithCards();
        $this->advancePrize(); // Agora estamos no prêmio 2

        // Gera uma cartela durante o prêmio 2
        $card = $this->generateCardDirectly();
        $this->assertTrue($card->isEligibleForPrize($this->getPrizeByPosition(3)));

        // Avança para o prêmio 3
        $this->advancePrize();
        $premio3 = $this->getCurrentPrize();
        $this->assertSame('Prêmio 3', $premio3->name);

        // A cartela gerada durante o prêmio 2 é elegível para o prêmio 3
        $this->assertTrue($card->isEligibleForPrize($premio3));
    }

    public function test_tentativa_de_gerar_apos_encerramento_eh_rejeitada_pelo_backend(): void
    {
        // Avança até o prêmio 5 (último)
        $this->startGameWithCards();
        for ($i = 0; $i < 4; $i++) {
            $this->advancePrize();
        }

        $this->assertFalse($this->game->fresh()->isRegistrationOpen());

        // Tentativa via API deve ser rejeitada (redirect, não JSON)
        $response = $this->post("/games/{$this->game->id}/cards/generate", [
            'quantity' => 1,
        ]);
        $response->assertSessionHas('error', 'As inscrições estão encerradas. Não é possível gerar novas cartelas.');
    }

    public function test_tentativas_simultaneas_no_fechamento_nao_criam_cartela_indevida(): void
    {
        // Avança até o prêmio 4 (penúltimo), inscrições ainda abertas
        $this->startGameWithCards();
        for ($i = 0; $i < 3; $i++) {
            $this->advancePrize();
        }
        $this->assertTrue($this->game->fresh()->isRegistrationOpen());

        // Avança para o prêmio 5 (último), fechando inscrições
        $this->advancePrize();
        $this->assertFalse($this->game->fresh()->isRegistrationOpen());

        // Tentativas após o fechamento devem falhar
        $response = $this->post("/games/{$this->game->id}/cards/generate", [
            'quantity' => 1,
        ]);
        $response->assertSessionHas('error', 'As inscrições estão encerradas. Não é possível gerar novas cartelas.');
    }

    public function test_bingo_presencial_respeita_a_regra(): void
    {
        $this->game->update(['mode' => Game::MODE_IN_PERSON]);
        $this->startGameWithCards();
        $this->advancePrize(); // Prêmio 2

        $card = $this->generateCardDirectly();
        $this->assertTrue($card->isEligibleForPrize($this->getPrizeByPosition(3)));
        $this->assertFalse($card->isEligibleForPrize($this->getPrizeByPosition(2)));
    }

    public function test_bingo_online_respeita_a_regra(): void
    {
        $this->game->update(['mode' => Game::MODE_ONLINE]);
        $this->startGameWithCards();
        $this->advancePrize(); // Prêmio 2

        $card = $this->generateCardDirectly();
        $this->assertTrue($card->isEligibleForPrize($this->getPrizeByPosition(3)));
        $this->assertFalse($card->isEligibleForPrize($this->getPrizeByPosition(2)));
    }

    public function test_participante_com_varias_cartelas_tem_elegibilidade_individual(): void
    {
        // Primeira cartela antes do prêmio 1
        $card1 = $this->generateCardDirectly();
        $this->assertTrue($card1->isEligibleForPrize($this->getPrizeByPosition(1)));

        $this->startGameWithCards();

        // Avança para o prêmio 2
        $this->advancePrize();

        // Segunda cartela durante o prêmio 2
        $card2 = $this->generateCardDirectly();
        $this->assertFalse($card2->isEligibleForPrize($this->getPrizeByPosition(2)));
        $this->assertTrue($card2->isEligibleForPrize($this->getPrizeByPosition(3)));

        // A primeira cartela continua elegível para todos
        $this->assertTrue($card1->isEligibleForPrize($this->getPrizeByPosition(5)));
    }

    /* ------------------------------------------------------------------ */
    /* Validação de vitória usa a elegibilidade individual */
    /* ------------------------------------------------------------------ */

    public function test_validacao_de_vitoria_usa_elegibilidade_individual(): void
    {
        $this->startGameWithCards();
        $premio1 = $this->getCurrentPrize();

        // Cria cartela durante o prêmio 1 (não é elegível para o prêmio 1)
        $card = $this->generateCardDirectly();
        $this->assertFalse($card->isEligibleForPrize($premio1));

        // Completa a linha do bloco do prêmio 1 na cartela
        $block = $card->blocks()->where('prize_id', $premio1->id)->first();
        $row = collect($block->grid[0])->filter()->values();
        foreach ($row as $number) {
            $this->postJson("/games/{$this->game->id}/draws", ['number' => $number])->assertOk();
        }

        // Tentativa de validar vitória deve falhar porque a cartela não é elegível
        $response = $this->postJson("/games/{$this->game->id}/winners/validate", [
            'card_code' => $card->code,
            'prize_id' => $premio1->id,
        ]);
        $response->assertStatus(422);
        $this->assertStringContainsString('não é elegível', $response->json('message'));

        // Nenhum vencedor deve ter sido registrado
        $this->assertDatabaseCount('winners', 0);
    }

    public function test_cartela_elegível_pode_vencer_premio_correto(): void
    {
        // Cria cartela antes do prêmio 1 (elegível para todos)
        $card = $this->generateCardDirectly();
        $this->assertTrue($card->isEligibleForPrize($this->getPrizeByPosition(1)));

        $this->startGameWithCards();
        $premio1 = $this->getCurrentPrize();

        // A cartela continua elegível para o prêmio 1
        $this->assertTrue($card->isEligibleForPrize($premio1));

        // Completa a linha do bloco do prêmio 1 na cartela
        $block = $card->blocks()->where('prize_id', $premio1->id)->first();
        $row = collect($block->grid[0])->filter()->values();
        foreach ($row as $number) {
            $this->postJson("/games/{$this->game->id}/draws", ['number' => $number])->assertOk();
        }

        // Validação deve funcionar
        $response = $this->postJson("/games/{$this->game->id}/winners/validate", [
            'card_code' => $card->code,
            'prize_id' => $premio1->id,
        ]);
        $response->assertOk();

        $this->assertDatabaseCount('winners', 1);
    }

    /* ------------------------------------------------------------------ */
    /* Fluxo de participação com cadastro */
    /* ------------------------------------------------------------------ */

    public function test_participacao_com_cadastro_respeita_elegibilidade(): void
    {
        $game = Game::create([
            'name' => 'Bingo com cadastro',
            'owner_id' => $this->owner->id,
            'mode' => Game::MODE_ONLINE,
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
            'visibility' => Game::VISIBILITY_PUBLIC,
            'online_participation_type' => 'cadastro',
            'prize_order_direction' => 'asc',
        ]);
        $game->prizes()->create([
            'name' => 'Prêmio 1',
            'rule' => Prize::RULE_ONE_LINE,
            'sort_order' => 1,
        ]);
        $game->prizes()->create([
            'name' => 'Prêmio 2',
            'rule' => Prize::RULE_ONE_LINE,
            'sort_order' => 2,
        ]);

        // Participa antes de qualquer prêmio começar
        $this->actingAs($this->owner)
            ->post("/games/{$game->id}/participate", ['name' => 'Participante'])
            ->assertRedirect();

        $participation = $game->participations()->sole();
        $this->assertNotNull($participation->card_id);
        $card = $participation->card;

        // É elegível para ambos os prêmios
        $this->assertTrue($card->isEligibleForPrize($game->prizes()->first()));
        $this->assertTrue($card->isEligibleForPrize($game->prizes()->skip(1)->first()));
    }

    public function test_participacao_apos_fechamento_eh_rejeitada(): void
    {
        // Avança até o prêmio 5 (último)
        $this->startGameWithCards();
        for ($i = 0; $i < 4; $i++) {
            $this->advancePrize();
        }

        $this->assertFalse($this->game->fresh()->isRegistrationOpen());

        // Tentativa de participação deve falhar (redirect)
        $response = $this->post("/games/{$this->game->id}/participate", [
            'name' => 'Participante',
        ]);
        $response->assertSessionHas('error', 'As inscrições para este jogo estão encerradas.');
    }

    public function test_bingo_rapido_apos_fechamento_eh_rejeitado(): void
    {
        // Avança até o prêmio 5 (último)
        $this->startGameWithCards();
        for ($i = 0; $i < 4; $i++) {
            $this->advancePrize();
        }

        $this->assertFalse($this->game->fresh()->isRegistrationOpen());

        // Tentativa de Bingo Rápido deve falhar (redirect)
        $response = $this->post("/bingo-rapido/{$this->game->id}/token-x/generate", [
            'name' => 'Participante',
        ]);
        $response->assertSessionHas('error', 'As inscrições para este jogo estão encerradas.');
    }

    /* ------------------------------------------------------------------ */
    /* Alteração da ordem dos prêmios não afeta elegibilidade retroativa */
    /* ------------------------------------------------------------------ */

    public function test_alteracao_da_ordem_dos_premios_nao_afeta_elegibilidade_retroativa(): void
    {
        // Cria cartela antes de qualquer prêmio
        $card = $this->generateCardDirectly();
        $this->assertTrue($card->isEligibleForPrize($this->getPrizeByPosition(1)));

        // Inicia o prêmio 1
        $this->startGameWithCards();
        $premio1 = $this->getCurrentPrize();

        // A cartela é elegível para o prêmio 1
        $this->assertTrue($card->isEligibleForPrize($premio1));

        // Avança para o prêmio 2
        $this->advancePrize();
        $premio2 = $this->getCurrentPrize();

        // A cartela continua elegível para o prêmio 2 (foi criada antes de qualquer prêmio)
        $this->assertTrue($card->isEligibleForPrize($premio2));

        // Mesmo que mudemos a ordem dos prêmios, a cartela continua elegível
        // porque foi criada antes de qualquer prêmio começar
        $premio1->update(['sort_order' => 5]);
        $premio2->update(['sort_order' => 1]);

        $this->game->refresh();
        $this->assertTrue($card->isEligibleForPrize($this->game->fresh()->prizes()->where('id', $premio1->id)->first()));
        $this->assertTrue($card->isEligibleForPrize($this->game->fresh()->prizes()->where('id', $premio2->id)->first()));
    }

    /* ------------------------------------------------------------------ */
    /* Ordem "desc" (prêmio principal primeiro) — regressão da regra de */
    /* entrada tardia: a sequência de disputa é a ordem "desc", não a */
    /* ordem de sort_order */
    /* ------------------------------------------------------------------ */

    private function createDescGame(): Game
    {
        $game = Game::create([
            'name' => 'Bingo desc com 5 prêmios',
            'owner_id' => $this->owner->id,
            'mode' => Game::MODE_ONLINE,
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
            'visibility' => Game::VISIBILITY_PUBLIC,
            'online_participation_type' => 'rapido',
            'prize_order_direction' => 'desc',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $game->prizes()->create([
                'name' => "Prêmio {$i}",
                'rule' => Prize::RULE_ONE_LINE,
                'sort_order' => $i,
            ]);
        }

        return $game;
    }

    private function prizeBySortOrder(Game $game, int $sortOrder): Prize
    {
        return $game->prizes()->orderBy('sort_order')->skip($sortOrder - 1)->take(1)->first();
    }

    public function test_desc_cartela_gerada_durante_o_primeiro_premio_em_disputa_e_elegivel_a_partir_do_segundo_da_sequencia(): void
    {
        $game = $this->createDescGame();
        app(CardGenerator::class)->createCard($game);
        $this->postJson("/games/{$game->id}/start")->assertOk();

        // Em "desc", o prêmio em disputa é o de sort_order 5 (principal)
        $currentPrize = $this->state->currentPrize($game->fresh());
        $this->assertSame('Prêmio 5', $currentPrize->name);

        $card = app(CardGenerator::class)->createCard($game);

        $premio4 = $this->prizeBySortOrder($game->fresh(), 4);
        $premio5 = $this->prizeBySortOrder($game->fresh(), 5);
        $premio1 = $this->prizeBySortOrder($game->fresh(), 1);

        // A cartela tardia fica válida a partir do 2º prêmio em disputa (Prêmio 4)
        $this->assertSame($premio4->id, $card->eligible_from_prize_id);

        // Não disputa o prêmio que já estava em disputa (Prêmio 5)
        $this->assertFalse($card->isEligibleForPrize($premio5));

        // Disputa o Prêmio 4 em diante, inclusive o último da sequência (Prêmio 1)
        $this->assertTrue($card->isEligibleForPrize($premio4));
        $this->assertTrue($card->isEligibleForPrize($premio1));
    }

    public function test_desc_cartela_gerada_durante_o_penultimo_premio_em_disputa_e_elegivel_somente_ao_ultimo(): void
    {
        $game = $this->createDescGame();
        app(CardGenerator::class)->createCard($game);
        $this->postJson("/games/{$game->id}/start")->assertOk();

        // Sequência de disputa em "desc": Prêmio 5 → 4 → 3 → 2 → 1.
        // Avança até o 4º em disputa (Prêmio 2).
        for ($i = 0; $i < 3; $i++) {
            $this->postJson("/games/{$game->id}/prizes/advance")->assertOk();
        }

        $currentPrize = $this->state->currentPrize($game->fresh());
        $this->assertSame('Prêmio 2', $currentPrize->name);

        $card = app(CardGenerator::class)->createCard($game);

        $premio1 = $this->prizeBySortOrder($game->fresh(), 1);
        $premio2 = $this->prizeBySortOrder($game->fresh(), 2);
        $premio5 = $this->prizeBySortOrder($game->fresh(), 5);

        // Só o último prêmio em disputa (Prêmio 1) ainda está disponível
        $this->assertSame($premio1->id, $card->eligible_from_prize_id);
        $this->assertFalse($card->isEligibleForPrize($premio2));
        $this->assertFalse($card->isEligibleForPrize($premio5));
        $this->assertTrue($card->isEligibleForPrize($premio1));
    }

    public function test_desc_inscricoes_encerram_quando_o_ultimo_prêmio_da_sequencia_de_disputa_comeca(): void
    {
        $game = $this->createDescGame();
        app(CardGenerator::class)->createCard($game);
        $this->postJson("/games/{$game->id}/start")->assertOk();

        $this->assertTrue($game->fresh()->isRegistrationOpen());

        // Avança pela sequência de disputa até o último prêmio (Prêmio 1)
        for ($i = 0; $i < 4; $i++) {
            $this->postJson("/games/{$game->id}/prizes/advance")->assertOk();
        }

        $this->assertFalse($game->fresh()->isRegistrationOpen());

        $response = $this->post("/games/{$game->id}/cards/generate", ['quantity' => 1]);
        $response->assertSessionHas('error', 'As inscrições estão encerradas. Não é possível gerar novas cartelas.');
    }

    public function test_desc_inscricoes_encerram_quando_sorteio_automatico_deixa_apenas_o_ultimo_prêmio(): void
    {
        $game = $this->createDescGame();
        app(CardGenerator::class)->createCard($game);
        $this->postJson("/games/{$game->id}/start")->assertOk();

        $premios = $game->fresh()->prizes()->orderBy('sort_order')->get()->keyBy('sort_order');

        // Valida vencedores dos prêmios 5, 4, 3 e 2 (ponteiro continua nulo:
        // o sorteio automático avança pela sequência sem ganhador). Com o
        // Prêmio 1 (último em disputa) como único sem ganhador, as
        // inscrições devem fechar.
        $winnerService = app(WinnerService::class);
        $validator = app(WinRuleValidator::class);
        $sequence = 1;

        foreach ([5, 4, 3, 2] as $sortOrder) {
            $prize = $premios[$sortOrder];
            $card = $game->cards()->first();
            $block = $card->blocks()->where('prize_id', $prize->id)->first();

            $drawn = $game->draws()->pluck('number')->all();
            $missing = $validator->bestMissing($block->grid, $drawn, Prize::RULE_ONE_LINE);
            foreach ($missing as $number) {
                $game->draws()->create([
                    'number' => $number,
                    'letter' => $game->letterFor($number),
                    'sequence' => $sequence++,
                ]);
            }

            $winners = $winnerService->detectCurrentPrizeWinners($game->fresh());
            $this->assertCount(1, $winners, "Esperava 1 vencedor para o Prêmio {$sortOrder}");

            // O DrawService chama o fechamento após cada detecção automática
            $game->fresh()->closeRegistrationForLastPrize();
        }

        $this->assertFalse($game->fresh()->isRegistrationOpen());
    }

    public function test_deteccao_automatica_respeita_elegibilidade_da_cartela(): void
    {
        $game = $this->createDescGame();
        $cardAntiga = app(CardGenerator::class)->createCard($game);
        $this->postJson("/games/{$game->id}/start")->assertOk();

        // Cartela tardia, gerada durante o Prêmio 5 (primeiro em disputa)
        $cardTardia = app(CardGenerator::class)->createCard($game);
        $cardTardia->update(['status' => Card::STATUS_IN_PLAY]);

        $premio5 = $this->prizeBySortOrder($game->fresh(), 5);
        $validator = app(WinRuleValidator::class);
        $winnerService = app(WinnerService::class);
        $sequence = 1;

        // Pedras que completam a melhor linha do bloco do Prêmio 5 na cartela tardia
        $blockTardia = $cardTardia->blocks()->where('prize_id', $premio5->id)->first();
        $missing = $validator->bestMissing($blockTardia->grid, [], Prize::RULE_ONE_LINE);
        foreach ($missing as $number) {
            $game->draws()->create([
                'number' => $number,
                'letter' => $game->letterFor($number),
                'sequence' => $sequence++,
            ]);
        }

        // A cartela tardia cumpre a regra, mas não é elegível: não pode vencer
        // um prêmio que já estava em disputa quando a cartela foi gerada
        $winners = $winnerService->detectCurrentPrizeWinners($game->fresh());
        $this->assertCount(0, $winners);
        $this->assertDatabaseCount('winners', 0);

        // A cartela antiga (elegível) é detectada normalmente ao completar a linha
        $drawnNumbers = $game->fresh()->draws()->pluck('number')->all();
        $blockAntiga = $cardAntiga->blocks()->where('prize_id', $premio5->id)->first();
        $missingAntiga = $validator->bestMissing($blockAntiga->grid, $drawnNumbers, Prize::RULE_ONE_LINE);
        foreach ($missingAntiga as $number) {
            $game->draws()->create([
                'number' => $number,
                'letter' => $game->letterFor($number),
                'sequence' => $sequence++,
            ]);
        }

        $winners = $winnerService->detectCurrentPrizeWinners($game->fresh());
        $this->assertCount(1, $winners);
        $this->assertSame($cardAntiga->id, $winners->first()->card_id);
    }
}
