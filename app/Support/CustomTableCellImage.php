<?php

namespace App\Support;

class CustomTableCellImage
{
    public const DEFAULT_LABEL = 'MORE';

    public static function label(mixed $value): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, 40) : '';
    }

    public static function url(mixed $value): string
    {
        $url = is_string($value) ? trim($value) : '';
        if ($url === '' || strlen($url) > 2000 || preg_match('/[\x00-\x20\\\\]/', $url)) {
            return '';
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        return filter_var($url, FILTER_VALIDATE_URL)
            && in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true)
                ? $url
                : '';
    }
}
