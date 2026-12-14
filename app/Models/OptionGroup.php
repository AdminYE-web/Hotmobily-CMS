<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OptionGroup extends Model
{
    protected $fillable = [
        'group_code',
        'group_name',
        'display_type',
        'color_card_columns',
        'image_grid_show_name',
        'image_grid_layout',
        'description',
        'help_text',
        'remark_text',
        'is_main_price_group',
        'is_required',
        'show_in_order_summary',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'color_card_columns' => 'integer',
            'image_grid_show_name' => 'boolean',
            'new_product_defaults' => 'array',
            'is_main_price_group' => 'boolean',
            'is_required' => 'boolean',
            'show_in_order_summary' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function productOptions(): HasMany
    {
        return $this->hasMany(ProductOption::class)
            ->orderBy('option_name');
    }
}
