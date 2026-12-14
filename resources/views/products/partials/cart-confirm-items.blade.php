@php
    $grandRows = $cartItems->values()->map(static fn ($item, $index) => [
        'label' => 'ご注文製品-'.($index + 1), 'value' => $formatAmount($item->quote['subtotal'] - $item->quote['discount']),
    ])->all();
    $grandRows[] = ['label' => '送料計', 'value' => $formatAmount($cartItems->sum('quote.shipping'))];
    if ($cartItems->contains(fn ($item) => $item->quote['tax'] !== null)) {
        $grandRows[] = ['label' => '消費税(10%)', 'value' => $formatAmount($cartItems->sum('quote.tax'))];
    }
    $grandRows[] = ['label' => '合計(税込)', 'value' => $formatAmount($cartItems->sum('quote.total'))];
    $grandRows[] = ['label' => 'ご注文製品の写真・動画掲載', 'value' => $showcaseLabel];
@endphp

@foreach ($cartItems as $item)
    @php
        $specRows = [
            ['label' => 'ご注文商品', 'value' => $item->product_name],
            ...$item->confirmSummary,
        ];
        if (!collect($item->confirmSummary)->contains('is_quantity', true)) {
            $specRows[] = ['label' => 'ご注文本数', 'value' => number_format($item->quantity).'本'];
        }
        $systemPriceRows = collect($item->priceRows)->keyBy('kind');
        $priceRows = collect([$systemPriceRows['product'], ...$item->confirmCharges, $systemPriceRows['subtotal']])
            ->map(static fn ($row) => ['label' => $row['label'], 'value' => $formatAmount($row['amount'])])
            ->values()->all();
        $priceRows[] = ['label' => 'お値引き', 'value' => $formatAmount($item->quote['discount'])];
        $priceRows[] = ['label' => '値引き後価格', 'value' => $formatAmount($item->quote['subtotal'] - $item->quote['discount']), 'emphasis' => true];
    @endphp
    <section>
        <h3 class="cart-confirm-item-title">ご注文製品-{{ $loop->iteration }}</h3>
        <div class="cart-confirm-pair">
            @include('products.partials.cart-confirm-table', ['rows' => $specRows])
            @include('products.partials.cart-confirm-table', ['rows' => $priceRows, 'amounts' => true])
        </div>
        <h3 class="confirm-title red">ご入稿データ</h3>
        @include('products.partials.cart-confirm-table', ['rows' => [
            ['label' => 'お客様ご入稿データ', 'value' => implode('、', array_column($item->files, 'name')) ?: '-'],
            ['label' => 'ご入稿デザイン番号', 'value' => $item->design_number ?? '-'],
        ]])
    </section>
@endforeach

@include('products.partials.cart-confirm-table', ['rows' => $grandRows])
