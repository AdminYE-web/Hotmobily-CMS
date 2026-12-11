<?php

namespace App\Support;

use Illuminate\Support\Collection;

class OrderSummaryFields
{
    public static function detailedPreviewRows(array $rows): Collection
    {
        return collect($rows)->sortBy('sort_order')
            ->filter(static fn (array $row): bool => ! array_key_exists('detail_sort_order', $row) || $row['detail_sort_order'] !== null)
            ->map(static fn (array $row): array => array_replace($row, [
                'sort_order' => $row['detail_sort_order'] ?? PHP_INT_MAX,
            ]));
    }

    public static function appendPreviewRows(array $rows, array $previewRows, string $valueKey = 'value'): array
    {
        $labels = collect($rows)->pluck('label')->map(static fn ($label) => trim((string) $label))->flip();

        foreach (collect($previewRows)->sortBy('sort_order') as $row) {
            $label = trim($row['label']);
            if ($labels->has($label)) {
                continue;
            }
            $rows[] = ['key' => $row['key'], 'label' => $label, $valueKey => $row['content'], 'sort_order' => $row['sort_order']];
        }

        return $rows;
    }

    public static function build(Collection $groups, string $showKey, string $sortKey, string $labelKey, ?string $sourceKey = null): Collection
    {
        return $groups
            ->flatMap(static function (array $group) use ($showKey, $sortKey, $labelKey, $sourceKey): array {
                $optionFields = $group['display_type'] === 'switch'
                    ? collect($group['options'] ?? [])
                        ->filter(static fn (array $option): bool => !empty($option[$showKey]))
                        ->sortBy($sortKey)
                        ->map(static fn (array $option): array => [
                            'key' => 'option-'.$option['id'],
                            'group_id' => $group['id'],
                            'option_id' => $option['id'],
                            'sort_order' => (int) ($option[$sortKey] ?? 0),
                            'label' => ($option[$labelKey] ?? '') !== '' ? $option[$labelKey] : $option['name'],
                            'price_option_id' => $sourceKey !== null
                                ? (($option[$sourceKey] ?? null) !== null ? (int) $option[$sourceKey] : (int) $option['id'])
                                : null,
                        ])
                        ->values()
                    : collect();

                if ($optionFields->isNotEmpty()) {
                    return $optionFields->all();
                }

                if (!empty($group[$showKey])) {
                    return [[
                        'key' => 'group-'.$group['id'],
                        'group_id' => $group['id'],
                        'option_id' => null,
                        'sort_order' => (int) ($group[$sortKey] ?? 0),
                        'label' => ($group[$labelKey] ?? '') !== '' ? $group[$labelKey] : $group['name'],
                        'price_option_id' => $sourceKey !== null && ($group[$sourceKey] ?? null) !== null
                            ? (int) $group[$sourceKey]
                            : null,
                    ]];
                }

                return [];
            })
            ->sortBy('sort_order')
            ->values();
    }
}
