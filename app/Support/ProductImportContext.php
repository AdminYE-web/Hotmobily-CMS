<?php

namespace App\Support;

use Illuminate\Http\Request;

class ProductImportContext
{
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
