<?php

namespace Tests\Unit;

use App\Services\Cfdi\CfdiCalculator;
use PHPUnit\Framework\TestCase;

class CfdiCalculatorTest extends TestCase
{
    private CfdiCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new CfdiCalculator();
    }

    public function test_it_calculates_expected_totals(): void
    {
        $result = $this->calculator->calculate($this->input());

        $this->assertSame('8026.46', $result['subtotal']);
        $this->assertSame('1284.23', $result['totalTaxes']);
        $this->assertSame('9310.69', $result['total']);
    }

    public function test_it_keeps_six_decimal_precision_for_concept_taxes(): void
    {
        $result = $this->calculator->calculate($this->input());

        $this->assertSame('367.401600', $result['conceptos'][0]['ivaCalculado']);
        $this->assertSame('890.784000', $result['conceptos'][1]['ivaCalculado']);
        $this->assertSame('26.048000', $result['conceptos'][2]['ivaCalculado']);
    }

    public function test_it_uses_amount_as_tax_base(): void
    {
        $result = $this->calculator->calculate($this->input());

        $this->assertSame('2296.260000', $result['conceptos'][0]['baseCalculada']);
        $this->assertSame('5567.400000', $result['conceptos'][1]['baseCalculada']);
        $this->assertSame('162.800000', $result['conceptos'][2]['baseCalculada']);
    }

    private function input(): array
    {
        return [
            'conceptos' => [
                [
                    'cantidad' => '1',
                    'valorUnitario' => '2296.26',
                    'iva' => '0.160000',
                ],
                [
                    'cantidad' => '1',
                    'valorUnitario' => '5567.40',
                    'iva' => '0.160000',
                ],
                [
                    'cantidad' => '1',
                    'valorUnitario' => '162.80',
                    'iva' => '0.160000',
                ],
            ],
        ];
    }
}
