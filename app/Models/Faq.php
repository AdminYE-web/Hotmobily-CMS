<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Faq extends Model
{
    protected $table = 'faq';

    protected $fillable = [
        'category_id', 'faq_name', 'product_key', 'product_link',
        'product_link_text', 'sort_order', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(FaqCategory::class, 'category_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(FaqDetail::class, 'faq_id');
    }

    public function scopeForCategory(Builder $query, string $category): Builder
    {
        return $query->whereIn('category_id', FaqCategory::query()
            ->where('url', $category.'.php')->select('id'));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function getMaterialAttribute(): ?string
    {
        return $this->product_key;
    }

    public function getQuestionNameAttribute(): ?string
    {
        return $this->faq_name;
    }
}
