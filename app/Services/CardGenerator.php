<?php

namespace App\Services;

use App\Models\Card;
use App\Models\CardBlock;
use App\Models\Game;
use App\Models\Prize;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CardGenerator
{
    /**
     * Acima deste total a geração sai da requisição HTTP e vai para a fila.
     */
    public const INLINE_MAX_GENERATE = 50;

    /**
     * Gera um lote completo de cartelas compartilhando as combinações
     * já existentes no evento — a verificação de duplicidade não
     * recarrega todas as grades do banco a cada cartela.
     *
     * @return Collection<int, Card>
     */
    public function generateBatch(Game $game, int $quantity, int $batch = 1, ?int $blocksCount = null): Collection
    {
        return $this->generateBatchWithProgress($game, $quantity, $batch, $blocksCount, null);
    }

    /**
     * Gera um lote com callback de progresso (usado pela fila).
     *
     * @param  callable(int $processed, int $failed): void|null  $progressCallback
     * @return Collection<int, Card>
     */
    public function generateBatchWithProgress(
        Game $game,
        int $quantity,
        int $batch = 1,
        ?int $blocksCount = null,
        ?callable $progressCallback = null
    ): Collection {
        $existingSignatures = $this->existingSignatures($game);

        $cards = [];
        $processed = 0;
        $failed = 0;

        for ($i = 0; $i < $quantity; $i++) {
            try {
                $cards[] = $this->createCard($game, $batch, $existingSignatures, blocksCount: $blocksCount);
                $processed++;
            } catch (\Throwable $e) {
                $failed++;
                // Log do erro mas continua gerando as demais
                logger()->error('Falha ao gerar cartela', [
                    'game_id' => $game->id,
                    'batch' => $batch,
                    'index' => $i,
                    'error' => $e->getMessage(),
                ]);
            }

            // Callback de progresso a cada 10 cartelas ou na última
            if ($progressCallback && ($processed % 10 === 0 || $processed === $quantity)) {
                $progressCallback($processed, $failed);
            }
        }

        return new Collection($cards);
    }

    /**
     * Obtém a próxima sequência a partir do maior código já utilizado no jogo.
     * Deve ser chamada com a linha do jogo bloqueada pela transação.
     */
    private function getNextSequence(Game $game): int
    {
        $highestSequence = $game->cards()
            ->withTrashed()
            ->pluck('code')
            ->reduce(function (int $highest, string $code): int {
                return preg_match('/^C-(\d+)$/', $code, $matches)
                    ? max($highest, (int) $matches[1])
                    : $highest;
            }, 0);

        return $highestSequence + 1;
    }

    /**
     * Gera uma nova cartela para a partida e retorna o model persistido.
     * Sem blocksCount, preserva o formato legado de um bloco por prêmio.
     * Ao informar a quantidade, cada bloco criado compartilha todos os
     * prêmios do evento, inclusive quando houver apenas um bloco.
     * Os números são gerados aleatoriamente apenas no momento da criação
     * da cartela — nunca durante o sorteio das pedras.
     *
     * @param  int|null  $nextSequence  próxima sequência para gerar o código (evita N+1 no banco)
     * @param  int|null  $blocksCount  quantidade de blocos compartilhados por cartela
     */
    public function createCard(Game $game, int $batch = 1, ?Collection $existingSignatures = null, ?int $nextSequence = null, ?int $blocksCount = null): Card
    {
        // Sem lote prévio, carrega as combinações existentes do evento.
        $existingSignatures ??= $this->existingSignatures($game);

        return DB::transaction(function () use ($game, $batch, $existingSignatures, $nextSequence, $blocksCount) {
            $game = Game::query()->whereKey($game->id)->lockForUpdate()->firstOrFail();
            $prizes = $game->prizes()->orderBy('sort_order')->orderBy('id')->get();
            $sharePrizes = $blocksCount !== null;
            $blocksCount ??= max(1, $prizes->count());

            // Determina o prêmio a partir do qual esta cartela será elegível.
            // Se o jogo ainda não começou (status = setup), é elegível a partir do primeiro (null).
            // Se o jogo já começou, usa o GameStateService para obter o prêmio atual em disputa,
            // respeitando o ponteiro manual e a sequência do último para o primeiro.
            // Se há prêmio em disputa, é elegível a partir do próximo prêmio na sequência.
            $eligibleFromPrizeId = null;
            if ($game->status !== Game::STATUS_SETUP) {
                $state = app(GameStateService::class);
                $currentPrize = $state->currentPrize($game);
                if ($currentPrize) {
                    // A elegibilidade é calculada na sequência de disputa do
                    // evento (respeita prize_order_direction), não na ordem
                    // de sort_order — senão a regra de entrada tardia quebra
                    // nos jogos "desc" (prêmio principal primeiro).
                    $sequence = $game->disputeSequence();

                    // Busca pelo ID para evitar comparação de identidade de objeto
                    $currentPrizeIndex = $sequence->search(function ($prize) use ($currentPrize) {
                        return $prize->id === $currentPrize->id;
                    });
                    $nextEligiblePrize = $currentPrizeIndex !== false
                        ? $sequence->slice($currentPrizeIndex + 1)->first()
                        : null;
                    $eligibleFromPrizeId = $nextEligiblePrize?->id;
                }
            }

            $blocks = [];
            if ($prizes->isNotEmpty()) {
                for ($index = 0; $index < $blocksCount; $index++) {
                    $associatedPrizes = $sharePrizes
                        ? $prizes
                        : $prizes->slice($index, 1)->values();
                    $primaryPrize = $associatedPrizes->first() ?? $prizes->first();

                    $blocks[] = [
                        'prize_id' => $primaryPrize->id,
                        'prize_name' => $primaryPrize->name,
                        'prize_rule_label' => $primaryPrize->ruleLabel(),
                        'rule' => $primaryPrize->rule,
                        'pattern' => $primaryPrize->pattern,
                        'position' => $index + 1,
                        'grid' => $this->generateUniqueGrid($game, $existingSignatures),
                        'status' => CardBlock::STATUS_ACTIVE,
                        'prize_ids' => $associatedPrizes->modelKeys(),
                    ];
                }
            }

            // BUG-011: Usa a sequência informada (mínimo) ou a próxima disponível com lock
            $sequence = $nextSequence !== null
                ? max($nextSequence, $this->getNextSequence($game))
                : $this->getNextSequence($game);
            $code = 'C-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

            $card = $game->cards()->create([
                'code' => $code,
                // Mantém a primeira grade na coluna legada (compatibilidade)
                'grid' => $blocks[0]['grid'] ?? $this->generateUniqueGrid($game, $existingSignatures),
                'batch' => $batch,
                'status' => Card::STATUS_AVAILABLE,
                'prize_snapshot' => $prizes->map(fn (Prize $prize) => $prize->snapshot())->all(),
                'eligible_from_prize_id' => $eligibleFromPrizeId,
            ]);

            foreach ($blocks as $block) {
                $prizeIds = $block['prize_ids'];
                $blockModel = $card->blocks()->create(collect($block)->except('prize_ids')->all());
                $blockModel->prizes()->sync($prizeIds);
            }

            return $card;
        });
    }

    /**
     * Cria os blocos de cartelas emitidas antes do recurso de blocos.
     * Replica a grade original em TODOS os blocos para preservar o
     * comportamento legado: uma cartela física = uma única grade numérica
     * para todos os prêmios.
     */
    public function syncBlocks(Game $game): int
    {
        $prizes = $game->prizes()->orderBy('sort_order')->orderBy('id')->get();
        if ($prizes->isEmpty()) {
            return 0;
        }

        $updated = 0;

        $game->cards()->whereDoesntHave('blocks')
            ->chunkById(100, function ($cards) use ($prizes, &$updated) {
                foreach ($cards as $card) {
                    // Remove versões soft-deleted antes de recriar os blocos
                    // legados, pois o índice único inclui a linha histórica.
                    $card->blocks()->withTrashed()->forceDelete();

                    $legacyGrid = $card->grid;

                    foreach ($prizes as $index => $prize) {
                        $block = [
                            'prize_id' => $prize->id,
                            'prize_name' => $prize->name,
                            'prize_rule_label' => $prize->ruleLabel(),
                            'rule' => $prize->rule,
                            'pattern' => $prize->pattern,
                            'position' => $index + 1,
                            'status' => CardBlock::STATUS_ACTIVE,
                            // Replica a grade original em TODOS os blocos (comportamento legado)
                            'grid' => $legacyGrid,
                        ];

                        $card->blocks()->create($block);
                    }

                    $updated++;
                }
            });

        return $updated;
    }

    /**
     * Assinaturas de todas as combinações já existentes.
     * Se o jogo tiver check_global_card_uniqueness ativado, verifica
     * duplicidade em TODAS as partidas (global), caso contrário apenas na partida atual.
     */
    private function existingSignatures(Game $game)
    {
        // Verifica se deve checar globalmente
        $checkGlobal = $game->check_global_card_uniqueness ?? false;

        if ($checkGlobal) {
            // Verificação global: todas as partidas
            $signatures = Card::query()->get(['grid'])
                ->map(fn ($card) => $this->signature($card->grid));

            $allCardIds = Card::query()->pluck('id');
            if ($allCardIds->isNotEmpty()) {
                $signatures = $signatures->merge(
                    CardBlock::whereIn('card_id', $allCardIds)
                        ->get(['grid'])
                        ->map(fn ($block) => $this->signature($block->grid))
                );
            }

            return $signatures->flip();
        }

        // Verificação apenas na partida atual (padrão)
        $signatures = $game->cards()->get(['grid'])
            ->map(fn ($card) => $this->signature($card->grid));

        $cardIds = $game->cards()->pluck('id');
        if ($cardIds->isNotEmpty()) {
            $signatures = $signatures->merge(
                CardBlock::whereIn('card_id', $cardIds)
                    ->get(['grid'])
                    ->map(fn ($block) => $this->signature($block->grid))
            );
        }

        return $signatures->flip();
    }

    /**
     * Gera grades até obter uma combinação inédita no evento.
     */
    private function generateUniqueGrid(Game $game, $existingSignatures): array
    {
        $grid = $this->generateGrid($game);
        for ($attempt = 0; $attempt < 50; $attempt++) {
            if (! $existingSignatures->has($this->signature($grid))) {
                break;
            }
            $grid = $this->generateGrid($game);
        }

        $existingSignatures[$this->signature($grid)] = true;

        return $grid;
    }

    /**
     * Assinatura da grade para detectar cartelas integralmente duplicadas.
     */
    private function signature(array $grid): string
    {
        return md5(json_encode($grid));
    }

    public function generateGrid(Game $game): array
    {
        return match ($game->card_format) {
            'custom' => $this->generateCustom($game),
            default => $this->generate75($game),
        };
    }

    /**
     * Cartela 75 bolas: 5 colunas (B-I-N-G-O) x 5 linhas, centro livre.
     */
    private function generate75(Game $game): array
    {
        $grid = array_fill(0, 5, array_fill(0, 5, null));

        for ($col = 0; $col < 5; $col++) {
            $start = $game->number_min + $col * 15;
            $pool = range($start, $start + 14);
            shuffle($pool);
            $numbers = array_slice($pool, 0, 5);
            sort($numbers);

            foreach ($numbers as $row => $number) {
                $grid[$row][$col] = $number;
            }
        }

        $grid[2][2] = null; // casa livre

        return $grid;
    }

    /**
     * Formato personalizado: 5x5 preenchido com números aleatórios do intervalo.
     */
    private function generateCustom(Game $game): array
    {
        $pool = range($game->number_min, $game->number_max);
        shuffle($pool);
        $numbers = array_slice($pool, 0, 25);

        $grid = [];
        for ($row = 0; $row < 5; $row++) {
            $grid[] = array_slice($numbers, $row * 5, 5);
        }

        return $grid;
    }
}
