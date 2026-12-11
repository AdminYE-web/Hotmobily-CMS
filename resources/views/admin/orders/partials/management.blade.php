<div class="card mb-2">
    <div class="card-header text-center">Order Management</div>
    <div class="card-body table-responsive p-2">
        <table class="table table-bordered mb-0 admin-order-detail-table">
            <tbody>
                <tr>
                    <td class="td-left">Design Data</td>
                    <td class="td-right">
                        @if ($designRequest)
                            Registered ({{ $designRequest->id ?? '-' }})
                        @else
                            <span class="text-muted">Not registered</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card mb-2">
    <div class="card-header text-center">Design Data information</div>
    <div class="card-body table-responsive p-2">
        <table class="table table-bordered mb-0 admin-order-detail-table">
            <tbody>
                @if ($designRequest || $designMaking)
                    <tr><td class="td-left">Coordinator</td><td class="td-right">{{ $designMaking->co_name ?? $designRequest->co_name ?? '-' }}</td></tr>
                    <tr><td class="td-left">Designer</td><td class="td-right">{{ $designMaking->designer_name ?? '-' }}</td></tr>
                    <tr><td class="td-left">Status</td><td class="td-right">{{ $designRequest->status ?? '-' }}</td></tr>
                    <tr><td class="td-left">カスタマーデザインです</td><td class="td-right">{{ $designMaking->cd_files ?? '-' }}</td></tr>
                    <tr><td class="td-left">Designs uploaded</td><td class="td-right">{{ $designMaking->cd_files_uploaded ?? '-' }}</td></tr>
                    <tr><td class="td-left">入稿データからの変更点</td><td class="td-right">{{ $designMaking->cd_files_details ?? '-' }}</td></tr>
                @else
                    <tr><td class="td-left">Status</td><td class="td-right"><span class="text-muted">Not registered</span></td></tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<div class="card mb-2">
    <div class="card-header text-center">Production Management</div>
    <div class="card-body table-responsive p-2">
        <table class="table table-bordered mb-0 admin-order-detail-table">
            <tbody>
                @if ($productionRequest)
                    <tr><td class="td-left">Reference ID[order id]</td><td class="td-right">{{ $productionRequest->ref_id ?? $summary->order_id }}</td></tr>
                    <tr><td class="td-left">PO Type</td><td class="td-right">{{ $productionRequest->po_type ?? '-' }}</td></tr>
                    <tr><td class="td-left">Product Name</td><td class="td-right">{{ $productionRequest->prd_type ?? '-' }}</td></tr>
                    <tr><td class="td-left">青海着希望納期</td><td class="td-right">{{ $productionRequest->shipping_date ?? '-' }}</td></tr>
                    <tr><td class="td-left">顧客着希望納期</td><td class="td-right">{{ $productionRequest->customer_delivery_date ?? '-' }}</td></tr>
                    <tr><td class="td-left">対象図面番号・PO番号</td><td class="td-right">{{ $productionRequest->po_data ?? '-' }}</td></tr>
                    <tr><td class="td-left">Remarks</td><td class="td-right">{{ $productionRequest->remark ?? '-' }}</td></tr>
                    <tr><td class="td-left">変更点</td><td class="td-right">{{ $productionRequest->changed_details ?? '-' }}</td></tr>
                @else
                    <tr><td class="td-left">Status</td><td class="td-right"><span class="text-muted">Not registered</span></td></tr>
                    <tr><td class="td-left">Order status</td><td class="td-right">{{ $summary->status ?: 'legacy' }}</td></tr>
                    <tr><td class="td-left">Total Price</td><td class="td-right">{{ number_format((float) ($summary->price ?? 0), 0) }}</td></tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
