{{-- Diabololist submissions (FR29/FR30) --}}
<div class="eyebrow mb-16">Diabololist profiles &middot; {{ $counts['profiles'] }} waiting, oldest first</div>

@forelse ($pendingProfiles as $profile)
  <div class="card req-card is-create mb-20">

    <div class="flex items-center gap-14 mb-16" style="flex-wrap:wrap;">
      @include('diabolo-profiles._avatar', ['profile' => $profile, 'size' => 'avatar-lg'])
      <div style="flex:1; min-width:220px;">
        <span class="badge mb-8" style="display:inline-block;">Directory listing</span>
        <h3 style="font-size:17px; font-weight:600; margin:6px 0 4px;">
          <a href="{{ route('diabololist.show', $profile) }}" style="text-decoration:underline; text-underline-offset:3px;">{{ $profile->display_name }}</a>
        </h3>
        <div class="text-faint mono" style="font-size:11px;">
          {{ $profile->owner?->email ?? 'Unknown account' }}
          &middot; {{ $profile->place }}
          &middot; {{ $profile->skill_level_label }}
          &middot; submitted {{ $profile->created_at?->diffForHumans() }}
        </div>
      </div>
    </div>

    @if ($profile->headline)
      <div class="diff-row">
        <div class="k">Specialty</div>
        <div class="diff-to">{{ $profile->headline }}</div>
      </div>
    @endif

    <div class="diff-row">
      <div class="k">Career</div>
      <div class="diff-to" style="line-height:1.7;">{{ Str::limit($profile->career_history, 400) }}</div>
    </div>

    @if ($profile->achievements)
      <div class="diff-row">
        <div class="k">Achievements</div>
        <div class="diff-to" style="line-height:1.7;">{{ Str::limit($profile->achievements, 300) }}</div>
      </div>
    @endif

    <div class="diff-row">
      <div class="k">Contact</div>
      <div class="diff-to">
        {{ $profile->has_contact_details ? 'Supplied, shown to signed-in accounts only' : 'None supplied' }}
      </div>
    </div>

    <form method="POST" action="{{ route('admin.panel.profiles.approve', $profile) }}" class="mt-24">
      @csrf
      <div class="field">
        <label for="profile-note-{{ $profile->id }}">Note to the member <span class="text-faint">(required when declining)</span></label>
        <input type="text" id="profile-note-{{ $profile->id }}" name="review_note" maxlength="500"
               placeholder="Optional when approving, for example: looks good, published.">
      </div>
      <div class="flex gap-10">
        <button type="submit" class="btn btn-primary btn-sm">Publish to directory</button>
        <button type="submit" class="btn btn-danger-ghost btn-sm"
                formaction="{{ route('admin.panel.profiles.reject', $profile) }}">Decline</button>
      </div>
    </form>

  </div>
@empty
  <div class="card text-dim mb-40" style="text-align:center; padding:36px;">
    No Diabololist profiles awaiting review.
  </div>
@endforelse
@include('admin.panel._pager', ['page' => $pendingProfiles])


@if ($reviewedProfiles->isNotEmpty())
  <div class="card mb-40">
    <div class="eyebrow">Recently decided</div>
    <table class="mt-20">
      <thead>
        <tr><th>Performer</th><th>Decision</th><th>Reviewed by</th><th>When</th></tr>
      </thead>
      <tbody>
        @foreach ($reviewedProfiles as $profile)
          <tr>
            <td style="font-weight:500;">{{ $profile->display_name }}</td>
            <td>
              <span class="badge" @if ($profile->wasRejected()) style="color:var(--danger); border-color:rgba(255,107,87,.4);" @endif>
                {{ $profile->wasRejected() ? 'Declined' : 'Published' }}
              </span>
            </td>
            <td class="text-dim">{{ $profile->reviewer?->name ?? '—' }}</td>
            <td class="mono text-faint">{{ $profile->reviewed_at?->format('d M Y') ?? '—' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
