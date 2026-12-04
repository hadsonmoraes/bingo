<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGameRequest;
use App\Http\Requests\UpdateGameRequest;
use App\Http\Requests\UpdateNaBoaThresholdRequest;
use App\Models\Card;
use App\Models\Game;
use App\Models\GameEvent;
use App\Services\GameStateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class GameController extends Controller
{
    public function __construct(
        protected GameStateService $state,
    ) {}

    public function index()
    {
        $games = Game::withCount(['draws', 'cards', 'winners'])
            ->latest('id')
            ->get();

        return view('games.index', ['games' => $games]);
    }

    public function create()
    {
        return view('games.create');
    }

    public function store(StoreGameRequest $request)
    {
        $validated = $request->validated();
        $validated['mode'] ??= Game::MODE_IN_PERSON;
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
        return view('games.edit', ['game' => $game]);
    }

    public function update(UpdateGameRequest $request, Game $game)
    {
        $validated = $request->validated();

        if (isset($validated['mode'])
            && $validated['mode'] !== $game->mode
            && $game->status !== Game::STATUS_SETUP) {
            return back()->withErrors(['mode' => 'O tipo de bingo só pode ser alterado antes do início da partida.'])->withInput();
        }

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
        $game->loadCount(['draws', 'cards', 'winners']);
        $prizes = $game->prizes()->with('winner.card')->orderBy('sort_order')->get();
        $winners = $game->winners()->with(['prize', 'card'])->get();

        return view('games.show', [
            'game' => $game,
            'prizes' => $prizes,
            'winners' => $winners,
        ]);
    }

    public function start(Request $request, Game $game)
    {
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

        $game->events()->create(['type' => GameEvent::TYPE_GAME_STARTED, 'data' => ['at' => now()->toDateTimeString()]]);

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
        if ($game->status !== Game::STATUS_IN_PROGRESS) {
            return $this->jsonOrBack($request, $game, 'A partida não está em andamento.', 'error');
        }

        $game->update(['status' => Game::STATUS_PAUSED]);
        $game->events()->create(['type' => GameEvent::TYPE_GAME_PAUSED, 'data' => ['at' => now()->toDateTimeString()]]);

        Cache::forget("game.state.{$game->id}");

        return $this->jsonOrBack($request, $game, 'Partida pausada.');
    }

    public function resume(Request $request, Game $game)
    {
        if ($game->status !== Game::STATUS_PAUSED) {
            return $this->jsonOrBack($request, $game, 'A partida não está pausada.', 'error');
        }

        $game->update(['status' => Game::STATUS_IN_PROGRESS]);
        $game->events()->create(['type' => GameEvent::TYPE_GAME_RESUMED, 'data' => ['at' => now()->toDateTimeString()]]);

        Cache::forget("game.state.{$game->id}");

        return $this->jsonOrBack($request, $game, 'Partida retomada.');
    }

    public function finish(Request $request, Game $game)
    {
        if (! in_array($game->status, [Game::STATUS_IN_PROGRESS, Game::STATUS_PAUSED])) {
            return $this->jsonOrBack($request, $game, 'A partida não está em andamento.', 'error');
        }

        $game->update([
            'status' => Game::STATUS_FINISHED,
            'finished_at' => now(),
        ]);
        $game->events()->create(['type' => GameEvent::TYPE_GAME_FINISHED, 'data' => ['at' => now()->toDateTimeString()]]);

        Cache::forget("game.state.{$game->id}");

        return $this->jsonOrBack($request, $game, 'Partida encerrada.');
    }

    public function state(Request $request, Game $game)
    {
        return response()->json($this->state->all($game));
    }

    public function draw(Game $game)
    {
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
        if (! $game->isOnline()) {
            return redirect()->route('games.draw', $game);
        }

        return view('games.online', [
            'game' => $game,
            'state' => $this->state->all($game),
        ]);
    }

    public function screen(Game $game)
    {
        return view('games.screen', [
            'game' => $game,
            'state' => $this->state->all($game),
        ]);
    }

    public function report(Game $game)
    {
        $game->load(['draws' => fn ($q) => $q->orderBy('sequence'), 'events', 'winners.prize', 'winners.card']);

        return view('games.report', ['game' => $game]);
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
