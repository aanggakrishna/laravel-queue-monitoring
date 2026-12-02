{{-- Expects $paginator (LengthAwarePaginator). --}}
@if($paginator->total() > 0)
    <div class="{{ $ui('pagination') }}">
        <span class="{{ $ui('muted small') }}">
            Showing {{ $fmt->number($paginator->firstItem()) }}–{{ $fmt->number($paginator->lastItem()) }} of {{ $fmt->number($paginator->total()) }}
        </span>
        @if($paginator->hasPages())
            <div class="{{ $ui('toolbar') }}">
                @if($paginator->onFirstPage())
                    <span class="{{ $ui('btn btn-secondary btn-sm') }}" aria-disabled="true" style="opacity:.5">Previous</span>
                @else
                    <a class="{{ $ui('btn btn-secondary btn-sm') }}" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
                @endif
                <span class="{{ $ui('muted small') }}">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
                @if($paginator->hasMorePages())
                    <a class="{{ $ui('btn btn-secondary btn-sm') }}" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
                @else
                    <span class="{{ $ui('btn btn-secondary btn-sm') }}" aria-disabled="true" style="opacity:.5">Next</span>
                @endif
            </div>
        @endif
    </div>
@endif
