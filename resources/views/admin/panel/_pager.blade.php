{{-- Previous and next for a review queue. --}}
@if ($page->hasPages())
  <div class="pager mb-40">
    <span class="text-faint mono" style="font-size:11px;">
      Showing {{ $page->firstItem() }}–{{ $page->lastItem() }} of {{ $page->total() }}
    </span>
    <div class="flex gap-10">
      @if ($page->onFirstPage())
        <span class="btn btn-ghost btn-sm is-inert">Previous</span>
      @else
        <a href="{{ $page->previousPageUrl() }}" class="btn btn-ghost btn-sm">Previous</a>
      @endif

      @if ($page->hasMorePages())
        <a href="{{ $page->nextPageUrl() }}" class="btn btn-ghost btn-sm">Next</a>
      @else
        <span class="btn btn-ghost btn-sm is-inert">Next</span>
      @endif
    </div>
  </div>
@endif
