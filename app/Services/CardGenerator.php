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
        $existingSignatures = $this->existingSignatures($game);

        // Busca o último ID uma vez para gerar códigos em memória,
        // evitando uma consulta por cartela no banco (N+1).
        $nextId = (int) ($game->cards()->orderByDesc('id')->value('id') ?? 0);

        $cards = [];
        for ($i = 0; $i < $quantity; $i++) {
            $cards[] = $this->createCard($game, $batch, $existingSignatures, $nextId++, $blocksCount);
        }

        return new Collection($cards);
    }

    /**
     * Gera uma nova cartela para a partida e retorna o model persistido.
     * Sem blocksCount, preserva o formato legado de um bloco por prêmio.
     * Ao informar a quantidade, cada bloco criado compartilha todos os
     * prêmios do evento, inclusive quando houver apenas um bloco.
     * Os números são gerados aleatoriamente apenas no momento da criação
     * da cartela — nunca durante o sorteio das pedras.
     *
     * @param  int|null  $nextId  próximo ID sequencial para gerar o código (evita N+1 no banco)
     * @param  int|null  $blocksCount  quantidade de blocos compartilhados por cartela
     */
    public function createCard(Game $game, int $batch = 1, ?Collection $existingSignatures = null, ?int $nextId = null, ?int $blocksCount = null): Card
    {
        // Sem lote prévio, carrega as combinações existentes do evento.
        $existingSignatures ??= $this->existingSignatures($game);

        return DB::transaction(function () use ($game, $batch, $existingSignatures, $nextId, $blocksCount) {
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

            $code = $nextId !== null
                ? 'C-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT)
                : $this->nextCode($game);

            $card = $game->cards()->create([
                'code' => $code,
                // Mantém a primeira grade na coluna legada (compatibilidade)
                'grid' => $blocks[0]['grid'] ?? $this->generateUniqueGrid($game, $existingSignatures),
                'batch' => $batch,
                'status' => Card::STATUS_AVAILABLE,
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
     * O primeiro bloco preserva a grade original já impressa; os
     * prêmios restantes recebem blocos novos e válidos.
     */
    public function syncBlocks(Game $game): int
    {
        $prizes = $game->prizes()->orderBy('sort_order')->orderBy('id')->get();
        if ($prizes->isEmpty()) {
            return 0;
        }

        $updated = 0;

        $game->cards()->whereDoesntHave('blocks')
            ->chunkById(100, function ($cards) use ($game, $prizes, &$updated) {
                foreach ($cards as $card) {
                    $existingSignatures = $this->existingSignatures($game);

                    foreach ($prizes as $index => $prize) {
                        $block = [
                            'prize_id' => $prize->id,
                            'prize_name' => $prize->name,
                            'prize_rule_label' => $prize->ruleLabel(),
                            'rule' => $prize->rule,
                            'pattern' => $prize->pattern,
                            'position' => $index + 1,
                            'status' => CardBlock::STATUS_ACTIVE,
                        ];

                        if ($index === 0) {
                            // Preserva a grade emitida no bloco 1
                            $block['grid'] = $card->grid;
                        } else {
                            $block['grid'] = $this->generateUniqueGrid($game, $existingSignatures);
                        }

                        $card->blocks()->create($block);
                    }

                    $updated++;
                }
            });

        return $updated;
    }

    /**
     * Assinaturas de todas as combinações já existentes no evento.
     */
    private function existingSignatures(Game $game)
    {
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

    private function nextCode(Game $game): string
    {
        $last = (int) ($game->cards()->orderByDesc('id')->value('id') ?? 0);

        do {
            $last++;
            $code = 'C-'.str_pad((string) $last, 4, '0', STR_PAD_LEFT);
        } while ($game->cards()->where('code', $code)->exists());

        return $code;
    }
}
