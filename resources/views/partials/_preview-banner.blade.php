{{-- Shown while an admin previews another role. --}}
@php($viewer = auth()->user())

@if ($viewer?->previewing())
  <div class="preview-banner">
    <span class="badge preview-badge">Preview</span>

    <div class="preview-copy">
      <strong>Viewing DiaHub as a {{ lcfirst(\App\Models\User::labelFor($viewer->previewRole())) }}.</strong>
      <span class="text-dim">
        Only the interface has changed. Your administrator access is
        untouched, and any control hidden here is still available to you.
      </span>
    </div>

    <div class="preview-actions">
      @foreach (\App\Support\RolePreview::PREVIEWABLE_ROLES as $role)
        @continue($role === $viewer->previewRole())
        <form method="POST" action="{{ route('preview.start', $role) }}">
          @csrf
          <button type="submit" class="btn btn-ghost btn-sm">{{ \App\Models\User::labelFor($role) }}</button>
        </form>
      @endforeach

      <form method="POST" action="{{ route('preview.stop') }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-primary btn-sm">Exit preview</button>
      </form>
    </div>
  </div>
@endif
