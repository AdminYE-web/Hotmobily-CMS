<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;

class ProductFeaturesContent
{
    public const DEFAULT_NUMBER_COLOR = '#f7df00';

    public static function normalize(array $input): array
    {
        $input = array_replace(['number_color' => self::DEFAULT_NUMBER_COLOR, 'items' => []], $input);
        $safeUrl = static function (string $attribute, string $value, \Closure $fail): void {
            if (preg_match('/[\x00-\x20\\\\]/', $value) !== 1
                && ((str_starts_with($value, '/') && ! str_starts_with($value, '//'))
                    || (filter_var($value, FILTER_VALIDATE_URL)
                        && in_array(strtolower(parse_url($value, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true)))) {
                return;
            }

            $fail('Use a local path or an HTTP/HTTPS URL.');
        };

        $data = Validator::make($input, [
            'appearance' => ['sometimes', 'in:split,cards'],
            'number_color' => ['required', 'regex:/^#[0-9a-f]{6}$/iD'],
            'items' => ['present', 'array'],
            'items.*' => ['array'],
            'items.*.title' => ['nullable', 'string', 'max:255'],
            'items.*.alt' => ['nullable', 'string', 'max:500'],
            'items.*.image_url' => ['bail', 'nullable', 'string', 'max:2048', $safeUrl],
            'items.*.number_image_url' => ['bail', 'nullable', 'string', 'max:2048', $safeUrl],
            'items.*.label' => ['nullable', 'string', 'max:80'],
            'items.*.link_url' => ['bail', 'nullable', 'string', 'max:2048', $safeUrl],
            'items.*.description' => ['nullable', 'string', 'max:50000'],
        ])->validate();

        $sanitizer = new RichTextSanitizer;
        $items = [];
        foreach ($data['items'] as $item) {
            $title = trim($item['title'] ?? '');
            $alt = trim($item['alt'] ?? '');
            $image = trim($item['image_url'] ?? '');
            $numberImage = trim($item['number_image_url'] ?? '');
            $description = $sanitizer->sanitize($item['description'] ?? '') ?? '';

            if ($title !== '' || $image !== '' || $description !== '') {
                $feature = [
                    'title' => $title,
                    'alt' => $alt,
                    'image_url' => $image,
                    'number_image_url' => $numberImage,
                    'description' => $description,
                ];
                foreach (['label', 'link_url'] as $field) {
                    if (($value = trim($item[$field] ?? '')) !== '') {
                        $feature[$field] = $value;
                    }
                }
                $items[] = $feature;
            }
        }

        return [
            'number_color' => strtolower($data['number_color']),
            'items' => $items,
            ...(($data['appearance'] ?? '') === 'cards' ? ['appearance' => 'cards'] : []),
        ];
    }
}
