<?php

namespace App\Services;

use App\Models\Prize;

class WinRuleValidator
{
    /**
     * Valida se uma cartela cumpre a regra de um prêmio considerando
     * exclusivamente os números registrados na rodada informada.
     *
     * @param  array  $grid  grade da cartela (linhas x colunas, null = casa livre)
     * @param  array<int, int>  $drawnNumbers  números sorteados na rodada
     */
    public function validate(array $grid, array $drawnNumbers, string $rule, ?array $pattern = null): bool
    {
        $drawn = array_map('intval', $drawnNumbers);

        return match ($rule) {
            Prize::RULE_FULL_CARD => $this->checkFullCard($grid, $drawn),
            Prize::RULE_ONE_LINE => $this->countCompleteLines($grid, $drawn) >= 1,
            Prize::RULE_TWO_LINES => $this->countCompleteLines($grid, $drawn) >= 2,
            Prize::RULE_FOUR_CORNERS => $this->checkFourCorners($grid, $drawn),
            Prize::RULE_CUSTOM_PATTERN => $this->checkPattern($grid, $drawn, $pattern),
            Prize::RULE_VERTICAL_LINE => $this->countCompleteColumns($grid, $drawn) >= 1,
            Prize::RULE_DIAGONAL_LINE => $this->countCompleteDiagonals($grid, $drawn) >= 1,
            Prize::RULE_ANY_LINE => $this->countCompleteAnyLine($grid, $drawn) >= 1,
            default => false,
        };
    }

    /**
     * Retorna os números que faltam para completar a vitória usando a
     * configuração válida que exige menos pedras adicionais.
     *
     * @return array<int, int> números ainda não sorteados na melhor configuração
     */
    public function bestMissing(array $grid, array $drawnNumbers, string $rule, ?array $pattern = null): array
    {
        $drawn = array_map('intval', $drawnNumbers);

        return match ($rule) {
            Prize::RULE_FULL_CARD => $this->missingFullCard($grid, $drawn),
            Prize::RULE_ONE_LINE => $this->missingBestLines($grid, $drawn, 1),
            Prize::RULE_TWO_LINES => $this->missingBestLines($grid, $drawn, 2),
            Prize::RULE_FOUR_CORNERS => $this->missingFourCorners($grid, $drawn),
            Prize::RULE_CUSTOM_PATTERN => $this->missingPattern($grid, $drawn, $pattern),
            Prize::RULE_VERTICAL_LINE => $this->missingBestColumns($grid, $drawn, 1),
            Prize::RULE_DIAGONAL_LINE => $this->missingBestDiagonals($grid, $drawn, 1),
            Prize::RULE_ANY_LINE => $this->missingBestAnyLine($grid, $drawn, 1),
            default => [],
        };
    }

    /**
     * Quantos números faltam para a melhor configuração da regra.
     */
    public function missingCount(array $grid, array $drawnNumbers, string $rule, ?array $pattern = null): int
    {
        return count($this->bestMissing($grid, $drawnNumbers, $rule, $pattern));
    }

    private function unmarkedNumber(mixed $cell, array $drawn): ?int
    {
        if ($cell === null) {
            return null; // casa livre
        }

        return in_array((int) $cell, $drawn, true) ? null : (int) $cell;
    }

    private function missingFullCard(array $grid, array $drawn): array
    {
        $missing = [];
        foreach ($grid as $row) {
            foreach ($row as $cell) {
                $number = $this->unmarkedNumber($cell, $drawn);
                if ($number !== null) {
                    $missing[] = $number;
                }
            }
        }

        return $missing;
    }

