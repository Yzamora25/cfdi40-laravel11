<?php

namespace App\Services\Cfdi;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class CfdiCalculator
{
    public function calculate(array $data): array
    {
        $subtotal = BigDecimal::zero();
        $totalTaxes = BigDecimal::zero();

        $concepts = [];

        foreach ($data['conceptos'] as $concept) {
            $quantity = BigDecimal::of($concept['cantidad']);
            $unitValue = BigDecimal::of($concept['valorUnitario']);
            $taxRate = BigDecimal::of($concept['iva']);

            $amount = $quantity
                ->multipliedBy($unitValue)
                ->toScale(6, RoundingMode::HALF_UP);

            $base = $amount;

            $tax = $base
                ->multipliedBy($taxRate)
                ->toScale(6, RoundingMode::HALF_UP);

            $subtotal = $subtotal->plus($amount);
            $totalTaxes = $totalTaxes->plus($tax);

            $concepts[] = [
                ...$concept,
                'importeCalculado' => (string) $amount,
                'baseCalculada' => (string) $base,
                'tasaIva' => (string) $taxRate->toScale(6, RoundingMode::HALF_UP),
                'ivaCalculado' => (string) $tax,
            ];
        }

        $subtotalCurrency = $subtotal
            ->toScale(2, RoundingMode::HALF_UP);

        $taxesCurrency = $totalTaxes
            ->toScale(2, RoundingMode::HALF_UP);

        $total = $subtotalCurrency
            ->plus($taxesCurrency)
            ->toScale(2, RoundingMode::HALF_UP);

        return [
            'conceptos' => $concepts,
            'subtotalRaw' => (string) $subtotal,
            'totalTaxesRaw' => (string) $totalTaxes,
            'subtotal' => (string) $subtotalCurrency,
            'totalTaxes' => (string) $taxesCurrency,
            'total' => (string) $total,
        ];
    }
}
