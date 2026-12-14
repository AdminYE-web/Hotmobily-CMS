<div id="{{ $selectId }}-picker" class="admin-searchable-picker position-relative" hidden>
    <button type="button" id="{{ $selectId }}-toggle" class="form-control dropdown-toggle d-flex align-items-center justify-content-between"
        aria-expanded="false" aria-controls="{{ $selectId }}-dropdown" aria-labelledby="{{ $labelId }} {{ $selectId }}-value">
        <span id="{{ $selectId }}-value" class="text-truncate"></span>
    </button>
    <div id="{{ $selectId }}-dropdown" class="admin-searchable-dropdown bg-white border rounded shadow-sm p-2" data-searchable-popup hidden>
        <input type="search" class="form-control form-control-sm mb-2" placeholder="{{ $searchPlaceholder ?? 'Search by name or code' }}" aria-label="{{ $searchLabel }}" autocomplete="off">
        <div class="admin-searchable-results" data-searchable-results></div>
        <p class="small text-muted mb-0 p-2" role="status" hidden>No matches found.</p>
    </div>
</div>
