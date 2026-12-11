<?php

namespace App\Support;

class OptionCardGridPrice
{
    public static function forDisplay(string $price): array
    {
        $normalized = trim(strtr(mb_convert_kana($price, 'ns', 'UTF-8'), [
            '＋' => '+', '－' => '-', '，' => ',', '￥' => '¥', '（' => '(', '）' => ')',
        ]));

        if (! preg_match('/^([+-]?)\s*¥?\s*([0-9]+|[0-9]{1,3}(?:,[0-9]{3})+)\s*円?\s*(?:\(税抜\))?$/u', $normalized, $match)) {
            return ['base' => trim($price), 'with_tax' => null];
        }

        $digits = str_replace(',', '', $match[2]);
        if (strlen($digits) > 12) {
            return ['base' => trim($price), 'with_tax' => null];
        }

        $base = (int) ($match[1].$digits);
        $withTax = $base + (int) floor($base / 10);

        return [
            'base' => self::formatYen($base).'（税抜）',
            'with_tax' => self::formatYen($withTax).'（税込）',
        ];
    }

    private static function formatYen(int $price): string
    {
        return ($price >= 0 ? '+' : '').number_format($price).'円';
    }
}
