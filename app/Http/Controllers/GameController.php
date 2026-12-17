<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGameRequest;
use App\Http\Requests\UpdateGameRequest;
use App\Http\Requests\UpdateNaBoaThresholdRequest;
use App\Models\Card;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\GameShare;
use App\Services\GameStateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GameController extends Controller
{
    public function __construct(
        protected GameStateService $state,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();

        // Jogos próprios
        $ownGames = Game::where('owner_id', $user->id)
            ->withCount(['draws', 'cards', 'winners'])
            ->latest('id')
            ->get();

        // Jogos compartilhados comigo (ativos)
        $sharedGames = Game::whereHas('shares', function ($q) use ($user) {
            $q->where('user_id', $user->id)
                ->where('status', GameShare::STATUS_ACTIVE);
        })
            ->withCount(['draws', 'cards', 'winners'])
            ->latest('id')
            ->get();

        // Convites pendentes aguardando aceite do usuário logado
        $pendingInvites = GameShare::with(['game.owner'])
            ->where('user_id', $user->id)
            ->where('status', GameShare::STATUS_PENDING)
            ->latest('id')
            ->get();

        return view('games.index', [
            'ownGames' => $ownGames,
            'sharedGames' => $sharedGames,
            'pendingInvites' => $pendingInvites,
        ]);
    }

    public function create()
    {
        $this->authorize('create', Game::class);

        return view('games.create');
    }

    public function store(StoreGameRequest $request)
    {
        $this->authorize('create', Game::class);

        $validated = $request->validated();
        $validated['mode'] ??= Game::MODE_IN_PERSON;
        $validated['owner_id'] = $request->user()->id;
        $validated['requires_approval'] = $request->boolean('requires_approval');
        $format = $validated['card_format'];

        if ($format === '75') {
            $validated['number_min'] = 1;
            $validated['number_max'] = 75;
            $validated['use_letters'] = true;
        } else {
            $validated['use_letters'] = false;
            if ($validated['number_max'] - $validated['number_min'] + 1 < 25) {
                return back()->withErrors(['number_max' => 'O formato personalizado precisa de pelo menos 25 números possíveis.'])->withInput();
            }
        }

        if (isset($validated['letters_word'])) {
            $validated['letters_word'] = mb_strtoupper($validated['letters_word']);
        }

        $game = Game::create($validated + ['status' => Game::STATUS_SETUP]);
        if ($request->hasFile('logo')) {
            $game->update(['logo_path' => $request->file('logo')->store('logos', 'public')]);
        }

        return redirect()->route('games.show', $game)->with('success', 'Partida criada. Cadastre os prêmios e gere as cartelas.');
    }

    public function edit(Game $game)
    {
        $this->authorize('update', $game);

        return view('games.edit', ['game' => $game]);
    }

    public function update(UpdateGameRequest $request, Game $game)
    {
        $this->authorize('update', $game);

        $validated = $request->validated();

        // Impedir alteração do proprietário via requisição
        unset($validated['owner_id']);
        $validated['requires_approval'] = $request->boolean('requires_approval');

        if ($request->boolean('remove_logo')) {
            if ($game->logo_path) {
                Storage::disk('public')->delete($game->logo_path);
            }
            $validated['logo_path'] = null;
        } elseif ($request->hasFile('logo')) {
            if ($game->logo_path) {
                Storage::disk('public')->delete($game->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        if (isset($validated['letters_word'])) {
            $validated['letters_word'] = mb_strtoupper($validated['letters_word']);
        }

        $game->update($validated);

        return redirect()->route('games.show', $game)->with('success', 'Dados do evento atualizados.');
    }

    public function threshold(UpdateNaBoaThresholdRequest $request, Game $game)
    {
        $this->authorize('threshold', $game);

        $validated = $request->validated();

        $game->update(['na_boa_threshold' => $validated['threshold']]);

        Cache::forget("game.state.{$game->id}");

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Limite de proximidade atualizado.',
                'type' => 'success',
                'state' => $this->state->all($game),
            ]);
        }

        return back()->with('success', 'Limite de proximidade atualizado.');
    }

    public function show(Game $game)
    {
        $this->authorize('view', $game);

        $game->loadCount(['draws', 'cards', 'winners']);
        $prizes = $game->prizes()->with('winner.card')->orderBy('sort_order')->get();
        $winners = $game->winners()->with(['prize', 'card'])->get();

        // Prêmio efetivamente em disputa: usa o ponteiro manual quando
        // definido ou recua para o primeiro prêmio sem ganhador na sequência
        // de disputa (caso contrário o banner some logo após o início,
        // enquanto o ponteiro ainda está nulo).
        $currentPrize = $this->state->currentPrize($game);

        $sequence = $game->disputeSequence();
        $currentIndex = $currentPrize !== null
            ? $sequence->search(fn ($prize) => $prize->id === $currentPrize->id)
            : false;
        $nextEligiblePrize = $currentIndex !== false
            ? $sequence->slice($currentIndex + 1)->first()
            : null;

        return view('games.show', [
            'game' => $game,
            'prizes' => $prizes,
            'winners' => $winners,
            'currentPrize' => $currentPrize,
            'nextEligiblePrize' => $nextEligiblePrize,
        ]);
    }

    public function start(Request $request, Game $game)
    {
        $this->authorize('start', $game);

        if ($game->status !== Game::STATUS_SETUP) {
            return $this->jsonOrBack($request, $game, 'A partida já foi iniciada.', 'error');
        }

        // Validações: precisa ter prêmios e cartelas geradas
        $prizesCount = $game->prizes()->count();
        $cardsCount = $game->cards()->count();

        if ($prizesCount === 0) {
            return $this->jsonOrBack($request, $game, 'Não é possível iniciar a partida sem prêmios cadastrados. Cadastre pelo menos um prêmio antes de iniciar.', 'error');
        }

        if ($cardsCount === 0) {
            return $this->jsonOrBack($request, $game, 'Não é possível iniciar a partida sem cartelas geradas. Gere as cartelas antes de iniciar.', 'error');
        }

        $game->update([
            'status' => Game::STATUS_IN_PROGRESS,
            'started_at' => now(),
        ]);

        // Cartelas vendidas ou disponíveis entram em jogo
        $game->cards()
            ->whereIn('status', [Card::STATUS_AVAILABLE, Card::STATUS_SOLD])
            ->update(['status' => Card::STATUS_IN_PLAY]);

        // Se houver apenas um prêmio, as inscrições são encerradas automaticamente
        // porque o único prêmio já está em disputa
        $game->closeRegistrationForLastPrize();

        $game->recordEvent(GameEvent::TYPE_GAME_STARTED, ['at' => now()->toDateTimeString()]);

        Cache::forget("game.state.{$game->id}");

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Partida iniciada.',
                'type' => 'success',
                'state' => $this->state->all($game),
            ]);
        }

        return redirect()->route('games.draw', $game)->with('success', 'Partida iniciada.');
    }

    public function pause(Request $request, Game $game)
    {
        $this->authorize('pause', $game);

        if ($game->status !== Game::STATUS_IN_PROGRESS) {
            return $this->jsonOrBack($request, $game, 'A partida não está em andamento.', 'error');
        }

        $game->update(['status' => Game::STATUS_PAUSED]);
        $game->recordEvent(GameEvent::TYPE_GAME_PAUSED, ['at' => now()->toDateTimeString()]);

        Cache::forget("game.state.{$game->id}");

        return $this->jsonOrBack($request, $game, 'Partida pausada.');
    }

    public function resume(Request $request, Game $game)
    {
        $this->authorize('resume', $game);

        if ($game->status !== Game::STATUS_PAUSED) {
            return $this->jsonOrBack($request, $game, 'A partida não está pausada.', 'error');
        }

        $game->update(['status' => Game::STATUS_IN_PROGRESS]);
        $game->recordEvent(GameEvent::TYPE_GAME_RESUMED, ['at' => now()->toDateTimeString()]);

        Cache::forget("game.state.{$game->id}");

        return $this->jsonOrBack($request, $game, 'Partida retomada.');
    }

    public function finish(Request $request, Game $game)
    {
        $this->authorize('finish', $game);

        if (! in_array($game->status, [Game::STATUS_IN_PROGRESS, Game::STATUS_PAUSED])) {
            return $this->jsonOrBack($request, $game, 'A partida não está em andamento.', 'error');
        }

        $game->update([
            'status' => Game::STATUS_FINISHED,
            'finished_at' => now(),
        ]);
        $game->recordEvent(GameEvent::TYPE_GAME_FINISHED, ['at' => now()->toDateTimeString()]);

        Cache::forget("game.state.{$game->id}");

        return $this->jsonOrBack($request, $game, 'Partida encerrada.');
    }

    public function state(Request $request, Game $game)
    {
        $this->authorize('state', $game);

        return response()->json($this->state->all($game));
    }

    public function draw(Game $game)
    {
        $this->authorize('operate', $game);

        if ($game->isOnline()) {
            return redirect()->route('games.online', $game);
        }

        return view('games.draw', [
            'game' => $game,
            'state' => $this->state->all($game),
        ]);
    }

    public function online(Game $game)
    {
        $this->authorize('operate', $game);

        if (! $game->isOnline()) {
            return redirect()->route('games.draw', $game);
        }

        return view('games.online', [
            'game' => $game,
            'state' => $this->state->all($game),
        ]);
    }

    public function screen(Request $request, Game $game)
    {
        abort_unless($game->allowsPublicAccess($request->query('token')), 404);

        return view('games.screen', [
            'game' => $game,
            'state' => $this->state->all($game),
        ]);
    }

    public function publicState(Request $request, Game $game)
    {
        abort_unless($game->allowsPublicAccess($request->query('token')), 404);

        return response()->json($this->state->all($game));
    }

    public function report(Game $game)
    {
        $this->authorize('view', $game);

        $game->load(['draws' => fn ($q) => $q->orderBy('sequence'), 'events.user', 'winners.prize', 'winners.card']);

        return view('games.report', ['game' => $game]);
    }

    public function export(Game $game): StreamedResponse
    {
        $this->authorize('view', $game);

        $game->load([
            'draws',
            'prizes',
            'cards.blocks.marks',
            'cards.blocks.prizes',
            'winners.prize',
            'winners.card',
            'winners.block',
            'events.user',
        ]);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'game' => $game->only([
                'id',
                'name',
                'mode',
                'organization_name',
                'event_date',
                'number_min',
                'number_max',
                'use_letters',
                'card_format',
                'status',
                'started_at',
                'finished_at',
                'card_price',
            ]),
            'draws' => $game->draws->map(fn ($draw) => [
                'sequence' => $draw->sequence,
                'number' => $draw->number,
                'letter' => $draw->letter,
                'created_at' => $draw->created_at?->toIso8601String(),
            ])->values(),
            'prizes' => $game->prizes->map(fn ($prize) => [
                'id' => $prize->id,
                'name' => $prize->name,
                'description' => $prize->description,
                'rule' => $prize->rule,
                'pattern' => $prize->pattern,
                'sort_order' => $prize->sort_order,
                'estimated_value' => $prize->estimated_value,
            ])->values(),
            'cards' => $game->cards->map(fn ($card) => [
                'id' => $card->id,
                'code' => $card->code,
                'status' => $card->status,
                'buyer_name' => $card->buyer_name,
                'buyer_phone' => $card->buyer_phone,
                'batch' => $card->batch,
                'grid' => $card->grid,
                'blocks' => $card->blocks->map(fn ($block) => [
                    'id' => $block->id,
                    'position' => $block->position,
                    'prize_id' => $block->prize_id,
                    'prize_name' => $block->prize_name,
                    'rule' => $block->rule,
                    'pattern' => $block->pattern,
                    'grid' => $block->grid,
                    'status' => $block->status,
                    'prizes' => $block->prizes->map(fn ($prize) => [
                        'id' => $prize->id,
                        'name' => $prize->name,
                        'rule' => $prize->rule,
                        'pattern' => $prize->pattern,
                        'sort_order' => $prize->sort_order,
                    ])->values(),
                    'marks' => $block->marks->map(fn ($mark) => [
                        'number' => $mark->number,
                        'created_at' => $mark->created_at?->toIso8601String(),
                    ])->values(),
                ])->values(),
            ])->values(),
            'winners' => $game->winners->map(fn ($winner) => [
                'id' => $winner->id,
                'prize_id' => $winner->prize_id,
                'prize_name' => $winner->prize?->name,
                'card_id' => $winner->card_id,
                'card_code' => $winner->card?->code,
                'block_id' => $winner->card_block_id,
                'block' => $winner->block?->label(),
                'winner_name' => $winner->winner_name,
                'validated_at' => $winner->validated_at?->toIso8601String(),
            ])->values(),
            'events' => $game->events()->with('user')->orderBy('id')->get()->map(fn ($event) => [
                'id' => $event->id,
                'type' => $event->type,
                'type_label' => $event->typeLabel(),
                'data' => $event->data,
                'created_at' => $event->created_at?->toIso8601String(),
                'user' => $event->user ? [
                    'id' => $event->user->id,
                    'name' => $event->user->name,
                    'email' => $event->user->email,
                ] : null,
            ])->values(),
        ];

        $fileName = 'bingo-'.$game->id.'-'.now()->format('Ymd-His').'.json';

        return response()->streamDownload(
            function () use ($payload) {
                echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            },
            $fileName,
            ['Content-Type' => 'application/json'],
        );
    }

    private function jsonOrBack(Request $request, Game $game, string $message, string $type = 'success')
    {
        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'type' => $type,
                'state' => $this->state->all($game),
            ]);
        }

        return back()->with($type, $message);
    }
}
