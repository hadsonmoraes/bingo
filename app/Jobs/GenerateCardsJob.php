<?php

namespace App\Jobs;

use App\Models\Game;
use App\Services\CardGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

/**
 * Gera um lote grande de cartelas fora da requisição HTTP. Cada cartela
 * exige verificação de duplicidade contra todas as já existentes no
 * evento (custo quadrático), então lotes grandes são processados pela
 * fila para não bloquear o servidor web.
 */
class GenerateCardsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 600;

    public function __construct(
        public Game $game,
        public int $quantity,
        public int $batch,
        public ?int $blocksCount = null,
    ) {}

    public function handle(CardGenerator $generator): void
    {
        $cacheKey = "cards.generation.{$this->game->id}.{$this->batch}";

        // Inicializa progresso
        Cache::put($cacheKey, [
            'total' => $this->quantity,
            'processed' => 0,
            'failed' => 0,
            'percentage' => 0,
            'status' => 'running',
            'started_at' => now()->toISOString(),
        ], now()->addHours(2));

        // Gera cartelas com callback de progresso
        $quantity = $this->quantity;
        $generator->generateBatchWithProgress(
            $this->game,
            $this->quantity,
            $this->batch,
            $this->blocksCount,
            function (int $processed, int $failed) use ($cacheKey, $quantity) {
                $percentage = $quantity > 0 ? (int) (($processed / $quantity) * 100) : 0;
                Cache::put($cacheKey, [
                    'total' => $quantity,
                    'processed' => $processed,
                    'failed' => $failed,
                    'percentage' => $percentage,
                    'status' => 'running',
                    'started_at' => Cache::get($cacheKey)['started_at'] ?? now()->toISOString(),
                ], now()->addHours(2));
            }
        );

        // Marca como concluído
        Cache::put($cacheKey, [
            'total' => $this->quantity,
            'processed' => $this->quantity,
            'failed' => 0,
            'percentage' => 100,
            'status' => 'completed',
            'started_at' => Cache::get($cacheKey)['started_at'] ?? now()->toISOString(),
            'completed_at' => now()->toISOString(),
        ], now()->addHours(2));
    }
}
