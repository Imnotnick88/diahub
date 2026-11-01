{{-- Tutor applications --}}
<div class="eyebrow mb-16">Tutor applications &middot; {{ $counts['applications'] }} waiting, oldest first</div>

@forelse ($pendingApplications as $application)
  <div class="card req-card is-create mb-20">

    <div class="mb-16">
      <span class="badge mb-8" style="display:inline-block;">Tutor access</span>
      <h3 style="font-size:17px; font-weight:600; margin:6px 0 4px;">
        {{ $application->applicant?->name ?? 'Unknown applicant' }}
      </h3>
      <div class="text-faint mono" style="font-size:11px;">
        {{ $application->applicant?->email }}
        &middot; applied {{ $application->created_at?->diffForHumans() }}
      </div>
    </div>

    @if ($application->organisation)
      <div class="diff-row">
        <div class="k">Organisation</div>
        <div class="diff-to">{{ $application->organisation }}</div>
      </div>
    @endif

    <div class="diff-row">
      <div class="k">Experience</div>
      <div class="diff-to" style="line-height:1.7;">{{ $application->statement }}</div>
    </div>

    <div class="diff-row">
      <div class="k">Evidence</div>
      <div>
        <a href="{{ route('tutor-application.evidence', $application) }}"
           class="btn btn-ghost btn-sm" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
          {{ Str::limit($application->evidence_name, 40) }}
        </a>
        <span class="text-faint mono" style="font-size:11px; margin-left:8px;">{{ $application->evidence_size_label }}</span>
      </div>
    </div>

    <form method="POST" action="{{ route('admin.panel.applications.approve', $application) }}" class="mt-24">
      @csrf
      <div class="field">
        <label for="app-note-{{ $application->id }}">Note to the applicant <span class="text-faint">(required when declining)</span></label>
        <input type="text" id="app-note-{{ $application->id }}" name="review_note" maxlength="500"
               placeholder="Optional when approving, for example: certificate verified.">
      </div>
      <div class="flex gap-10">
        <button type="submit" class="btn btn-primary btn-sm">Grant tutor access</button>
        <button type="submit" class="btn btn-danger-ghost btn-sm"
                formaction="{{ route('admin.panel.applications.reject', $application) }}">Decline</button>
      </div>
    </form>

  </div>
@empty
  <div class="card text-dim mb-40" style="text-align:center; padding:36px;">
    No tutor applications awaiting review.
  </div>
@endforelse
@include('admin.panel._pager', ['page' => $pendingApplications])


@if ($reviewedApplications->isNotEmpty())
  <div class="card mb-40">
    <div class="eyebrow">Recently decided</div>
    <table class="mt-20">
      <thead>
        <tr><th>Applicant</th><th>Decision</th><th>Reviewed by</th><th>When</th></tr>
      </thead>
      <tbody>
        @foreach ($reviewedApplications as $application)
          <tr>
            <td style="font-weight:500;">{{ $application->applicant?->name ?? '—' }}</td>
            <td>
              <span class="badge" @if ($application->wasRejected()) style="color:var(--danger); border-color:rgba(255,107,87,.4);" @endif>
                {{ $application->wasRejected() ? 'Declined' : 'Approved' }}
              </span>
            </td>
            <td class="text-dim">{{ $application->reviewer?->name ?? '—' }}</td>
            <td class="mono text-faint">{{ $application->reviewed_at?->format('d M Y') ?? '—' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
