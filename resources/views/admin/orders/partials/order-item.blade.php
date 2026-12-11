<div class="card mb-2">
    @if (isset($cartLineNumber))
        <div class="card-header text-center">ご注文内容詳細 · Item {{ $cartLineNumber }}</div>
    @endif
    <div class="card-body table-responsive p-2">
        <table class="table table-bordered mb-0 admin-order-detail-table">
            <tbody>
                <tr>
                    <td class="td-left">No.</td>
                    <td class="td-right">
                        @if (isset($cartLineNumber))
                            {{ $cartOrderId }} : {{ $orderSubmission->legacy_product_detail_id ?: $summary->order_id }}
                        @else
                            {{ $summary->order_id }}
                        @endif
                    </td>
                </tr>
                @php
                    $strapType = $legacyLines->first()?->itemtype ?: ($summary->product ?: '-');
                @endphp
                <tr>
                    <td class="td-left">ストラップ紐の種類</td>
                    <td class="td-right">{{ $strapType }}</td>
                </tr>
                @if (isset($cartLineNumber))
                    <tr>
                        <td class="td-left">Quantity</td>
                        <td class="td-right">{{ number_format((int) $summary->quantity) }}</td>
                    </tr>
                @endif
                @foreach ($adminDetailSummaryRows as $row)
                    <tr>
                        <td class="td-left">{{ $row['label'] ?? '-' }}</td>
                        <td class="td-right">{{ $row['value'] ?? '-' }}</td>
                    </tr>
                @endforeach

                @if (isset($cartLineNumber))
                    <tr>
                        <td class="td-left">お客様ご入稿データ</td>
                        <td class="td-right">
                            @forelse ($orderSubmission->customer_files ?? [] as $file)
                                {{ $file['name'] ?? ($file['path'] ?? '-') }}<br>
                            @empty
                                -
                            @endforelse
                        </td>
                    </tr>
                @endif

                @php
                    $detailPriceRows = collect($adminDetailPriceRows);
                    if (isset($cartLineNumber)) {
                        if (!$detailPriceRows->contains('kind', 'discount')) {
                            $detailPriceRows->push(['label' => 'Discount Price', 'kind' => 'discount', 'amount' => $orderSubmission->discount_amount]);
                        }
                        $priceOrder = ['product' => -1, 'discount' => 1, 'subtotal' => 2, 'tax' => 3, 'shipping' => 4, 'total' => 5];
                        $detailPriceRows = $detailPriceRows->sortBy(static fn ($row) => $priceOrder[$row['kind'] ?? ''] ?? 0);
                    }
                @endphp
                @foreach ($detailPriceRows as $row)
                    @php
                        $priceValue = trim((string) ($row['value'] ?? ''));
                        $priceAmount = $row['amount'] ?? null;
                    @endphp
                    <tr>
                        <td class="td-left">{{ $row['label'] ?? '-' }}</td>
                        <td @class(['td-right', 'text-right' => !isset($cartLineNumber)])>
                            {{ $priceValue !== '' ? $priceValue : (is_numeric($priceAmount) ? number_format((float) $priceAmount) : '-') }}
                        </td>
                    </tr>
                @endforeach
                @if (isset($cartLineNumber) && !$detailPriceRows->contains('kind', 'total'))
                    <tr>
                        <td class="td-left">Total Price</td>
                        <td class="td-right">{{ number_format($summary->price) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

