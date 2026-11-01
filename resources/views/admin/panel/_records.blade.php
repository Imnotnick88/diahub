{{-- Leaderboard records (Table 3.4) --}}
<div class="eyebrow mb-16">Leaderboard records &middot; {{ $counts['records'] }} waiting, oldest first</div>

@forelse ($pendingRecords as $record)
  <div class="card req-card is-create mb-20">

    <div class="flex items-center gap-14 mb-16" style="flex-wrap:wrap;">
      @if ($record->video_url)
        <a href="{{ $record->video_url }}" target="_blank" rel="noopener noreferrer"
           style="display:block; width:132px; height:74px; border-radius:6px; overflow:hidden;
                  border:1px solid var(--line); background:var(--black-soft); flex:none;"
           aria-label="Watch the video of this record">
          @if ($record->thumbnail_url)
            <img src="{{ $record->thumbnail_url }}" alt="" loading="lazy"
                 style="width:100%; height:100%; object-fit:cover; display:block;">
          @endif
        </a>
      @endif

      <div style="flex:1; min-width:220px;">
        <h3 style="font-size:17px; font-weight:600; margin:0 0 4px;">{{ $record->trick }}</h3>
        <div class="text-faint mono" style="font-size:11px;">
          {{ $record->user?->name ?? 'Unknown member' }}
          &middot; logged {{ $record->created_at?->diffForHumans() }}
        </div>
      </div>

      <div class="mono" style="font-size:21px; white-space:nowrap;">
        {{ number_format($record->catches) }}
        <span class="text-faint" style="font-size:11px;">catches</span>
      </div>
    </div>

    <div class="diff-row">
      <div class="k">Achieved</div>
      <div class="diff-to">{{ $record->achieved_on->format('j F Y') }}</div>
    </div>

    <div class="diff-row">
      <div class="k">Video</div>
      <div class="diff-to">
        <a href="{{ $record->video_url }}" target="_blank" rel="noopener noreferrer">{{ $record->video_url }}</a>
      </div>
    </div>

    @if ($record->note)
      <div class="diff-row">
        <div class="k">Their note</div>
        <div class="diff-to" style="line-height:1.7;">{{ $record->note }}</div>
      </div>
    @endif

    <form method="POST" action="{{ route('admin.panel.records.approve', $record) }}" class="mt-24">
      @csrf
      <div class="field">
        <label for="record-note-{{ $record->id }}">Note to the member <span class="text-faint">(required when declining)</span></label>
        <input type="text" id="record-note-{{ $record->id }}" name="review_note" maxlength="500"
               placeholder="Optional when approving, for example: counted 184 in the clip.">
      </div>
      <div class="flex gap-10">
        <button type="submit" class="btn btn-primary btn-sm">Add to leaderboard</button>
        <button type="submit" class="btn btn-danger-ghost btn-sm"
                formaction="{{ route('admin.panel.records.reject', $record) }}">Decline</button>
      </div>
    </form>

  </div>
@empty
  <div class="card text-dim mb-40" style="text-align:center; padding:36px;">
    No leaderboard records awaiting review.
  </div>
@endforelse
@include('admin.panel._pager', ['page' => $pendingRecords])


@if ($reviewedRecords->isNotEmpty())
  <div class="card mb-40">
    <div class="eyebrow">Recently decided</div>
    <table class="mt-20">
      <thead>
        <tr><th>Trick</th><th>Catches</th><th>Decision</th><th>Reviewed by</th><th>When</th></tr>
      </thead>
      <tbody>
        @foreach ($reviewedRecords as $record)
          <tr>
            <td style="font-weight:500;">{{ $record->trick }}</td>
            <td class="mono">{{ number_format($record->catches) }}</td>
            <td>
              <span class="badge" @if ($record->isRejected()) style="color:var(--danger); border-color:rgba(255,107,87,.4);" @endif>
                {{ $record->isRejected() ? 'Declined' : 'On the board' }}
              </span>
            </td>
            <td class="text-dim">{{ $record->reviewer?->name ?? '—' }}</td>
            <td class="text-faint mono" style="font-size:11px;">{{ $record->reviewed_at?->diffForHumans() }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
