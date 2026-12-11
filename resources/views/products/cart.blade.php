@extends('layouts.product')

@section('head')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>カート情報 | Hotmobily</title>
    @include('partials.legacy-head-products')
    <style>
        .cart-page { padding: 4px 0; font-size: 14px; }
        .cart-page h2, .cart-page h3 { color: #d90000; font-size: 16px; margin: 0 0 4px; }
        .cart-item-table { width: 100%; border-collapse: collapse; margin: 0 0 16px; table-layout: fixed; }
        .cart-item-table th, .cart-item-table td { border: 1px solid #000; padding: 4px; overflow-wrap: anywhere; vertical-align: middle; }
        .cart-item-table th { width: 30%; background: #e8e8e8; text-align: left; font-weight: normal; }
        .cart-item-table .cart-item-actions { width: 60px; text-align: center; }
        .cart-item-actions a, .cart-item-actions button, .cart-actions a, .cart-actions button {
            box-sizing: border-box; display: inline-block; color: #fff; border: 0; border-radius: 5px;
            font: inherit; font-weight: bold; text-decoration: none; text-align: center; cursor: pointer;
        }
        .cart-item-actions a, .cart-item-actions button { padding: 7px 8px; margin: 2px; }
        .cart-item-actions a { background: #70b6ff; }
        .cart-item-actions button, .cart-actions .cart-purchase { background: #ed0000; }
        .cart-file-drop {
            position: relative; display: grid; align-content: center; gap: 8px; box-sizing: border-box;
            min-height: 204px; padding: 12px; text-align: center; border: 2px dashed #aaa; cursor: pointer;
        }
        .cart-file-drop:focus-within, .cart-file-drop.is-dragging { border-color: #277a9b; background: #eef7fc; }
        .cart-file-drop input { position: absolute; opacity: 0; inset: 0; width: 100%; height: 100%; cursor: pointer; }
        .cart-file-drop ul { margin: 0; padding: 0; list-style: none; overflow-wrap: anywhere; }
        .cart-warning { border: 2px solid #ed0000; padding: 10px; margin: 10px 0 15px; }
        .cart-actions { display: flex; flex-direction: column; align-items: flex-end; gap: 24px; }
        .cart-actions a, .cart-actions button { width: min(100%, 232px); padding: 12px 8px; background: #245c70; }
        .cart-actions button:disabled { background: #ddd; color: #555; cursor: default; }
        @media (max-width: 600px) {
            .cart-item-table th { width: 27%; }
            .cart-file-drop { min-height: 145px; }
            .cart-actions { gap: 12px; }
        }
    </style>
@endsection

@section('content')
    <main class="cart-page">
        <h2>カート情報</h2>
        @if (session('error') || $errors->any())
            <ul class="red" role="alert">
                @if (session('error'))
                    <li>{{ session('error') }}</li>
                @endif
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        <form action="{{ route('cart.checkout') }}" method="post" enctype="multipart/form-data">
            @csrf
            @forelse ($items as $id => $item)
                <table class="cart-item-table" aria-label="{{ $item->product_name }}">
                    <tbody>
                        <tr>
                            <th scope="row">ご注文商品</th>
                            <td>{{ $item->product_name }}</td>
                            <td class="cart-item-actions" rowspan="{{ $item->error ? 2 : count($item->summary) + 4 }}">
                                @if ($item->product)
                                    <a href="{{ route('products.show', ['productPath' => $item->product->slug, 'cart_item' => $id]) }}#order-form">編集</a>
                                @endif
                                <button type="submit" form="cart-remove-{{ $id }}">削除</button>
                            </td>
                        </tr>
                        @if ($item->error)
                            <tr><th scope="row">ご確認</th><td class="red">{{ $item->error }}</td></tr>
                        @else
                            @foreach ($item->summary as $field)
                                <tr><th scope="row">{{ $field['label'] }}</th><td>{{ $field['value'] }}</td></tr>
                            @endforeach
                            <tr><th scope="row">ご注文本数</th><td>{{ number_format($item->quantity) }}</td></tr>
                            <tr><th scope="row">合計(税込)</th><td>{{ number_format($item->quote['total']) }}円</td></tr>
                            <tr>
                                <th scope="row">入稿ファイル</th>
                                <td>
                                    <div class="cart-file-drop">
                                        <span>ここにファイルをドロップするか、スマホの場合ここをタップしてください。</span>
                                        <input type="file" name="cart_files[{{ $id }}][]" multiple aria-label="{{ $item->product_name }} 入稿ファイル"
                                            accept=".ai,.pdf,.doc,.xls,.jpeg,.jpg,.png,.psd,.zip,.eps">
                                        <ul data-cart-new-files aria-live="polite" hidden></ul>
                                    </div>
                                    @if ($item->files)
                                        <ul>
                                            @foreach ($item->files as $file)
                                                <li>{{ $file['name'] }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            @empty
                <p>カートに商品が入っていません。</p>
            @endforelse

            @if ($items->isNotEmpty())
                <h3>ご注文をお受けできない場合がございます。</h3>
                <p class="cart-warning">イラストや写真には著作権や肖像権があり、許可なく使用すると権利侵害となる可能性がございます。当店では、権利侵害のおそれがあるデザインの制作をお断りしております。特に、著名な作品を模したデザインは、1個のみ、自分用、無料配布などであっても正式な許可がない限り受け付けておりません。ご注文前に必ず確認をお願いいたします。</p>
            @endif
            <div class="cart-actions">
                @if ($items->isNotEmpty())
                    <button class="cart-purchase" type="submit" @disabled($items->contains(fn ($item) => $item->error !== null))>購入へ</button>
                @endif
                <a href="{{ route('home') }}">買い物を続ける</a>
            </div>
        </form>
        @foreach ($items as $id => $item)
            <form id="cart-remove-{{ $id }}" action="{{ route('cart.remove', ['item' => $id]) }}" method="post"
                onsubmit="return confirm('この商品をカートから削除しますか？');">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    </main>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.cart-file-drop').forEach(function (dropzone) {
            const input = dropzone.querySelector('input');
            const list = dropzone.querySelector('[data-cart-new-files]');
            input.addEventListener('change', function () {
                const names = Array.from(input.files, function (file) {
                    const item = document.createElement('li');
                    item.textContent = file.name;
                    return item;
                });
                list.replaceChildren(...names);
                list.hidden = names.length === 0;
            });
            dropzone.addEventListener('dragover', function (event) {
                event.preventDefault();
                dropzone.classList.add('is-dragging');
            });
            dropzone.addEventListener('dragleave', function () {
                dropzone.classList.remove('is-dragging');
            });
            dropzone.addEventListener('drop', function (event) {
                event.preventDefault();
                dropzone.classList.remove('is-dragging');
                if (!event.dataTransfer?.files.length) return;
                input.files = event.dataTransfer.files;
                input.dispatchEvent(new Event('change'));
            });
        });
    </script>
@endpush
