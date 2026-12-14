<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ImageCampaign
{
    private const FORMAT = 'Y-m-d\TH:i';

    public static function normalize(array $content): array
    {
        $enabled = filter_var($content['campaign_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $dates = Validator::make([
            'campaign_starts_at' => ($content['campaign_starts_at'] ?? '') === '' ? null : $content['campaign_starts_at'],
            'campaign_ends_at' => ($content['campaign_ends_at'] ?? '') === '' ? null : $content['campaign_ends_at'],
        ], [
            'campaign_starts_at' => [Rule::requiredIf($enabled), 'nullable', 'date_format:'.self::FORMAT],
            'campaign_ends_at' => [
                Rule::requiredIf($enabled), 'nullable', 'date_format:'.self::FORMAT,
                ...($enabled ? ['after:campaign_starts_at'] : []),
            ],
        ])->validate();

        return ['campaign_enabled' => $enabled] + $dates;
    }

    public static function isVisible(array $content): bool
    {
        if (empty($content['campaign_enabled'])) {
            return true;
        }

        $now = now()->format(self::FORMAT);

        return isset($content['campaign_starts_at'], $content['campaign_ends_at'])
            && $content['campaign_starts_at'] <= $now
            && $now < $content['campaign_ends_at'];
    }
}
