{{-- A button that is disabled during a role preview. --}}
@php($previewing = auth()->user()?->previewing() ?? false)

@if ($previewing)
  <span class="{{ $class ?? 'btn btn-ghost' }} is-inert"
        role="link" aria-disabled="true"
        title="Available to a {{ lcfirst(\App\Models\User::labelFor(auth()->user()->previewRole())) }}, not while previewing">
    {{ $label }}
  </span>
@else
  <a href="{{ $href }}" class="{{ $class ?? 'btn btn-ghost' }}">{{ $label }}</a>
@endif
