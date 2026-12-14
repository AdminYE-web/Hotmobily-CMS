<?php

namespace App\Models;

use App\Support\RichTextSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaqDetail extends Model
{
    protected $table = 'faq_details';

    protected $fillable = ['faq_id', 'question', 'answer', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    public function faq(): BelongsTo
    {
        return $this->belongsTo(Faq::class, 'faq_id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereNotNull('question')->where('question', '<>', '');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function formattedQuestion(): string
    {
        $question = preg_replace('~<br\b[^>]*>|</(?:p|div|li)\s*>[ \t]*(?:\r?\n)?~i', "\n", (string) $this->question);
        $text = html_entity_decode(strip_tags($question), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(str_replace("\u{00A0}", ' ', $text));
    }

    public function formattedAnswer(): string
    {
        return app(RichTextSanitizer::class)->sanitize($this->answer) ?? '';
    }
}
