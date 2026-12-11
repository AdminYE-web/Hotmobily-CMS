@foreach ($items as $id => $item)
    <section style="margin: 12px 0; padding: 12px; border: 1px solid #ccc;">
        <h3>{{ $loop->iteration }}. {{ $item->product_name }}</h3>
        @if ($item->error)
            <p class="red" role="alert">{{ $item->error }}</p>
        @else
            <table style="width: 100%; border-collapse: collapse;">
                <tbody>
                    @foreach ($item->summary as $field)
                        <tr><th style="text-align: left;">{{ $field['label'] }}</th><td>{{ $field['value'] }}</td></tr>
                    @endforeach
                    <tr><th style="text-align: left;">ご注文本数</th><td>{{ number_format($item->quantity) }}</td></tr>
                    @foreach ($item->priceRows as $row)
                        <tr><th style="text-align: left;">{{ $row['label'] }}</th><td>{{ number_format($row['amount']) }}円</td></tr>
                    @endforeach
                    @if ($item->files)
                        <tr><th style="text-align: left;">入稿ファイル</th><td>{{ implode('、', array_column($item->files, 'name')) }}</td></tr>
                    @endif
                </tbody>
            </table>
        @endif
    </section>
@endforeach
