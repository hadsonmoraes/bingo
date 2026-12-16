<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\CardPublicController;
use App\Http\Controllers\CardTemplateController;
use App\Http\Controllers\DrawController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\GameParticipationController;
use App\Http\Controllers\GameShareController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\PdfExportController;
use App\Http\Controllers\PrizeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicGameController;
use App\Http\Controllers\WinnerController;
use Illuminate\Support\Facades\Route;

Route::get('/manifest.webmanifest', fn () => response(
    file_get_contents(public_path('manifest.webmanifest')),
    200,
    ['Content-Type' => 'application/manifest+json'],
))->name('pwa.manifest');

Route::get('/sw.js', fn () => response(
    file_get_contents(public_path('sw.js')),
    200,
    ['Content-Type' => 'application/javascript'],
))->name('pwa.service-worker');

Route::get('/bingos', [PublicGameController::class, 'index'])->name('public.games.index');
Route::get('/bingos/{game:public_token}', [PublicGameController::class, 'show'])->name('public.games.show');

Route::get('/offline.html', fn () => response(
    file_get_contents(public_path('offline.html')),
    200,
    ['Content-Type' => 'text/html'],
))->name('pwa.offline');

Route::get('/icons/icon.svg', fn () => response(
    file_get_contents(public_path('icons/icon.svg')),
    200,
    ['Content-Type' => 'image/svg+xml'],
))->name('pwa.icon');

