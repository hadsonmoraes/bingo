<?php

namespace Tests\Feature;

use App\Models\CardTemplate;
use App\Models\Game;
use App\Models\Prize;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CardTemplateUploadTest extends TestCase
{
    use RefreshDatabase;

    private Game $game;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'organizer']));

        $this->game = Game::create([
            'name' => 'Jogo arte',
            'owner_id' => auth()->id(),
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

    public function test_safe_svg_can_be_imported_and_becomes_default(): void
    {
        $file = UploadedFile::fake()->createWithContent('arte.svg', $this->safeSvg());

        $this->post("/games/{$this->game->id}/card-templates", [
            'name' => 'Modelo seguro',
            'art' => $file,
        ])->assertRedirect();

        $template = $this->game->cardTemplates()->first();
        $this->assertNotNull($template);
        $this->assertTrue($template->is_default);
        $this->assertSame('image/svg+xml', $template->art_mime);
        $this->assertTrue(Storage::disk('public')->exists($template->art_path));
    }

    public function test_svg_with_script_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('malicioso.svg', '<svg><script>alert(1)</script></svg>');

        $this->post("/games/{$this->game->id}/card-templates", [
            'name' => 'Malicioso',
            'art' => $file,
        ])->assertSessionHas('error');

        $this->assertSame(0, $this->game->cardTemplates()->count());
    }

    public function test_png_and_pdf_uploads_are_accepted(): void
    {
        $png = UploadedFile::fake()->image('arte.png', 80, 80);
        $this->post("/games/{$this->game->id}/card-templates", ['name' => 'PNG', 'art' => $png])->assertRedirect();

        $pdf = UploadedFile::fake()->createWithContent('arte.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
        $this->post("/games/{$this->game->id}/card-templates", ['name' => 'PDF', 'art' => $pdf])->assertRedirect();

        $this->assertSame(2, $this->game->cardTemplates()->count());
    }

    public function test_duplicate_set_default_and_delete_work(): void
    {
        $first = $this->createTemplate('Primeiro');
        $second = $this->createTemplate('Segundo');

        $this->post("/games/{$this->game->id}/card-templates/{$second->id}/default");
        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);

        $this->post("/games/{$this->game->id}/card-templates/{$second->id}/duplicate");
        $this->assertSame(3, $this->game->cardTemplates()->count());

        $this->delete("/games/{$this->game->id}/card-templates/{$second->id}");
        $this->assertSame(2, $this->game->cardTemplates()->count());
        $this->assertTrue($this->game->cardTemplates()->where('id', '!=', $second->id)->first()->is_default);
    }

    public function test_game_logo_upload_is_stored(): void
    {
        $logo = UploadedFile::fake()->image('logo.png', 60, 60);

        $this->post('/games', [
            'name' => 'Jogo com logo',
            'mode' => Game::MODE_ONLINE,
            'online_participation_type' => 'rapido',
            'card_format' => '75',
            'number_min' => 1,
            'number_max' => 75,
            'visibility' => Game::VISIBILITY_PUBLIC,
            'logo' => $logo,
        ])->assertRedirect();

        $game = Game::where('name', 'Jogo com logo')->sole();
        $this->assertNotNull($game->logo_path);
        $this->assertTrue(Storage::disk('public')->exists($game->logo_path));
    }

    private function createTemplate(string $name): CardTemplate
    {
        $this->post("/games/{$this->game->id}/card-templates", [
            'name' => $name,
            'art' => UploadedFile::fake()->createWithContent('arte.svg', $this->safeSvg()),
        ])->assertRedirect();

        return $this->game->cardTemplates()->where('name', $name)->firstOrFail();
    }

    private function safeSvg(): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><rect width="100" height="100" fill="red"/></svg>';
    }
}
