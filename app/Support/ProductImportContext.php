<?php

namespace App\Support;

use Illuminate\Http\Request;

class ProductImportContext
{
    public static function isSourceImage(mixed $source): bool
    {
        if (! is_string($source) || strlen($source) > 2000 || preg_match('/[\x00-\x20\x7f\\\\]/', $source)) {
            return false;
        }

        $url = parse_url($source);

        return ($url['scheme'] ?? null) === 'https'
            && ($url['host'] ?? null) === 'hotmobily.jp'
            && ! isset($url['user']) && ! isset($url['pass']) && ! isset($url['port']);
    }

    public static function previewKey(Request $request, string $token): string
    {
        return 'product-import:'.$request->user()->getAuthIdentifier().':'.$token;
    }

    public static function layoutKey(Request $request, int $layoutId): string
    {
        return 'product-import-layout:'.$request->user()->getAuthIdentifier().':'.$layoutId;
    }

    public static function summary(array $draft): array
    {
        return [
            'source' => $draft['source'],
            'name' => $draft['name'],
            'components' => $draft['summary'],
            'review' => array_slice($draft['notes'], 0, 20),
        ];
    }
}