    /**
     * Melhor combinação de N linhas: considera cada forma possível de
     * completar a condição e devolve a que exige menos números.
     */
    private function missingBestLines(array $grid, array $drawn, int $linesNeeded): array
    {
        $candidates = [];

        foreach ($grid as $row) {
            $missing = [];
            $hasNumbers = false;

            foreach ($row as $cell) {
                if ($cell !== null) {
                    $hasNumbers = true;
                }
                $number = $this->unmarkedNumber($cell, $drawn);
                if ($number !== null) {
                    $missing[] = $number;
                }
            }

            // Linhas vazias (sem nenhum número) não são configurações válidas
            if ($hasNumbers) {
                $candidates[] = $missing;
            }
        }

        usort($candidates, fn ($a, $b) => count($a) <=> count($b));

        $selected = array_slice($candidates, 0, $linesNeeded);
        if (count($selected) < $linesNeeded) {
            return [];
        }

        $merged = [];
        foreach ($selected as $missing) {
            foreach ($missing as $number) {
                if (! in_array($number, $merged, true)) {
                    $merged[] = $number;
                }
            }
        }

        return $merged;
    }

    private function missingFourCorners(array $grid, array $drawn): array
    {
        $rows = count($grid);
        $cols = count($grid[0] ?? []);
        if ($rows < 2 || $cols < 2) {
            return [];
        }

        $corners = [
            $grid[0][0],
            $grid[0][$cols - 1],
            $grid[$rows - 1][0],
            $grid[$rows - 1][$cols - 1],
        ];

        $missing = [];
        foreach ($corners as $corner) {
            $number = $this->unmarkedNumber($corner, $drawn);
            if ($number !== null) {
                $missing[] = $number;
            }
        }

        return $missing;
    }

    private function missingPattern(array $grid, array $drawn, ?array $pattern): array
    {
        if (empty($pattern)) {
            return [];
        }

        $missing = [];
        foreach ($pattern as $rowIndex => $row) {
            foreach ($row as $colIndex => $selected) {
                if (! $selected) {
                    continue;
                }
                $cell = $grid[$rowIndex][$colIndex] ?? null;
                $number = $this->unmarkedNumber($cell, $drawn);
                if ($number !== null) {
                    $missing[] = $number;
                }
            }
        }

        return $missing;
    }

    // ==================== NOVAS REGRAS: missingBestColumns ====================

    private function missingBestColumns(array $grid, array $drawn, int $columnsNeeded): array
    {
        $rows = count($grid);
        $cols = count($grid[0] ?? []);
        $candidates = [];

        for ($col = 0; $col < $cols; $col++) {
            $missing = [];
            $hasNumbers = false;

            for ($row = 0; $row < $rows; $row++) {
                $cell = $grid[$row][$col] ?? null;
                if ($cell !== null) {
                    $hasNumbers = true;
                }
                $number = $this->unmarkedNumber($cell, $drawn);
                if ($number !== null) {
                    $missing[] = $number;
                }
            }

            if ($hasNumbers) {
                $candidates[] = $missing;
            }
        }

        usort($candidates, fn ($a, $b) => count($a) <=> count($b));
        $selected = array_slice($candidates, 0, $columnsNeeded);
        if (count($selected) < $columnsNeeded) {
            return [];
        }

        $merged = [];
        foreach ($selected as $missing) {
            foreach ($missing as $number) {
                if (! in_array($number, $merged, true)) {
                    $merged[] = $number;
                }
            }
        }

        return $merged;
    }

    // ==================== NOVAS REGRAS: missingBestDiagonals ====================

