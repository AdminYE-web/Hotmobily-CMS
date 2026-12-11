<dialog id="layout-assistant" aria-labelledby="layout-assistant-title" class="rounded border p-0"
    style="width: min(680px, calc(100% - 24px)); max-height: calc(100% - 24px)"
    data-endpoint="{{ url('/api/v1/admin/layout-assistant') }}">
    <form class="p-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="h5 mb-0" id="layout-assistant-title">Ask Layout Assistant</h2>
            <button type="button" class="close" data-assistant-close aria-label="Close">&times;</button>
        </div>
        @unless(config('services.layout_assistant.key'))
            <p class="alert alert-warning small">Configure GEMINI_API_KEY or OPENAI_API_KEY and check the Layout Assistant provider setting.</p>
        @endunless
        <label class="d-block">Question
            <textarea class="form-control mt-1" name="question" rows="3" maxlength="2000" placeholder="How do I build this section? Paste a screenshot here or choose a file."></textarea>
        </label>
        <label class="d-block">Screenshot (PNG, JPEG or WebP, up to 5 MB)
            <input name="imageFile" type="file" class="form-control-file mt-1" accept="image/png,image/jpeg,image/webp">
        </label>
        <div data-assistant-image hidden class="mb-3">
            <img alt="Attached screenshot" style="max-width: 100%; max-height: 200px">
            <button type="button" class="btn btn-sm btn-outline-secondary ml-2" data-assistant-remove>Remove screenshot</button>
        </div>
        <div class="small mb-2" data-assistant-status role="status"></div>
        <section data-assistant-answer hidden class="border rounded p-3 mb-3">
            <ul data-assistant-components class="pl-3"></ul>
            @foreach(['layout' => 'Layout', 'content' => 'Product Content', 'preview' => 'Preview'] as $field => $label)
                <h3 class="h6">{{ $label }}</h3>
                <p data-assistant-field="{{ $field }}" style="white-space: pre-wrap"></p>
            @endforeach
        </section>
        <button type="submit" class="btn btn-primary" @disabled(!config('services.layout_assistant.key'))>Ask</button>
    </form>
</dialog>

@push('scripts')
    <script src="{{ asset('admin/js/layout-assistant.js') }}?v={{ filemtime(public_path('admin/js/layout-assistant.js')) }}"></script>
@endpush
