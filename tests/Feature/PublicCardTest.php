<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Game;
use App\Models\Prize;
use App\Services\CardGenerator;
use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCardTest extends TestCase
{
    use RefreshDatabase;

    private Game $game;

    private Card $card;

    private Prize $prize;

    protected function setUp(): void
    {
        parent::setUp();

        $this->signIn();

        $this->game = Game::create([
            'name' => 'Teste QR',
            'number_min' => 1,
            'number_max' => 75,
            'use_letters' => true,
            'card_format' => '75',
            'status' => Game::STATUS_SETUP,
        ]);

        $this->prize = $this->game->prizes()->create([
            'name' => 'Linha',
            'rule' => Prize::RULE_ONE_LINE,
            'sort_order' => 1,
        ]);

        $this->card = app(CardGenerator::class)->createCard($this->game);
        $this->card->update(['buyer_name' => 'Fulano da Silva']);
    }

    public function test_public_card_page_shows_card_numbers(): void
    {
        $number = $this->card->effectiveBlocks()->first()->grid[0][0];

        $this->get("/games/{$this->game->id}/card/{$this->card->code}")
            ->assertOk()
            ->assertSee('Teste QR')
            ->assertSee($this->card->code)
            ->assertSee((string) $number)
            // Dados pessoais do comprador nunca aparecem na página pública
            ->assertDontSee('Fulano da Silva');
    }

    public function test_public_card_page_404_for_unknown_code(): void
    {
        $this->get("/games/{$this->game->id}/card/C-9999")->assertNotFound();
    }

    public function test_state_endpoint_reports_drawn_numbers_and_block_missing(): void
    {
        $grid = $this->card->effectiveBlocks()->first()->grid;

        $this->post("/games/{$this->game->id}/start");

        foreach ($grid[0] as $number) {
            if ($number !== null) {
                $this->postJson("/games/{$this->game->id}/draws", ['number' => $number])->assertOk();
            }
        }

        $response = $this->getJson("/games/{$this->game->id}/card/{$this->card->code}/state")
            ->assertOk()
            ->assertJsonPath('drawn_count', count(array_filter($grid[0])))
            ->assertJsonPath('blocks.0.missing', 0)
            ->assertJsonPath('last.number', (int) $grid[0][4])
            ->assertJsonPath('current_prize.name', 'Linha');

        $this->assertStringNotContainsString('Fulano da Silva', $response->getContent());
    }

    public function test_card_number_can_be_marked_and_cleared_through_public_access_token(): void
    {
        $block = $this->card->effectiveBlocks()->first();
        $number = collect($block->grid)->flatten()->filter()->first();
        $token = $this->card->getAccessToken();

        $this->postJson("/games/{$this->game->id}/card/{$token}/mark", [
            'block_position' => $block->position,
            'number' => $number,
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'marked' => true,
            ]);

        $this->getJson("/games/{$this->game->id}/card/{$token}/state")
            ->assertOk()
            ->assertJsonFragment(['marked' => [(int) $number]]);

        $this->postJson("/games/{$this->game->id}/card/{$token}/mark", [
            'block_position' => $block->position,
            'number' => $number,
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'marked' => false,
            ]);
    }

    public function test_card_rejects_number_outside_selected_block(): void
    {
        $block = $this->card->effectiveBlocks()->first();
        $token = $this->card->getAccessToken();

        $this->postJson("/games/{$this->game->id}/card/{$token}/mark", [
            'block_position' => $block->position,
            'number' => 999,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Este número não pertence ao bloco selecionado.');
    }

    public function test_winner_validation_accepts_the_full_qr_url_as_card_code(): void
    {
        $grid = $this->card->effectiveBlocks()->first()->grid;

        $this->post("/games/{$this->game->id}/start");

        foreach ($grid[0] as $number) {
            if ($number !== null) {
                $this->postJson("/games/{$this->game->id}/draws", ['number' => $number])->assertOk();
            }
        }

        $qrUrl = url('/games/'.$this->game->id.'/card/'.$this->card->code);

        $this->postJson("/games/{$this->game->id}/winners/validate", [
            'card_code' => $qrUrl,
            'prize_id' => $this->prize->id,
        ])
            ->assertOk()
            ->assertJsonPath('winner.card_code', $this->card->code)
            ->assertJsonPath('winner.name', 'Fulano da Silva');

        $this->assertDatabaseHas('winners', ['card_id' => $this->card->id, 'prize_id' => $this->prize->id]);
    }

    public function test_print_preview_includes_qr_code_by_default_and_can_be_disabled(): void
    {
        $this->get("/games/{$this->game->id}/cards/print")
            ->assertOk()
            ->assertSee('QR Code para acompanhar a cartela')
            ->assertSee('data:image/png;base64');

        // Com o QR desligado, apenas o QR some — o código de barras do
        // canhoto continua impresso (identificação da cartela no caixa).
        $this->get("/games/{$this->game->id}/cards/print?qr=0")
            ->assertOk()
            ->assertDontSee('QR Code para acompanhar a cartela')
            ->assertDontSee('<img class="card-header__qr"', false)
            ->assertSee('Código de barras da cartela')
            ->assertSee('data:image/png;base64');
    }

    public function test_event_data_update_persists_stub_code_type(): void
    {
        $this->put("/games/{$this->game->id}", [
            'name' => 'Teste QR',
            'mode' => Game::MODE_IN_PERSON,
            'stub_code_type' => 'qrcode',
        ])->assertRedirect();

        $this->assertSame('qrcode', $this->game->refresh()->stub_code_type);
    }

    public function test_stub_prints_barcode_by_default_and_qrcode_when_selected(): void
    {
        // Padrão: código de barras no canhoto (leitor de caixa).
        $this->get("/games/{$this->game->id}/cards/print")
            ->assertOk()
            ->assertSee('Código de barras da cartela')
            ->assertDontSee('QR Code da cartela');

        // Dados do evento: QR Code no canhoto — imprime mesmo com o QR
        // do cabeçalho desligado, pois valida a venda por celular.
        $this->game->update(['stub_code_type' => 'qrcode']);

        $this->get("/games/{$this->game->id}/cards/print?qr=0")
            ->assertOk()
            ->assertSee('QR Code da cartela')
            ->assertDontSee('Código de barras da cartela')
            ->assertDontSee('QR Code para acompanhar a cartela');

        // O QR do canhoto codifica apenas o número da cartela (validação
        // de venda), diferente do QR do cabeçalho (URL de acompanhamento).
        $stubQr = app(QrCodeService::class)->dataUri($this->card->code);
        $headerQr = app(QrCodeService::class)->dataUri(
            app(QrCodeService::class)->cardUrl($this->game, $this->card),
        );

        $html = $this->get("/games/{$this->game->id}/cards/print")->getContent();

        $this->assertStringContainsString($stubQr, $html);
        $this->assertStringContainsString($headerQr, $html);
        $this->assertNotSame($stubQr, $headerQr);

        // Somente o número da cartela: nenhum código legível por máquina.
        $this->game->update(['stub_code_type' => 'none']);

        $this->get("/games/{$this->game->id}/cards/print?qr=0")
            ->assertOk()
            ->assertSee('Número da cartela')
            ->assertDontSee('Código de barras da cartela')
            ->assertDontSee('QR Code da cartela')
            ->assertDontSee('QR Code para acompanhar a cartela');
    }

    public function test_art_svg_stub_matches_the_selected_code_type(): void
    {
        // Padrão: barras Code128 em vetorial no canhoto da arte.
        $svg = $this->get("/games/{$this->game->id}/cards/art?card={$this->card->code}")->streamedContent();
        $this->assertSame(28, substr_count($svg, 'height="4" fill="#0f172a"'));

        $this->game->update(['stub_code_type' => 'qrcode']);

        // QR: grade de módulos quadrados no lugar das barras, codificando
        // apenas o número da cartela (validação de venda).
        $svg = $this->get("/games/{$this->game->id}/cards/art?card={$this->card->code}")->streamedContent();
        $this->assertSame(0, substr_count($svg, 'height="4" fill="#0f172a"'));
        $this->assertGreaterThan(100, substr_count($svg, 'fill="#0f172a"'));

        $matrix = app(QrCodeService::class)->matrix($this->card->code);
        $dark = 0;
        foreach ($matrix as $row) {
            foreach ($row as $module) {
                $dark += $module ? 1 : 0;
            }
        }
        $moduleSize = 16 / (count($matrix) + 8);
        $this->assertSame($dark, substr_count($svg, 'height="'.$moduleSize.'"'));

        // Somente o número: sem barras e sem grade, apenas o código em texto.
        $this->game->update(['stub_code_type' => 'none']);

        $svg = $this->get("/games/{$this->game->id}/cards/art?card={$this->card->code}")->streamedContent();
        $this->assertSame(0, substr_count($svg, 'height="4" fill="#0f172a"'));
        $this->assertStringContainsString('font-size="6" font-weight="bold" letter-spacing="1"', $svg);
    }
}
