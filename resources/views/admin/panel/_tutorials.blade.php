{{-- Tutorial change requests --}}
<div class="eyebrow mb-16">Tutorial requests awaiting review &middot; {{ $counts['tutorials'] }} waiting, oldest first</div>

@forelse ($pending as $changeRequest)
  <div class="card req-card is-{{ $changeRequest->type }} mb-20">

    <div class="flex justify-between items-center mb-16" style="flex-wrap:wrap; gap:12px;">
      <div>
        <span class="badge mb-8" style="display:inline-block;">{{ $changeRequest->action_label }}</span>
        <h3 style="font-size:17px; font-weight:600; margin:6px 0 4px;">
          @if ($changeRequest->tutorial)
            <a href="{{ route('tutorials.show', $changeRequest->tutorial) }}" style="text-decoration:underline; text-underline-offset:3px;">{{ $changeRequest->subject_title }}</a>
          @else
            {{ $changeRequest->subject_title }}
          @endif
        </h3>
        <div class="text-faint mono" style="font-size:11px;">
          {{ $changeRequest->requester?->name ?? 'Unknown tutor' }}
          &middot; {{ $changeRequest->created_at?->diffForHumans() }}
        </div>

        @if (filled($changeRequest->payload['video_url'] ?? null))
          <a href="{{ $changeRequest->payload['video_url'] }}" target="_blank" rel="noopener"
             class="text-faint mono" style="font-size:11px; display:inline-block; margin-top:6px; text-decoration:underline;">
            Watch on YouTube &nearr;
          </a>
        @endif
      </div>
    </div>

    @if ($changeRequest->reason)
      <p class="text-dim" style="font-size:13.5px; border-left:2px solid var(--line); padding-left:14px; margin:0 0 18px;">
        &ldquo;{{ $changeRequest->reason }}&rdquo;
      </p>
    @endif

    @if ($changeRequest->type === 'delete')
      <p class="text-dim" style="font-size:13.5px;">
        Approving this removes the tutorial from the library permanently.
      </p>
    @elseif ($changeRequest->type === 'create')
      <div style="border-top:1px solid var(--line); padding-top:6px;">
        @foreach ($changeRequest->applicablePayload() as $field => $value)
          @if (filled($value))
            <div class="diff-row">
              <div class="k">{{ str_replace('_', ' ', $field) }}</div>
              <div class="diff-to">{{ $value }}</div>
            </div>
          @endif
        @endforeach
      </div>
    @else
      @php($differences = $changeRequest->differences())
      @if ($differences === [])
        <p class="text-faint" style="font-size:13px;">This request would not change anything.</p>
      @else
        <div style="border-top:1px solid var(--line); padding-top:6px;">
          @foreach ($differences as $difference)
            <div class="diff-row">
              <div class="k">{{ str_replace('_', ' ', $difference['field']) }}</div>
              <div>
                <span class="diff-from">{{ $difference['from'] ?: '(empty)' }}</span>
                <span class="text-faint mono" style="margin:0 8px;">&rarr;</span>
                <span class="diff-to">{{ $difference['to'] ?: '(empty)' }}</span>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    @endif

    <form method="POST" action="{{ route('admin.panel.approve', $changeRequest) }}" class="mt-24">
      @csrf
      <div class="field">
        <label for="note-{{ $changeRequest->id }}">Note to the tutor <span class="text-faint">(required when rejecting)</span></label>
        <input type="text" id="note-{{ $changeRequest->id }}" name="review_note" maxlength="500"
               value="{{ old('review_note') }}"
               placeholder="Optional when approving, for example: thanks, level corrected to advanced.">
      </div>
      <div class="flex gap-10">
        <button type="submit" class="btn btn-primary btn-sm"
                onsubmit="return true;">Approve</button>
        <button type="submit" class="btn btn-danger-ghost btn-sm"
                formaction="{{ route('admin.panel.reject', $changeRequest) }}">Reject</button>
      </div>
    </form>

  </div>
@empty
  <div class="card text-dim" style="text-align:center; padding:44px;">
    Nothing awaiting review. Requests from tutors appear here.
  </div>
@endforelse
@include('admin.panel._pager', ['page' => $pending])


{{-- History --}}
@if ($reviewed->isNotEmpty())
  <div class="card mt-40">
    <div class="eyebrow">History</div>
    <h3 class="display-3 mt-12 mb-8">Recently reviewed</h3>
    <table class="mt-20">
      <thead>
        <tr><th>Action</th><th>Tutorial</th><th>Tutor</th><th>Decision</th><th>Reviewed</th></tr>
      </thead>
      <tbody>
        @foreach ($reviewed as $changeRequest)
          <tr>
            <td>{{ $changeRequest->action_label }}</td>
            <td style="font-weight:500;">{{ $changeRequest->subject_title }}</td>
            <td class="text-dim">{{ $changeRequest->requester?->name ?? '—' }}</td>
            <td>
              <span class="badge" @if ($changeRequest->status === 'rejected') style="color:var(--danger); border-color:rgba(255,107,87,.4);" @endif>
                {{ ucfirst($changeRequest->status) }}
              </span>
            </td>
            <td class="mono text-faint">{{ $changeRequest->reviewed_at?->format('d M Y') ?? '—' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