    private function missingBestDiagonals(array $grid, array $drawn, int $diagonalsNeeded): array
    {
        $rows = count($grid);
        $cols = count($grid[0] ?? []);
        $candidates = [];

        if ($rows !== $cols) {
            return [];
        }

        $missing = [];
        $hasNumbers = false;
        for ($i = 0; $i < $rows; $i++) {
            $cell = $grid[$i][$i] ?? null;
            if ($cell !== null) {
                $hasNumbers = true;
            }
            $number = $this->unmarkedNumber($cell, $drawn);
            if ($number !== null) {
                $missing[] = $number;
            }
        }
        if ($hasNumbers) {
            $candidates[] = $missing;
        }

        $missing = [];
        $hasNumbers = false;
        for ($i = 0; $i < $rows; $i++) {
            $cell = $grid[$i][$cols - 1 - $i] ?? null;
            if ($cell !== null) {
                $hasNumbers = true;
            }
            $number = $this->unmarkedNumber($cell, $drawn);
            if ($number !== null) {
                $missing[] = $number;
            }
        }
        if ($hasNumbers) {
            $candidates[] = $missing;
        }

        usort($candidates, fn ($a, $b) => count($a) <=> count($b));
        $selected = array_slice($candidates, 0, $diagonalsNeeded);
        if (count($selected) < $diagonalsNeeded) {
            return [];
        }

        $merged = [];
        foreach ($selected as $missing) {
            foreach ($missing as $number) {
                if (! in_array($number, $merged, true)) {
                    $merged[] = $number;
                }
            }
        }

        return $merged;
    }

    private function isMarked(mixed $cell, array $drawn): bool
    {
        if ($cell === null) {
            return true; // casa livre
        }

        return in_array((int) $cell, $drawn, true);
    }

    // ==================== NOVAS REGRAS: countCompleteColumns ====================

    private function countCompleteColumns(array $grid, array $drawn): int
    {
        $rows = count($grid);
        $cols = count($grid[0] ?? []);
        $complete = 0;

        for ($col = 0; $col < $cols; $col++) {
            $allMarked = true;
            $hasNumbers = false;

            for ($row = 0; $row < $rows; $row++) {
                $cell = $grid[$row][$col] ?? null;
                if ($cell !== null) {
                    $hasNumbers = true;
                }
                if (! $this->isMarked($cell, $drawn)) {
                    $allMarked = false;
                }
            }

            if ($hasNumbers && $allMarked) {
                $complete++;
            }
        }

        return $complete;
    }

    // ==================== NOVAS REGRAS: countCompleteDiagonals ====================

    private function countCompleteDiagonals(array $grid, array $drawn): int
    {
        $rows = count($grid);
        $cols = count($grid[0] ?? []);
        $complete = 0;

        if ($rows === $cols) {
            $allMarked = true;
            $hasNumbers = false;
            for ($i = 0; $i < $rows; $i++) {
                $cell = $grid[$i][$i] ?? null;
                if ($cell !== null) {
                    $hasNumbers = true;
                }
                if (! $this->isMarked($cell, $drawn)) {
                    $allMarked = false;
                }
            }
            if ($hasNumbers && $allMarked) {
                $complete++;
            }

            $allMarked = true;
            $hasNumbers = false;
            for ($i = 0; $i < $rows; $i++) {
                $cell = $grid[$i][$cols - 1 - $i] ?? null;
                if ($cell !== null) {
                    $hasNumbers = true;
                }
                if (! $this->isMarked($cell, $drawn)) {
                    $allMarked = false;
                }
            }
            if ($hasNumbers && $allMarked) {
                $complete++;
            }
        }

        return $complete;
    }

    // ==================== NOVAS REGRAS: countCompleteAnyLine ====================

    private function countCompleteAnyLine(array $grid, array $drawn): int
    {
        return $this->countCompleteLines($grid, $drawn)
            + $this->countCompleteColumns($grid, $drawn)
            + $this->countCompleteDiagonals($grid, $drawn);
    }

    // ==================== NOVAS REGRAS: missingBestDiagonals ====================

    // ==================== NOVAS REGRAS: missingBestAnyLine ====================

