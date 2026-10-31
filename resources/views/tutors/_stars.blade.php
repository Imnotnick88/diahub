{{-- A row of five stars for an average rating, filled to the nearest half. --}}
@php($value = round(((float) ($rating ?? 0)) * 2) / 2)
<span class="stars" role="img" aria-label="{{ number_format((float) ($rating ?? 0), 1) }} out of 5 stars">
  @for ($i = 1; $i <= 5; $i++)
    <span class="star {{ $value >= $i ? 'is-full' : ($value >= $i - 0.5 ? 'is-half' : '') }}" aria-hidden="true">★</span>
  @endfor
</span>
