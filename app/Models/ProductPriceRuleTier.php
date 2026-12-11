<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPriceRuleTier extends Model
{
    protected $fillable = [
        'product_price_rule_id',
        'quantity',
        'max_quantity',
        'unit_price',
        'unit_price_with_tax',
        'is_display',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'max_quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'unit_price_with_tax' => 'decimal:2',
            'is_display' => 'boolean',
        ];
    }

    public function displayPrices(): array
    {
        return [
            'quantity' => (int) $this->quantity,
            'max_quantity' => $this->max_quantity,
            'unit_price' => (float) $this->unit_price,
            'unit_price_with_tax' => (float) $this->unit_price_with_tax,
            'is_display' => (bool) $this->is_display,
        ];
    }

    public static function totalForQuantity(array $tier, int $quantity, bool $withTax): float
    {
        $price = (float) $tier[$withTax ? 'unit_price_with_tax' : 'unit_price'];
        return isset($tier['max_quantity']) ? $price : $price * $quantity;
    }

    public static function matchingTier(array $tiers, int $quantity, bool $allowDisplayFallback = true): ?array
    {
        $tiers = collect($tiers)->filter(static fn (array $tier): bool => $tier['quantity'] > 0);
        $fixed = $tiers->whereNotNull('max_quantity');
        $unit = $tiers->whereNull('max_quantity');

        return $fixed->where('quantity', '<=', $quantity)->where('max_quantity', '>=', $quantity)->sortByDesc('quantity')->first()
            ?? $unit->where('quantity', '<=', $quantity)->sortByDesc('quantity')->first()
            ?? ($allowDisplayFallback && $fixed->isEmpty() ? ($unit->firstWhere('is_display', true) ?? $unit->first()) : null);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(ProductPriceRule::class, 'product_price_rule_id');
    }
}
