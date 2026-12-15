<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Game;
use App\Services\GameStateService;
use App\Services\WinRuleValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Acompanhamento público de uma cartela — destino do QR Code impresso.
 * Mostra apenas os números da própria cartela e o andamento da rodada;
 * dados pessoais (comprador/telefone) nunca aparecem aqui.
 * Acesso público sem autenticação — qualquer pessoa com o QR Code pode acompanhar.
 */
class CardPublicController extends Controller
{
    public function __construct(
        protected GameStateService $state,
    ) {}

    public function show(Request $request, Game $game, string $code): View
    {
        abort_unless($game->allowsPublicAccess($request->query('token'), $code), 404);

        $card = $this->findCardOrFail($game, $code);

        return view('cards.public', [
            'game' => $game,
            'card' => $card,
            'state' => $this->cardState($game, $card),
        ]);
    }

    /**
     * Estado leve para o polling da página — sem o resumo completo de
     * cartelas usado pelo telão.
     */
    public function state(Request $request, Game $game, string $code): JsonResponse
    {
        abort_unless($game->allowsPublicAccess($request->query('token'), $code), 404);

        $card = $this->findCardOrFail($game, $code);

        return response()->json($this->cardState($game, $card));
    }

    /**
     * Encontra a cartela pelo código normalizado, suportando também access_token.
     */
    private function findCardOrFail(Game $game, string $code): Card
    {
        $normalized = Card::normalizeCodeInput($code);
        $raw = trim(rawurldecode($code));

        // Tenta primeiro pelo código normalizado
        $card = $game->cards()
            ->whereIn('code', array_unique([$normalized, $raw]))
            ->first();

        // Se não encontrou, tenta pelo access_token (para links diretos do QR)
        if (! $card) {
            $card = $game->cards()
                ->whereIn('access_token', array_unique([$normalized, $raw, $code]))
                ->first();
        }

        if (! $card) {
            abort(404, 'Cartela não encontrada nesta partida.');
        }

        return $card;
    }

    /**
     * Marca ou desmarca um número digitalmente na cartela.
     * Verifica se o número pertence ao bloco.
     */
    public function toggleMark(Request $request, Game $game, string $code): JsonResponse
    {
        abort_unless($game->allowsPublicAccess($request->query('token'), $code), 404);

        $validated = $request->validate([
            'block_position' => ['required', 'integer', 'min:1'],
            'number' => ['required', 'integer', 'min:1'],
        ]);

        $normalized = Card::normalizeCodeInput($code);
        $card = $game->cards()
            ->where(function ($query) use ($normalized, $code) {
                $query->where('code', $normalized)
                    ->orWhere('access_token', $normalized)
                    ->orWhere('access_token', $code);
            })
            ->firstOrFail();

        // Encontra o bloco pela posição
        $block = $card->effectiveBlocks()
            ->firstWhere('position', $validated['block_position']);

        if (! $block) {
            return response()->json([
                'success' => false,
                'message' => 'Bloco não encontrado.',
            ], 404);
        }

        // Verifica se a partida está em andamento ou aguardando
        if ($game->status === Game::STATUS_FINISHED) {
            return response()->json([
                'success' => false,
                'message' => 'Não é possível marcar números em partidas encerradas.',
            ], 403);
        }

        $gridNumbers = collect($block->grid)
            ->flatten()
            ->filter(fn ($number) => $number !== null)
            ->map(fn ($number) => (int) $number)
            ->all();

        if (! in_array($validated['number'], $gridNumbers, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Este número não pertence ao bloco selecionado.',
            ], 422);
        }

        $marked = $block->toggleMark($validated['number']);

        return response()->json([
            'success' => true,
            'marked' => $marked,
            'marked_numbers' => $block->markedNumbers(),
        ]);
    }

    /**
     * @return array{
     *     status: string,
     *     drawn: array<int, int>,
     *     drawn_count: int,
     *     remaining_count: int,
     *     last: array{number: int, letter: ?string, at: ?string}|null,
     *     blocks: array<int, array{label: string, position: int, missing: int, marked: array<int>}>,
     *     current_prize: array{name: string, rule_label: string}|null,
     *     winners: array<int, array{prize_name: ?string, card_code: ?string, block: ?string, winner_name: ?string, at: ?string}>,
     * }
     */
    private function cardState(Game $game, Card $card): array
    {
        $draws = $game->draws()->orderBy('sequence')->get();
        $drawn = $draws->pluck('number')->all();
        $last = $draws->last();

        $validator = app(WinRuleValidator::class);
        $currentPrize = $this->state->currentPrize($game);

        $blocks = $card->effectiveBlocks()
            ->map(function ($block) use ($card, $validator, $drawn, $currentPrize) {
                $usesCurrentPrize = $block->sharesPrizes() && $currentPrize !== null;
                $rule = $usesCurrentPrize ? $currentPrize->rule : $block->rule;
                $pattern = $usesCurrentPrize ? $currentPrize->pattern : $block->pattern;

                if ($usesCurrentPrize) {
                    $block->setRelation('card', $card);
                    $effectiveRule = $block->ruleForPrize($currentPrize);
                    $rule = $effectiveRule['rule'];
                    $pattern = $effectiveRule['pattern'];
                }

                return [
                    'label' => $block->label(),
                    'position' => $block->position,
                    'missing' => $validator->missingCount(
                        $block->grid,
                        $drawn,
                        $rule,
                        $pattern,
                    ),
                    'marked' => $block->markedNumbers(),
                ];
            })
            ->values()
            ->all();

        $winners = $game->winners()
            ->with(['prize', 'card', 'block'])
            ->orderBy('validated_at')
            ->get()
            ->map(fn ($winner) => [
                'prize_name' => $winner->prize?->name,
                'card_code' => $winner->card?->code,
                'block' => $winner->block?->label(),
                'winner_name' => $winner->winner_name,
                'at' => $winner->validated_at?->format('H:i:s'),
            ])
            ->all();

        return [
            'status' => $game->status,
            'drawn' => $drawn,
            'drawn_count' => count($drawn),
            'remaining_count' => $game->totalNumbers() - count($drawn),
            'last' => $last === null ? null : [
                'number' => $last->number,
                'letter' => $last->letter,
                'at' => $last->created_at?->format('H:i:s'),
            ],
            'blocks' => $blocks,
            'current_prize' => $currentPrize === null ? null : [
                'name' => $currentPrize->name,
                'rule_label' => $currentPrize->ruleLabel(),
            ],
            'winners' => $winners,
        ];
    }
}
