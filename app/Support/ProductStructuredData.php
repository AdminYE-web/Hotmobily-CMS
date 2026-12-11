<?php

namespace App\Support;

use Closure;
use JsonException;

class ProductStructuredData
{
    public static function rules(): array
    {
        return [
            'structured_data' => ['nullable', 'array:mode,breadcrumbs,product,json'],
            'structured_data.mode' => ['required_with:structured_data', 'in:manual,json'],
            'structured_data.breadcrumbs' => ['exclude_unless:structured_data.mode,manual', 'nullable', 'array', 'list', 'max:50'],
            'structured_data.breadcrumbs.*' => ['array:name,url', 'required'],
            'structured_data.breadcrumbs.*.name' => ['required', 'string', 'max:255'],
            'structured_data.breadcrumbs.*.url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'structured_data.product' => ['exclude_unless:structured_data.mode,manual', 'nullable', 'array:name,review,aggregate_rating'],
            'structured_data.product.name' => ['required_with:structured_data.product', 'string', 'max:255'],
            'structured_data.product.review' => ['nullable', 'array:author,rating,body'],
            'structured_data.product.review.author' => ['required_with:structured_data.product.review', 'string', 'max:255'],
            'structured_data.product.review.rating' => ['required_with:structured_data.product.review', 'numeric', 'between:1,5'],
            'structured_data.product.review.body' => ['nullable', 'string', 'max:5000'],
            'structured_data.product.aggregate_rating' => ['nullable', 'array:rating,review_count'],
            'structured_data.product.aggregate_rating.rating' => ['required_with:structured_data.product.aggregate_rating', 'numeric', 'between:1,5'],
            'structured_data.product.aggregate_rating.review_count' => ['required_with:structured_data.product.aggregate_rating', 'integer', 'min:1'],
            'structured_data.json' => [
                'exclude_unless:structured_data.mode,json', 'nullable', 'bail', 'string', 'max:50000',
                static function (string $attribute, string $value, Closure $fail): void {
                    if (self::parseJson($value) === null) {
                        $fail('Enter a valid JSON object or an array of JSON objects.');
                    }
                },
            ],
        ];
    }

    public static function schema(?array $settings): object|array|null
    {
        if (($settings['mode'] ?? null) === 'json') {
            return self::parseJson($settings['json'] ?? '');
        }

        $breadcrumbs = array_values($settings['breadcrumbs'] ?? []);

        $breadcrumbSchema = $breadcrumbs === [] ? null : [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(static fn (array $breadcrumb, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $breadcrumb['name'],
                'item' => $breadcrumb['url'],
            ], $breadcrumbs, array_keys($breadcrumbs)),
        ];

        $product = self::productSchema($settings['product'] ?? []);

        return $breadcrumbSchema && $product ? [$breadcrumbSchema, $product] : ($breadcrumbSchema ?? $product);
    }

    private static function productSchema(array $product): ?array
    {
        if (empty($product['name'])) {
            return null;
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product['name'],
        ];
        if ($review = $product['review'] ?? null) {
            $schema['review'] = [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $review['author']],
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (float) $review['rating']],
            ];
            if (filled($review['body'] ?? null)) {
                $schema['review']['reviewBody'] = $review['body'];
            }
        }
        if ($rating = $product['aggregate_rating'] ?? null) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (float) $rating['rating'],
                'reviewCount' => (int) $rating['review_count'],
            ];
        }

        return $schema;
    }

    private static function parseJson(string $json): object|array|null
    {
        try {
            $data = json_decode($json, false, 128, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_object($data) || (is_array($data) && count(array_filter($data, 'is_object')) === count($data))
            ? $data
            : null;
    }
}