Route::scopeBindings()->group(function () {
    // Telas públicas — sem login (TV/projetor e destino do QR Code impresso)
    Route::get('/games/{game}/screen', [GameController::class, 'screen'])->name('games.screen');
    Route::get('/games/{game}/public-state', [GameController::class, 'publicState'])->name('games.public-state')->middleware('throttle:60,1');
    Route::get('/games/{game}/card/{code}', [CardPublicController::class, 'show'])->name('games.cards.public');
    Route::get('/games/{game}/card/{code}/state', [CardPublicController::class, 'state'])->name('games.cards.public.state')->middleware('throttle:60,1');
    // BUG-004: Rate limit adicionado (CSRF é validado via header X-CSRF-TOKEN no fetch)
    Route::post('/games/{game}/card/{code}/mark', [CardPublicController::class, 'toggleMark'])->name('games.cards.toggleMark')->middleware('throttle:60,1');

    // Painel — exige autenticação
    Route::middleware('auth')->group(function () {
        // Painel / histórico de partidas
        Route::get('/', [GameController::class, 'index'])->name('games.index');
        Route::get('/games/create', [GameController::class, 'create'])->name('games.create');
        Route::post('/games', [GameController::class, 'store'])->name('games.store');
        Route::get('/games/{game}/edit', [GameController::class, 'edit'])->name('games.edit');
        Route::put('/games/{game}', [GameController::class, 'update'])->name('games.update');
        Route::get('/games/{game}', [GameController::class, 'show'])->name('games.show');
        Route::get('/games/{game}/report', [GameController::class, 'report'])->name('games.report');
        Route::get('/games/{game}/report/export', [GameController::class, 'export'])->name('games.report.export');

        // Ciclo de vida da partida
        Route::post('/games/{game}/start', [GameController::class, 'start'])->name('games.start');
        Route::post('/games/{game}/pause', [GameController::class, 'pause'])->name('games.pause');
        Route::post('/games/{game}/resume', [GameController::class, 'resume'])->name('games.resume');
        Route::post('/games/{game}/finish', [GameController::class, 'finish'])->name('games.finish');

        // Estado da partida (polling) — rate limited para evitar abuso
        Route::get('/games/{game}/state', [GameController::class, 'state'])->name('games.state')->middleware('throttle:60,1');
        Route::post('/games/{game}/na-boa-threshold', [GameController::class, 'threshold'])->name('games.threshold');

        // Tela do operador (registro manual das pedras do globo físico)
        Route::get('/games/{game}/draw', [GameController::class, 'draw'])->name('games.draw');
        Route::get('/games/{game}/online', [GameController::class, 'online'])->name('games.online');
        Route::post('/games/{game}/draws', [DrawController::class, 'store'])->name('draws.store');
        Route::post('/games/{game}/online/draw', [DrawController::class, 'automatic'])->name('draws.online');
        Route::post('/games/{game}/draws/undo', [DrawController::class, 'undo'])->name('draws.undo');

        // Prêmios
        Route::get('/games/{game}/prizes', [PrizeController::class, 'index'])->name('games.prizes.index');
        Route::post('/games/{game}/prizes', [PrizeController::class, 'store'])->name('games.prizes.store');
        Route::post('/games/{game}/prizes/advance', [PrizeController::class, 'advance'])->name('games.prizes.advance');
        Route::get('/games/{game}/prizes/{prize}/edit', [PrizeController::class, 'edit'])->name('games.prizes.edit');
        Route::put('/games/{game}/prizes/{prize}', [PrizeController::class, 'update'])->name('games.prizes.update');
        Route::delete('/games/{game}/prizes/{prize}', [PrizeController::class, 'destroy'])->name('games.prizes.destroy');

        // Cartelas
        Route::get('/games/{game}/cards', [CardController::class, 'index'])->name('games.cards.index');
        Route::post('/games/{game}/cards/generate', [CardController::class, 'generate'])->name('games.cards.generate');
        Route::get('/games/{game}/cards/generation-status', [CardController::class, 'generationStatus'])->name('games.cards.generation-status');
        Route::post('/games/{game}/cards/{card}/buyer', [CardController::class, 'storeBuyer'])->name('games.cards.buyer');
        Route::post('/games/{game}/cards/check', [CardController::class, 'check'])->name('games.cards.check');
        Route::get('/games/{game}/check', [CardController::class, 'checkPage'])->name('games.check');
        Route::post('/games/{game}/cards/{card}/cancel', [CardController::class, 'cancel'])->name('games.cards.cancel');
        Route::get('/games/{game}/cards/print', [CardController::class, 'print'])->name('games.cards.print');
        Route::get('/games/{game}/cards/pdf', [CardController::class, 'pdf'])->name('games.cards.pdf');

        // Exportações de PDF em fila (lotes grandes de cartelas)
        Route::get('/games/{game}/pdf-exports', [PdfExportController::class, 'index'])->name('games.pdf-exports.index');
        Route::get('/games/{game}/pdf-exports/{pdfExport}/download', [PdfExportController::class, 'download'])->name('games.pdf-exports.download');
        Route::delete('/games/{game}/pdf-exports/{pdfExport}', [PdfExportController::class, 'destroy'])->name('games.pdf-exports.destroy');

        // Compartilhamento de jogos
        Route::get('/games/{game}/shares', [GameShareController::class, 'index'])->name('games.shares.index');
        Route::post('/games/{game}/shares', [GameShareController::class, 'store'])->name('games.shares.store');
        Route::put('/games/{game}/shares/{share}', [GameShareController::class, 'update'])->name('games.shares.update');
        Route::delete('/games/{game}/shares/{share}', [GameShareController::class, 'revoke'])->name('games.shares.revoke');
        Route::post('/games/{game}/shares/{share}/accept', [GameShareController::class, 'accept'])->name('games.shares.accept');

        // Arte para edição externa ("Baixar arte para editar")
        Route::get('/games/{game}/cards/art', [CardController::class, 'artSvg'])->name('games.cards.art');
        Route::get('/games/{game}/cards/art/model', [CardController::class, 'artModelBase'])->name('games.cards.art-model');

        // Modelos de arte personalizada ("Importar arte personalizada")
        Route::get('/games/{game}/card-templates', [CardTemplateController::class, 'index'])->name('games.templates.index');
        Route::post('/games/{game}/card-templates', [CardTemplateController::class, 'store'])->name('games.templates.store');
        Route::get('/games/{game}/card-templates/{cardTemplate}/edit', [CardTemplateController::class, 'edit'])->name('games.templates.edit');
        Route::put('/games/{game}/card-templates/{cardTemplate}', [CardTemplateController::class, 'update'])->name('games.templates.update');
        Route::post('/games/{game}/card-templates/{cardTemplate}/duplicate', [CardTemplateController::class, 'duplicate'])->name('games.templates.duplicate');
        Route::post('/games/{game}/card-templates/{cardTemplate}/default', [CardTemplateController::class, 'setDefault'])->name('games.templates.default');
        Route::delete('/games/{game}/card-templates/{cardTemplate}', [CardTemplateController::class, 'destroy'])->name('games.templates.destroy');

        // Validação de ganhador
        Route::post('/games/{game}/winners/validate', [WinnerController::class, 'validate'])->name('winners.validate');
        Route::post('/games/{game}/winners/{winner}/undo', [WinnerController::class, 'undo'])->name('winners.undo');

        // Perfil do usuário logado (nome, e-mail e senha)
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });
});

