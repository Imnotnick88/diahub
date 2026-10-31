{{-- The list of what needs fixing, shown above the form. --}}
@if ($errors->any())
  @php($fields = $errors->keys())

  <div class="card mb-24 error-summary">
    <div class="flex items-center gap-10" style="flex-wrap:wrap;">
      <svg class="error-summary-mark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/></svg>
      <strong style="font-size:13.5px;">
        {{ count($fields) }} {{ Str::plural('field', count($fields)) }} {{ count($fields) === 1 ? 'needs' : 'need' }} attention
      </strong>
    </div>

    <ul class="error-summary-list">
      @foreach ($fields as $field)
        <li>
          <a href="#{{ $field }}">{{ \App\Support\FieldLabels::for($field) }}</a>:
          <span class="text-dim">{{ $errors->first($field) }}</span>
        </li>
      @endforeach
    </ul>
  </div>
@endif
