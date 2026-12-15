<?php

namespace App\Services;

use App\Models\Card;
use App\Models\CardBlock;
use App\Models\Game;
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

        // BUG-009: Usa sequência por jogo, começando em 1 (não usa ID global)
        $nextSequence = $this->getNextSequence($game);

        $cards = [];
        $processed = 0;
        $failed = 0;

        for ($i = 0; $i < $quantity; $i++) {
            try {
                $cards[] = $this->createCard($game, $batch, $existingSignatures, $nextSequence++, $blocksCount);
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
     * BUG-009: Obtém a próxima sequência de código para o jogo.
     * Começa em 1 para jogos sem cartelas, incrementa sequencialmente.
     */
    private function getNextSequence(Game $game): int
    {
        $lastCard = $game->cards()->orderByDesc('id')->first();

        if (! $lastCard) {
            return 1;
        }

        // Extrai o número do código (formato C-XXXX)
        if (preg_match('/^C-(\d+)$/', $lastCard->code, $matches)) {
            return ((int) $matches[1]) + 1;
        }

        // Se o código não segue o padrão, conta as cartelas e soma 1
        return $game->cards()->count() + 1;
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
            $prizes = $game->prizes()->orderBy('sort_order')->orderBy('id')->get();
            $sharePrizes = $blocksCount !== null;
            $blocksCount ??= max(1, $prizes->count());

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

            // BUG-009: Usa sequência por jogo ou gera código único
            $code = $nextSequence !== null
                ? 'C-'.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT)
                : $this->nextCode($game);

            $card = $game->cards()->create([
                'code' => $code,
                // Mantém a primeira grade na coluna legada (compatibilidade)
                'grid' => $blocks[0]['grid'] ?? $this->generateUniqueGrid($game, $existingSignatures),
                'batch' => $batch,
                'status' => Card::STATUS_AVAILABLE,
                'prize_snapshot' => $prizes->map(fn ($prize) => [
                    'id' => $prize->id,
                    'name' => $prize->name,
                    'description' => $prize->description,
                    'estimated_value' => $prize->estimated_value,
                    'rule_label' => $prize->ruleLabel(),
                    'rule' => $prize->rule,
                    'pattern' => $prize->pattern,
                    'sort_order' => $prize->sort_order,
                ])->all(),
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

    /**
     * BUG-009: Gera código único baseado na sequência do jogo (não ID global).
     * Começa em C-0001 e incrementa sequencialmente por jogo.
     */
    private function nextCode(Game $game): string
    {
        $sequence = $this->getNextSequence($game);

        return 'C-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
