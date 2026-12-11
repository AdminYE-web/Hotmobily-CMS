@extends('admin.layouts.app')

@section('title', $summary->order_id.' | HMご注文')

@section('content')
    <div @class(['container-fluid table_php admin-order-detail-page', 'admin-cart-detail' => isset($cartItems)])>
        <a href="{{ route('admin.orders.index') }}" class="admin-order-back">← BACK</a>

        <div class="row admin-order-detail-columns">
            <div class="col-lg-6 p-2 pl-lg-0">
                @if (isset($cartItems))
                    @foreach ($cartItems as $item)
                        @include('admin.orders.partials.order-item', $item + ['cartLineNumber' => $loop->iteration, 'cartOrderId' => $summary->order_id])
                    @endforeach
                    <div class="card mb-2" aria-label="Cart totals">
                        <div class="card-body table-responsive p-2">
                            <table class="table table-bordered mb-0 admin-order-detail-table admin-cart-totals">
                                <tbody>
                                    <tr>
                                        <th scope="row">Shipping Price</th>
                                        <td>{{ number_format($summary->shipping) }}</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Total Price</th>
                                        <td>{{ number_format($summary->price) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    @include('admin.orders.partials.order-item')
                @endif

                <div class="card mb-2">
                    <div class="card-header text-center">ご注文内容詳細</div>
                    <div class="card-body table-responsive p-2">
                        <table class="table table-bordered mb-0 admin-order-detail-table">
                            <tbody>
                                <tr>
                                    <td class="td-left">お客様メールアドレス</td>
                                    <td class="td-right">{{ $orderSubmission?->customer_email ?: ($summary->email ?: '-') }}</td>
                                </tr>
                                @php
                                    $customerLabels = [
                                        'name' => 'お客様氏名',
                                        'furigana' => 'お客様氏名（フリガナ）',
                                        'tel' => '電話番号',
                                        'newsletter' => 'メルマガ',
                                        'address_method' => 'お客様・配送先情報',
                                        'contact_detail' => '会社名やご住所の入ったメール',
                                        'contact_detail_2' => 'ご連絡事項',
                                        'payment' => 'お支払い情報',
                                        'customer_type' => 'お客様区分',
                                        'cstKBN' => 'お客様区分',
                                        'company' => '法人名',
                                        'company_furigana' => '法人名（フリガナ）',
                                        'company_kana' => '法人名（フリガナ）',
                                        'department' => 'お客様部署名',
                                        'postal_code' => '郵便番号',
                                        'prefecture' => '都道府県',
                                        'address' => '以降の住所',
                                        'address_street' => '番地、建物名、部屋番号',
                                        'showcase' => '製品の本WEBサイトへの掲載',
                                        'delivery_destination' => '商品送付先',
                                        'delivery_type' => '商品送付先',
                                        'delivery_name' => '配送先名称',
                                        'delivery_postal_code' => '配送先郵便番号',
                                        'delivery_prefecture' => '配送先都道府県',
                                        'delivery_address' => '配送先住所',
                                        'delivery_address_street' => '配送先番地・建物名',
                                        'delivery_tel' => '配送先電話番号',
                                    ];
                                    $customerData = $orderSubmission?->customer_data ?? [];
                                    if (isset($cartItems)) {
                                        $customerData = array_replace(array_intersect_key($customerLabels, $customerData), $customerData);
                                    }
                                @endphp
                                @foreach ($customerData as $key => $value)
                                    @if ($key !== 'email' && is_scalar($value) && filled($value))
                                        <tr>
                                            <td class="td-left">{{ $customerLabels[$key] ?? $key }}</td>
                                            <td class="td-right">{!! nl2br(e((string) $value)) !!}</td>
                                        </tr>
                                    @endif
                                @endforeach
                                @if (!$orderSubmission?->customer_data && filled($summary->payment))
                                    <tr>
                                        <td class="td-left">お支払い情報</td>
                                        <td class="td-right">{{ $summary->payment }}</td>
                                    </tr>
                                @endif
                                @if (filled($summary->transaction_id))
                                    <tr>
                                        <td class="td-left">Transaction</td>
                                        <td class="td-right">{{ $summary->transaction_id }}</td>
                                    </tr>
                                @endif
                                @if ($eventData)
                                    <tr><td class="td-left" colspan="2">コミケ会場直接搬入サービス</td></tr>
                                    <tr><td class="td-left">参加日</td><td class="td-right">{{ $eventData->event_date ?? '-' }}</td></tr>
                                    <tr><td class="td-left">ホール名</td><td class="td-right">{{ $eventData->hall_name ?? '-' }}</td></tr>
                                    <tr><td class="td-left">ホール番号</td><td class="td-right">{{ $eventData->hall_number ?? '-' }}</td></tr>
                                    <tr><td class="td-left">スペース番号</td><td class="td-right">{{ $eventData->space_number ?? '-' }}</td></tr>
                                    <tr><td class="td-left">サークル名</td><td class="td-right">{{ $eventData->team_name ?? '-' }}</td></tr>
                                    <tr><td class="td-left">代表者名</td><td class="td-right">{{ $eventData->event_representative_name ?? '-' }}</td></tr>
                                    <tr><td class="td-left">当日連絡先の電話番号</td><td class="td-right">{{ $eventData->event_phone ?? '-' }}</td></tr>
                                @endif
                                @if (!isset($cartItems) && $orderSubmission?->customer_files)
                                    <tr>
                                        <td class="td-left">Uploaded files</td>
                                        <td class="td-right">
                                            @foreach ($orderSubmission->customer_files as $file)
                                                {{ $file['name'] ?? ($file['path'] ?? '-') }}<br>
                                            @endforeach
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 p-2 pr-lg-0">
                @if (isset($cartItems))
                    @if ($cartItems->count() > 1)
                        <ul class="nav nav-tabs mb-2" role="tablist" aria-label="Order items">
                            @foreach ($cartItems as $item)
                                <li class="nav-item">
                                    <a @class(['nav-link', 'active' => $loop->first]) id="cart-management-tab-{{ $loop->iteration }}"
                                        data-toggle="tab" href="#cart-management-{{ $loop->iteration }}" role="tab"
                                        aria-controls="cart-management-{{ $loop->iteration }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">Item {{ $loop->iteration }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="tab-content">
                        @foreach ($cartItems as $item)
                            <div @class(['tab-pane', 'active' => $loop->first]) id="cart-management-{{ $loop->iteration }}"
                                @if ($cartItems->count() > 1) role="tabpanel" aria-labelledby="cart-management-tab-{{ $loop->iteration }}" @endif>
                                @include('admin.orders.partials.management', $item)
                            </div>
                        @endforeach
                    </div>
                @else
                    @include('admin.orders.partials.management')
                @endif
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .admin-order-detail-page { padding-bottom: 2rem; }
        .admin-order-back { display: inline-block; margin: 0 0 .5rem; }
        .admin-order-detail-columns { margin-right: -.5rem; margin-left: -.5rem; }
        .admin-order-detail-table { table-layout: unset; width: 100%; }
        .admin-order-detail-table td { overflow-wrap: anywhere; vertical-align: top; }
        .admin-order-detail-table .td-left {
            width: 30%;
            background: #d9f1ff;
            color: #000;
            padding-left: 5px;
            text-align: left;
            white-space: normal;
        }
        .admin-order-detail-table .td-right { width: 70%; }
        .admin-order-detail-danger { color: red !important; }
        .admin-order-detail-page .card-header { font-weight: 600; }
        .admin-order-detail-page.admin-cart-detail { width: auto; }
        .admin-cart-detail .admin-order-back { color: #e74958; }
        .admin-cart-detail .admin-order-detail-table { box-shadow: none; }
        .admin-cart-detail .admin-order-detail-table td,
        .admin-cart-detail .admin-order-detail-table th { padding: .65rem .75rem; border-top-color: #596272; border-bottom-color: #596272; }
        .admin-cart-detail .admin-cart-totals th,
        .admin-cart-detail .admin-cart-totals td { background: #ef416c; color: #fff; font-weight: 600; }
        .admin-cart-detail .admin-cart-totals th { width: 30%; }

        @media (max-width: 991.98px) {
            .admin-order-detail-columns { margin-right: 0; margin-left: 0; }
            .admin-order-detail-columns > [class*="col-"] { padding-right: 0 !important; padding-left: 0 !important; }
        }
    </style>
@endpush
