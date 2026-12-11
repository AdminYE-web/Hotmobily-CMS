<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    public const DEFAULT_META_ROBOTS = 'index,follow';

    public const META_ROBOTS_OPTIONS = [self::DEFAULT_META_ROBOTS, 'noindex,nofollow'];

    protected $fillable = [
        'name',
        'slug',
        'product_code',
        'product_layout_id',
        'status',
        'price_display_type',
        'unit_surcharge',
        'order_flow',
        'shipping_fee',
        'shipping_free_minimum',
        'meta_title',
        'meta_keywords',
        'meta_description',
        'meta_robots',
        'canonical_url',
        'structured_data',
        'preview_summary_custom_rows',
        'pdf_price_summary_fields',
        'show_notice',
        'notice_text',
        'complete_head_text',
    ];

    protected $casts = [
        'show_notice' => 'boolean',
        'unit_surcharge' => 'integer',
        'shipping_fee' => 'integer',
        'shipping_free_minimum' => 'integer',
        'structured_data' => 'array',
        'preview_summary_custom_rows' => 'array',
        'pdf_price_summary_fields' => 'array',
    ];


    public function layout(): BelongsTo
    {
        return $this->belongsTo(
            ProductLayout::class,
            'product_layout_id'
        );
    }


    public function page(): HasOne
    {
        return $this->hasOne(
            ProductPage::class
        );
    }

    public function sideMenuItem(): HasOne
    {
        return $this->hasOne(ProductSideMenuItem::class);
    }

    public function optionGroupAssignments(): HasMany
    {
        return $this->hasMany(ProductOptionGroup::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function optionSteps(): HasMany
    {
        return $this->hasMany(ProductOptionStep::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function pdfSummaryCustomRows(): HasMany
    {
        return $this->hasMany(ProductPdfSummaryCustomRow::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function confirmSummaryCustomRows(): HasMany
    {
        return $this->hasMany(ProductConfirmSummaryCustomRow::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function completeSummaryCustomRows(): HasMany
    {
        return $this->hasMany(ProductCompleteSummaryCustomRow::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
