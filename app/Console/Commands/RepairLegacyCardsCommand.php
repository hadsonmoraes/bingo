<?php

namespace App\Console\Commands;

use App\Services\LegacyCardRepair;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bingo:repair-legacy-cards {--game= : Limitar a um jogo pelo ID} {--fix : Aplicar reparações; sem esta opção apenas audita}')]
#[Description('Audita e, opcionalmente, repara cartelas legadas sem apagar o histórico')]
class RepairLegacyCardsCommand extends Command
{
    public function handle(LegacyCardRepair $repair): int
    {
        $gameId = $this->option('game') !== null ? (int) $this->option('game') : null;
        $summary = $this->option('fix') ? $repair->repair($gameId) : $repair->audit($gameId);

        $this->table(['Métrica', 'Quantidade'], collect($summary)
            ->map(fn ($count, $metric) => [$metric, $count])
            ->values()
            ->all());

        $this->option('fix')
            ? $this->info('Reparação concluída sem apagar registros históricos.')
            : $this->comment('DRY RUN: nenhum dado foi alterado. Use --fix para aplicar a reparação.');

        return self::SUCCESS;
    }
}
