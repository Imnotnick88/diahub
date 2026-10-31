{{-- A module icon, selected by key. --}}
@php($stroke = $stroke ?? 1.5)

<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" aria-hidden="true">
  @switch($icon)
    @case('dashboard')
      <rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>
      @break
    @case('learn')
      <circle cx="12" cy="12" r="9"/><path d="M10 9l6 3-6 3z"/>
      @break
    @case('ai')
      <path d="M4 4h16v12H8l-4 4z"/>
      @break
    @case('book')
      <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>
      @break
    @case('swap')
      <path d="M3 12c2-6 6-6 9 0s7 6 9 0"/>
      @break
    @case('build')
      <path d="M12 2l8 4.5v9L12 20l-8-4.5v-9z"/><path d="M12 2v18M4 6.5l8 4.5 8-4.5"/>
      @break
    @case('players')
      <circle cx="9" cy="8" r="3.2"/><path d="M2.5 20c1-3.8 3.6-6 6.5-6s5.5 2.2 6.5 6"/><circle cx="18" cy="8.5" r="2.4"/><path d="M15.8 14.3c2.2.4 3.9 2.3 4.7 5.7"/>
      @break
    @case('record')
      <path d="M8 21h8M12 17v4M6 4h12v3a6 6 0 01-12 0V4z"/><path d="M6 6H3v1a4 4 0 004 4M18 6h3v1a4 4 0 01-4 4"/>
      @break
    @case('admin')
      <path d="M12 2l8 3.5v6c0 5-3.4 8.4-8 10.5-4.6-2.1-8-5.5-8-10.5v-6z"/>
      @break
    @default
      <circle cx="7" cy="12" r="4"/><circle cx="17" cy="12" r="4"/><path d="M11 12h2"/>
  @endswitch
</svg>
