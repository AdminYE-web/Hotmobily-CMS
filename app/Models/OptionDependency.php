<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OptionDependency extends Model
{
    protected $fillable = [
        'product_id',
        'trigger_product_option_id',
        'target_type',
        'target_product_option_id',
        'target_option_group_id',
        'action_type',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeApplicableTo(Builder $query, Product $product): Builder
    {
        return $query->where(fn (Builder $scope) => $scope
            ->whereNull('product_id')
            ->orWhere('product_id', $product->getKey()));
    }

    public function triggerOption(): BelongsTo
    {
        return $this->belongsTo(ProductOption::class, 'trigger_product_option_id');
    }

    public function targetOption(): BelongsTo
    {
        return $this->belongsTo(ProductOption::class, 'target_product_option_id');
    }

    public function targetGroup(): BelongsTo
    {
        return $this->belongsTo(OptionGroup::class, 'target_option_group_id');
    }
}