// Rotas administrativas — apenas administradores
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');

    // Usuários
    Route::get('/users', [AdminController::class, 'users'])->name('users.index');
    Route::get('/users/create', [AdminController::class, 'createUser'])->name('users.create');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::get('/users/{user}', [AdminController::class, 'showUser'])->name('users.show');
    Route::post('/users/{user}/role', [AdminController::class, 'updateUserRole'])->name('users.role');
    Route::post('/users/{user}/block', [AdminController::class, 'blockUser'])->name('users.block');
    Route::post('/users/{user}/unblock', [AdminController::class, 'unblockUser'])->name('users.unblock');
    Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.delete');
    Route::post('/users/{user}/restore', [AdminController::class, 'restoreUser'])->name('users.restore');

    // Jogos
    Route::get('/games', [AdminController::class, 'games'])->name('games.index');
    Route::delete('/games/{game}', [AdminController::class, 'deleteGame'])->name('games.delete');
    Route::post('/games/{game}/restore', [AdminController::class, 'restoreGame'])->name('games.restore');

    // Lixeira
    Route::get('/trash', [AdminController::class, 'trash'])->name('trash.index');
    Route::post('/trash/{type}/{id}/restore', [AdminController::class, 'restoreFromTrash'])->name('trash.restore');
    Route::delete('/trash/{type}/{id}', [AdminController::class, 'forceDeleteFromTrash'])->name('trash.force-delete');

    // Configuração da vitrine pública
    Route::get('/settings/gallery', [AdminController::class, 'gallerySettings'])->name('settings.gallery');
    Route::post('/settings/gallery', [AdminController::class, 'updateGallerySettings'])->name('settings.gallery.update');
});

// BUG-013: Participação online com scopeBindings para validar relacionamento game/participation
Route::scopeBindings()->middleware('auth')->group(function () {
    // Organizador gerencia participantes
    Route::get('/games/{game}/participants', [GameParticipationController::class, 'index'])->name('games.participants.index');
    Route::delete('/games/{game}/participants/{participation}', [GameParticipationController::class, 'destroy'])->name('games.participants.destroy');

    // MELHORIA-002: Aprovar/rejeitar participações
    Route::post('/games/{game}/participants/{participation}/approve', [GameParticipationController::class, 'approve'])->name('games.participants.approve');
    Route::post('/games/{game}/participants/{participation}/reject', [GameParticipationController::class, 'reject'])->name('games.participants.reject');

    // MELHORIA-003: Fechar/reabrir inscrições
    Route::post('/games/{game}/registration/close', [GameParticipationController::class, 'closeRegistration'])->name('games.registration.close');
    Route::post('/games/{game}/registration/open', [GameParticipationController::class, 'openRegistration'])->name('games.registration.open');

    // Participante gera cartela (Bingo com Cadastro)
    Route::post('/games/{game}/participate', [GameParticipationController::class, 'participate'])->name('games.participate');

    // Área do participante
    Route::get('/meus-bingos', [ParticipantController::class, 'index'])->name('participant.index');
    Route::get('/meus-bingos/{game}', [ParticipantController::class, 'show'])->name('participant.show');
});

// Bingo Rápido — sem autenticação (BUG-004: rate limit adicionado)
Route::prefix('bingo-rapido')->name('bingo-rapido.')->middleware('throttle:60,1')->group(function () {
    Route::get('/{game}/{token}', [GameParticipationController::class, 'showQuick'])->name('show');
    Route::post('/{game}/{token}/generate', [GameParticipationController::class, 'generateQuickCard'])->name('generate');
});

require __DIR__.'/auth.php';
