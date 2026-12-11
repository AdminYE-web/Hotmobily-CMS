@php
    $priceRuleTiers = array_column($orderPricing['product_rules'] ?? [], 'tiers', 'id');
@endphp
<div class="product-details-price-summary">
    @if(trim((string) ($content['price_table_title'] ?? '製作単価目安（税込）')) !== '')
        <p class="product-details-price-title">{{ $content['price_table_title'] ?? '製作単価目安（税込）' }}</p>
    @endif
    <div class="product-details-price-scroll" tabindex="0" role="region" aria-label="{{ $content['price_table_title'] ?? '製作単価目安（税込）' }}">
        <table class="product-details-price-table" style="min-width: {{ max(1, count($content['price_table_columns'] ?? [])) * 100 }}px">
            <thead><tr>
                @foreach($content['price_table_columns'] ?? [] as $priceColumn)
                    <th scope="col">{{ $priceColumn['quantity'] ?? '' }}</th>
                @endforeach
            </tr></thead>
            <tbody><tr>
                @foreach($content['price_table_columns'] ?? [] as $priceColumn)
                    @php
                        $priceColumn = \App\Support\ProductDetailsPriceContent::displayColumn($priceColumn, $priceRuleTiers);
                        $inline = !empty($priceColumn['price_rule_id']) && ($priceColumn['price_display_format'] ?? '') === 'unit_inline';
                    @endphp
                    <td><strong>{{ $priceColumn['price'] ?? '' }}</strong><span>{{ $priceColumn['suffix'] ?? '' }}</span>@if($inline && !empty($priceColumn['secondary_price']))<small class="product-details-price-secondary product-details-price-secondary--inline">{{ $priceColumn['secondary_price'] }}</small>
                        @elseif(!empty($priceColumn['secondary_price']))
                            <small class="product-details-price-secondary">{{ $priceColumn['secondary_price'] }}</small>
                        @endif
                    </td>
                @endforeach
            </tr></tbody>
        </table>
    </div>
</div>
