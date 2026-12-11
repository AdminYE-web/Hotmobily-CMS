<div class="modal fade" id="importProductModal" tabindex="-1" aria-labelledby="import-product-title" aria-hidden="true"
    data-api="{{ url('/api/v1/admin/products/import') }}">
    <div class="modal-dialog modal-lg">
        <form class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="import-product-title">Import from URL</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <label class="d-block">Product URL
                    <input name="url" type="url" class="form-control" required maxlength="2000" placeholder="https://hotmobily.jp/products/rubberstrap/">
                </label>
                <div data-import-status role="status" class="small"></div>
                <section data-import-preview hidden class="mt-3">
                    <h3 class="h6" data-import-name></h3>
                    <label class="d-block">Draft slug
                        <input name="slug" class="form-control" required disabled maxlength="255">
                    </label>
                    <p class="small mb-2" data-import-image-count></p>
                    <ul class="small" data-import-summary></ul>
                    <h4 class="h6" data-import-notes-title>Review after import</h4>
                    <ul class="small" data-import-notes></ul>
                    <a class="btn btn-sm btn-primary" data-import-content-preview target="_blank" rel="noopener noreferrer">
                        Preview Content <span class="sr-only">(opens in a new tab)</span>
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-open-layout-assistant data-import-assistant-preview>
                        Ask Layout Assistant
                    </button>
                </section>
                <section data-import-result hidden class="mt-3">
                    <a data-import-layout class="btn btn-sm btn-outline-primary">Open Layout</a>
                    <a data-import-content class="btn btn-sm btn-primary">Open Product Content</a>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-open-layout-assistant data-import-assistant-result>
                        Ask Layout Assistant
                    </button>
                    <details data-import-warnings hidden class="mt-2">
                        <summary>Images kept as source URLs</summary>
                        <ul class="small mt-2 text-break"></ul>
                    </details>
                </section>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary">Import Preview</button>
            </div>
        </form>
    </div>
</div>

@include('admin.product-layouts.assistant')

@push('scripts')
    <script src="{{ asset('admin/js/product-url-import.js') }}?v={{ filemtime(public_path('admin/js/product-url-import.js')) }}"></script>
@endpush
