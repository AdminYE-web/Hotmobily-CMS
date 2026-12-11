<h1>ご注文ありがとうございます</h1>
<p>{{ $customer['name'] }} 様</p>
<p>ご注文番号 {{ $reference }}</p>
@include('products.partials.cart-items')
<p>カート合計(税込) {{ number_format($items->sum('quote.total')) }}円</p>
