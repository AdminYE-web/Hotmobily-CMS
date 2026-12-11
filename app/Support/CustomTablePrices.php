<?php

namespace App\Support;

use App\Models\ProductPriceRule;
use App\Models\ProductPriceRuleTier;
use Illuminate\Support\Facades\Schema;

class CustomTablePrices
{
    public static function editorRules(int $productId): array
    {
        if (! Schema::hasTable('product_price_rules') || ! Schema::hasTable('product_price_rule_tiers')
            || ! Schema::hasTable('product_price_rule_conditions')) {
            return [];
        }

        return ProductPriceRule::query()->where('product_id', $productId)
            ->with(['conditions.productOption:id,option_name', 'tiers'])
            ->orderBy('rule_name')->orderBy('id')
            ->get()->map(static function (ProductPriceRule $rule): array {
                $conditions = $rule->conditions->pluck('productOption.option_name')->filter()->implode(' / ');

                return [
                    'id' => $rule->id,
                    'label' => $conditions === '' ? $rule->rule_name : $rule->rule_name.' | '.$conditions,
                    'tiers' => $rule->tiers->mapWithKeys(static fn ($tier): array => [
                        $tier->quantity => $tier->displayPrices(),
                    ])->all(),
                ];
            })->all();
    }

    public static function amountsForQuantity(array $tiers, int $quantity): ?array
    {
        return ProductPriceRuleTier::matchingTier(
            array_filter($tiers, static fn (array $tier): bool => $tier['quantity'] <= $quantity),
            $quantity,
        );
    }

    public static function formatAmount(float $amount): string
    {
        return rtrim(rtrim(number_format($amount, 2), '0'), '.');
    }

    public static function forQuantity(array $tiers, int $quantity, string $format = 'detailed', string $tax = 'with_tax'): ?string
    {
        $tier = self::amountsForQuantity($tiers, $quantity);
        if ($tier === null) {
            return null;
        }

        $fixedTotal = isset($tier['max_quantity']);
        $unitPrice = (float) $tier['unit_price'];
        $unitPriceWithTax = (float) $tier['unit_price_with_tax'];
        $totalWithTax = ProductPriceRuleTier::totalForQuantity($tier, $quantity, true);
        $totalBeforeTax = ProductPriceRuleTier::totalForQuantity($tier, $quantity, false);
        $yen = static fn (float $amount): string => self::formatAmount($amount).'円';

        if (in_array($format, ['unit_inline', 'unit_two_lines'], true)) {
            $withTax = $yen($fixedTotal ? $totalWithTax : $unitPriceWithTax);
            $beforeTax = $yen($fixedTotal ? $totalBeforeTax : $unitPrice);

            return $format === 'unit_two_lines'
                ? $withTax."\n".$beforeTax.'（税抜）'
                : $withTax.'（税抜'.$beforeTax.'）';
        }

        if ($format === 'total_and_unit') {
            $unit = $tax === 'without_tax' ? $unitPrice : $unitPriceWithTax;
            $total = '¥'.self::formatAmount($tax === 'without_tax' ? $totalBeforeTax : $totalWithTax);

            return $fixedTotal ? $total : $total."\n@¥".self::formatAmount($unit);
        }

        return implode("\n", [
            $yen($totalWithTax),
            $fixedTotal ? '-' : $yen($unitPriceWithTax),
            $yen($totalBeforeTax).'(税抜)',
            $fixedTotal ? '-' : $yen($unitPrice).'(税抜)',
        ]);
    }
}
