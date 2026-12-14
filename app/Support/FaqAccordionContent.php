<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;

class FaqAccordionContent
{
    public const MAX_ITEMS = 50;

    public static function normalize(array $input): array
    {
        $data = Validator::make($input, [
            'items' => ['sometimes', 'array', 'max:'.self::MAX_ITEMS],
            'items.*' => ['array'],
            'items.*.question' => ['nullable', 'string', 'max:1000'],
            'items.*.short_answer' => ['nullable', 'string', 'max:2000'],
            'items.*.answer_html' => ['nullable', 'string', 'max:20000'],
        ])->validate();

        $sanitizer = new RichTextSanitizer;
        $items = [];
        foreach ($data['items'] ?? [] as $item) {
            $question = trim($item['question'] ?? '');
            $shortAnswer = trim($item['short_answer'] ?? '');
            $answer = $sanitizer->sanitize($item['answer_html'] ?? '') ?? '';
            if ($question === '' && $shortAnswer === '' && $answer === '') {
                continue;
            }

            $items[] = [
                'question' => $question,
                'short_answer' => $shortAnswer,
                'answer_html' => $answer,
            ];
        }

        return ['items' => $items];
    }
}
