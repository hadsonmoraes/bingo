<?php

namespace Tests\Unit;

use App\Services\WinRuleValidator;
use PHPUnit\Framework\TestCase;

class WinRuleValidatorTest extends TestCase
{
    private WinRuleValidator $validator;

    /**
     * Cartela 5x5 com casa livre no centro (formato 75 bolas).
     */
    private function card(): array
    {
        return [
            [1, 16, 31, 46, 61],
            [2, 17, 32, 47, 62],
            [3, 18, null, 48, 63],
            [4, 19, 34, 49, 64],
            [5, 20, 35, 50, 65],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new WinRuleValidator;
    }

    public function test_full_card_requires_all_numbers(): void
    {
        $all = [1, 2, 3, 4, 5, 16, 17, 18, 19, 20, 31, 32, 34, 35, 46, 47, 48, 49, 50, 61, 62, 63, 64, 65];

        $this->assertTrue($this->validator->validate($this->card(), $all, 'full_card'));
        $this->assertFalse($this->validator->validate($this->card(), array_diff($all, [65]), 'full_card'));
    }

    public function test_one_line(): void
    {
        $drawn = [1, 16, 31, 46, 61];

        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'one_line'));
        $this->assertFalse($this->validator->validate($this->card(), [1, 16, 31, 46], 'one_line'));
    }

    public function test_two_lines_requires_two_complete_rows(): void
    {
        $drawn = [1, 16, 31, 46, 61, 2, 17, 32, 47, 62];

        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'two_lines'));
        $this->assertFalse($this->validator->validate($this->card(), [1, 16, 31, 46, 61], 'two_lines'));
    }

    public function test_two_lines_with_center_row_counts_free_space(): void
    {
        // Linha do meio completa graças à casa livre
        $this->assertTrue($this->validator->validate($this->card(), [3, 18, 48, 63, 1, 16, 31, 46, 61], 'two_lines'));
    }

    public function test_four_corners(): void
    {
        $this->assertTrue($this->validator->validate($this->card(), [1, 61, 5, 65], 'four_corners'));
        $this->assertFalse($this->validator->validate($this->card(), [1, 61, 5], 'four_corners'));
    }

    public function test_custom_pattern(): void
    {
        $pattern = [
            [false, false, true, false, false],
            [false, false, true, false, false],
            [false, false, true, false, false],
            [false, false, true, false, false],
            [false, false, true, false, false],
        ];

        // Coluna do meio: 31, 32, livre, 34, 35
        $this->assertTrue($this->validator->validate($this->card(), [31, 32, 34, 35], 'custom_pattern', $pattern));
        $this->assertFalse($this->validator->validate($this->card(), [31, 32, 34], 'custom_pattern', $pattern));
    }

    public function test_empty_pattern_is_invalid(): void
    {
        $this->assertFalse($this->validator->validate($this->card(), [1], 'custom_pattern', null));
    }

    public function test_unknown_rule_is_invalid(): void
    {
        $this->assertFalse($this->validator->validate($this->card(), [1], 'nonexistent'));
    }

    // ==================== TESTES PARA NOVAS REGRAS ====================

    public function test_vertical_line(): void
    {
        // Coluna B: 1, 2, 3, 4, 5
        $drawn = [1, 2, 3, 4, 5];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'vertical_line'));
        $this->assertFalse($this->validator->validate($this->card(), [1, 2, 3, 4], 'vertical_line'));

        // Coluna I: 16, 17, 18, 19, 20
        $drawn = [16, 17, 18, 19, 20];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'vertical_line'));

        // Coluna N (tem casa livre): 31, 32, null, 34, 35 -> precisa de 31, 32, 34, 35
        $drawn = [31, 32, 34, 35];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'vertical_line'));
    }

    public function test_diagonal_line(): void
    {
        // Diagonal principal: 1, 17, null, 49, 65 -> precisa de 1, 17, 49, 65
        $drawn = [1, 17, 49, 65];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'diagonal_line'));

        // Diagonal secundária: 61, 47, null, 19, 5 -> precisa de 61, 47, 19, 5
        $drawn = [61, 47, 19, 5];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'diagonal_line'));

        // Incompleta
        $this->assertFalse($this->validator->validate($this->card(), [1, 17, 49], 'diagonal_line'));
    }

    public function test_any_line(): void
    {
        // Vitória por linha horizontal
        $drawn = [1, 16, 31, 46, 61];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'any_line'));

        // Vitória por linha vertical
        $drawn = [1, 2, 3, 4, 5];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'any_line'));

        // Vitória por diagonal principal
        $drawn = [1, 17, 49, 65];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'any_line'));

        // Vitória por diagonal secundária
        $drawn = [61, 47, 19, 5];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'any_line'));

        // Nenhuma linha completa
        $this->assertFalse($this->validator->validate($this->card(), [1, 2, 3], 'any_line'));
    }

    public function test_free_space_counts_as_filled(): void
    {
        // A casa livre (null) no centro deve contar como preenchida automaticamente
        // em todas as regras de linha

        // Linha horizontal central (row 2): 3, 18, null, 48, 63 -> precisa apenas de 3, 18, 48, 63
        $drawn = [3, 18, 48, 63];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'one_line'));
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'any_line'));

        // Linha vertical central (col 2): 31, 32, null, 34, 35 -> precisa apenas de 31, 32, 34, 35
        $drawn = [31, 32, 34, 35];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'vertical_line'));
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'any_line'));

        // Diagonal principal: 1, 17, null, 49, 65 -> precisa apenas de 1, 17, 49, 65
        $drawn = [1, 17, 49, 65];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'diagonal_line'));
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'any_line'));

        // Diagonal secundária: 61, 47, null, 19, 5 -> precisa apenas de 61, 47, 19, 5
        $drawn = [61, 47, 19, 5];
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'diagonal_line'));
        $this->assertTrue($this->validator->validate($this->card(), $drawn, 'any_line'));

        // Cartela cheia: a casa livre conta como preenchida
        $all = [1, 2, 3, 4, 5, 16, 17, 18, 19, 20, 31, 32, 34, 35, 46, 47, 48, 49, 50, 61, 62, 63, 64, 65];
        $this->assertTrue($this->validator->validate($this->card(), $all, 'full_card'));
    }

    public function test_missing_counts_for_new_rules(): void
    {
        // vertical_line
        // Coluna N (índice 2) tem casa livre: 31, 32, null, 34, 35 -> 4 números válidos
        // Com [31, 32] sorteados, faltam 34, 35 = 2
        $this->assertEquals(2, $this->validator->missingCount($this->card(), [31, 32], 'vertical_line'));
        // Melhor coluna é N (tem casa livre): 4 números
        $this->assertEquals(4, $this->validator->missingCount($this->card(), [], 'vertical_line'));

        // diagonal_line
        // Diagonal principal: 1, 17, null, 49, 65 -> 4 números válidos
        // Com [1, 17] sorteados, faltam 49, 65 = 2
        $this->assertEquals(2, $this->validator->missingCount($this->card(), [1, 17], 'diagonal_line'));
        // Melhor diagonal tem 4 números (excluindo null)
        $this->assertEquals(4, $this->validator->missingCount($this->card(), [], 'diagonal_line'));

        // any_line
        // Linha horizontal 0: 1, 16, 31, 46, 61 -> com [1, 16, 31, 46] falta 61 = 1
        $this->assertEquals(1, $this->validator->missingCount($this->card(), [1, 16, 31, 46], 'any_line'));
        // Coluna vertical 0: 1, 2, 3, 4, 5 -> com [1, 2, 3, 4] falta 5 = 1
        $this->assertEquals(1, $this->validator->missingCount($this->card(), [1, 2, 3, 4], 'any_line'));
    }
}
