@if ($records->hasPages())
    <nav class="listing-pagination" aria-label="Record pages">
        @if ($records->previousPageUrl())<a class="button button-outline" href="{{ $records->previousPageUrl() }}">Previous</a>@endif
        <span>Page {{ $records->currentPage() }} of {{ $records->lastPage() }}</span>
        @if ($records->nextPageUrl())<a class="button button-outline" href="{{ $records->nextPageUrl() }}">Next</a>@endif
    </nav>
@endif
