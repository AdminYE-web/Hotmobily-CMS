<?php

namespace App\Support;

use App\Models\ProductPriceRuleTier;
use Illuminate\Support\Facades\Validator;

class ProductDetailsPriceContent
{
    public static function normalize(array $content): array
    {
        $data = Validator::make([
            'price_table_enabled' => $content['price_table_enabled'] ?? false,
            'price_table_title' => array_key_exists('price_table_title', $content)
                ? ($content['price_table_title'] ?? '')
                : '製作単価目安（税込）',
            'price_table_columns' => $content['price_table_columns'] ?? [],
        ], [
            'price_table_enabled' => ['required', 'boolean'],
            'price_table_title' => ['nullable', 'string', 'max:255'],
            'price_table_columns' => ['array', 'max:12'],
            'price_table_columns.*' => ['array'],
            'price_table_columns.*.quantity' => ['required', 'string', 'max:100'],
            'price_table_columns.*.price' => ['required_without:price_table_columns.*.price_rule_id', 'nullable', 'string', 'max:100'],
            'price_table_columns.*.suffix' => ['nullable', 'string', 'max:100'],
            'price_table_columns.*.secondary_price' => ['nullable', 'string', 'max:100'],
            'price_table_columns.*.price_rule_id' => ['nullable', 'integer', 'min:1'],
            'price_table_columns.*.price_quantity' => ['required_with:price_table_columns.*.price_rule_id', 'nullable', 'integer', 'between:1,1000000000'],
            'price_table_columns.*.price_display_format' => ['nullable', 'in:stacked,unit_inline'],
        ])->validate();

        if ($data['price_table_enabled']) {
            Validator::make($data, ['price_table_columns' => ['required', 'array', 'min:1']])->validate();
        }

        return [
            'price_table_enabled' => (bool) $data['price_table_enabled'],
            'price_table_title' => trim($data['price_table_title'] ?? ''),
            'price_table_columns' => array_values(array_map(fn (array $column): array => [
                'quantity' => trim($column['quantity']),
                'price' => trim($column['price'] ?? ''),
                'suffix' => trim($column['suffix'] ?? ''),
                ...(! empty($column['secondary_price']) ? ['secondary_price' => trim($column['secondary_price'])] : []),
                ...(! empty($column['price_rule_id']) ? [
                    'price_rule_id' => (int) $column['price_rule_id'],
                    'price_quantity' => (int) $column['price_quantity'],
                    'price_display_format' => $column['price_display_format'] ?? 'stacked',
                ] : []),
            ], $data['price_table_columns'])),
        ];
    }

    public static function displayColumn(array $column, array $tiersByRule): array
    {
        if (empty($column['price_rule_id'])) {
            return $column;
        }

        $tier = CustomTablePrices::amountsForQuantity(
            $tiersByRule[$column['price_rule_id']] ?? [],
            (int) ($column['price_quantity'] ?? 0),
        );
        if ($tier === null) {
            return array_replace($column, ['price' => '—', 'suffix' => '', 'secondary_price' => '']);
        }

        $quantity = (int) $column['price_quantity'];
        $fixed = isset($tier['max_quantity']);
        $beforeTax = CustomTablePrices::formatAmount($fixed
            ? ProductPriceRuleTier::totalForQuantity($tier, $quantity, false) : (float) $tier['unit_price']);
        $withTax = $fixed ? ProductPriceRuleTier::totalForQuantity($tier, $quantity, true) : (float) $tier['unit_price_with_tax'];
        $inline = ($column['price_display_format'] ?? null) === 'unit_inline';

        return array_replace($column, [
            'price' => CustomTablePrices::formatAmount($withTax),
            'suffix' => $inline ? '円' : (($column['suffix'] ?? '') ?: '円'),
            'secondary_price' => $inline ? '（税抜'.$beforeTax.'円）' : $beforeTax.'円（税抜）',
        ]);
    }
}