    private function missingBestAnyLine(array $grid, array $drawn, int $linesNeeded): array
    {
        $candidates = [];

        foreach ($grid as $row) {
            $missing = [];
            $hasNumbers = false;
            foreach ($row as $cell) {
                if ($cell !== null) {
                    $hasNumbers = true;
                }
                $number = $this->unmarkedNumber($cell, $drawn);
                if ($number !== null) {
                    $missing[] = $number;
                }
            }
            if ($hasNumbers) {
                $candidates[] = $missing;
            }
        }

        $rows = count($grid);
        $cols = count($grid[0] ?? []);
        for ($col = 0; $col < $cols; $col++) {
            $missing = [];
            $hasNumbers = false;
            for ($row = 0; $row < $rows; $row++) {
                $cell = $grid[$row][$col] ?? null;
                if ($cell !== null) {
                    $hasNumbers = true;
                }
                $number = $this->unmarkedNumber($cell, $drawn);
                if ($number !== null) {
                    $missing[] = $number;
                }
            }
            if ($hasNumbers) {
                $candidates[] = $missing;
            }
        }

        if ($rows === $cols) {
            $missing = [];
            $hasNumbers = false;
            for ($i = 0; $i < $rows; $i++) {
                $cell = $grid[$i][$i] ?? null;
                if ($cell !== null) {
                    $hasNumbers = true;
                }
                $number = $this->unmarkedNumber($cell, $drawn);
                if ($number !== null) {
                    $missing[] = $number;
                }
            }
            if ($hasNumbers) {
                $candidates[] = $missing;
            }

            $missing = [];
            $hasNumbers = false;
            for ($i = 0; $i < $rows; $i++) {
                $cell = $grid[$i][$cols - 1 - $i] ?? null;
                if ($cell !== null) {
                    $hasNumbers = true;
                }
                $number = $this->unmarkedNumber($cell, $drawn);
                if ($number !== null) {
                    $missing[] = $number;
                }
            }
            if ($hasNumbers) {
                $candidates[] = $missing;
            }
        }

        usort($candidates, fn ($a, $b) => count($a) <=> count($b));
        $selected = array_slice($candidates, 0, $linesNeeded);
        if (count($selected) < $linesNeeded) {
            return [];
        }

        $merged = [];
        foreach ($selected as $missing) {
            foreach ($missing as $number) {
                if (! in_array($number, $merged, true)) {
                    $merged[] = $number;
                }
            }
        }

        return $merged;
    }

    private function checkFullCard(array $grid, array $drawn): bool
    {
        foreach ($grid as $row) {
            foreach ($row as $cell) {
                if (! $this->isMarked($cell, $drawn)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function countCompleteLines(array $grid, array $drawn): int
    {
        $complete = 0;

        foreach ($grid as $row) {
            $allMarked = true;
            $hasNumbers = false;

            foreach ($row as $cell) {
                if ($cell !== null) {
                    $hasNumbers = true;
                }
                if (! $this->isMarked($cell, $drawn)) {
                    $allMarked = false;
                }
            }

            if ($hasNumbers && $allMarked) {
                $complete++;
            }
        }

        return $complete;
    }

    private function checkFourCorners(array $grid, array $drawn): bool
    {
        $rows = count($grid);
        $cols = count($grid[0] ?? []);
        if ($rows < 2 || $cols < 2) {
            return false;
        }

        $corners = [
            $grid[0][0],
            $grid[0][$cols - 1],
            $grid[$rows - 1][0],
            $grid[$rows - 1][$cols - 1],
        ];

        foreach ($corners as $corner) {
            if (! $this->isMarked($corner, $drawn)) {
                return false;
            }
        }

        return true;
    }

    private function checkPattern(array $grid, array $drawn, ?array $pattern): bool
    {
        if (empty($pattern)) {
            return false;
        }

        foreach ($pattern as $rowIndex => $row) {
            foreach ($row as $colIndex => $selected) {
                if (! $selected) {
                    continue;
                }
                $cell = $grid[$rowIndex][$colIndex] ?? null;
                if ($cell !== null && ! in_array((int) $cell, $drawn, true)) {
                    return false;
                }
            }
        }

        return true;
    }
}
