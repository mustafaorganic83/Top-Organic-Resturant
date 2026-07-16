<?php

namespace App\Services;

use App\Models\Branch;

class TaxService
{
    /**
     * Calculate tax for an amount
     */
    public function calculateTax(float $amount, string $branchId): array
    {
        $branch = Branch::find($branchId);
        
        if (!$branch) {
            return [
                'tax_amount' => 0,
                'tax_rate' => 0,
                'breakdown' => [],
            ];
        }

        // Get tax configuration from branch settings
        $taxConfig = $branch->tax_settings ?? $this->getDefaultIraqiTaxConfig();

        $taxes = [];
        $totalTax = 0;

        foreach ($taxConfig['taxes'] as $tax) {
            if (!$tax['enabled']) {
                continue;
            }

            $taxAmount = $amount * ($tax['rate'] / 100);
            
            $taxes[] = [
                'name' => $tax['name'],
                'rate' => $tax['rate'],
                'amount' => round($taxAmount, 2),
            ];

            $totalTax += $taxAmount;
        }

        return [
            'tax_amount' => round($totalTax, 2),
            'tax_rate' => $taxConfig['total_rate'] ?? 0,
            'breakdown' => $taxes,
        ];
    }

    /**
     * Get default Iraqi tax configuration
     */
    protected function getDefaultIraqiTaxConfig(): array
    {
        return [
            'total_rate' => 0, // Iraq typically has 0% sales tax for restaurants
            'taxes' => [
                [
                    'name' => 'VAT',
                    'name_ar' => 'ضريبة القيمة المضافة',
                    'rate' => 0,
                    'enabled' => false,
                ],
            ],
        ];
    }

    /**
     * Calculate service charge
     */
    public function calculateServiceCharge(float $amount, float $rate, bool $isTaxable = false): array
    {
        $serviceCharge = $amount * ($rate / 100);

        return [
            'amount' => round($serviceCharge, 2),
            'rate' => $rate,
            'is_taxable' => $isTaxable,
        ];
    }
}
