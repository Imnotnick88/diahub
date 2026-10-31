{{-- One labelled form field. --}}
@props(['name', 'label', 'hint' => null, 'id' => null])

@php($fieldId = $id ?? $name)
@php($invalid = $errors->has($name))

<div class="field {{ $invalid ? 'has-error' : '' }}">
  <label for="{{ $fieldId }}">
    {{ $label }}
    @if ($hint)
      <span class="text-faint">{{ $hint }}</span>
    @endif
  </label>

  {{ $slot }}

  @if ($invalid)
    <p class="field-error" role="alert">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/></svg>
      <span>{{ $errors->first($name) }}</span>
    </p>
  @endif
</div>
