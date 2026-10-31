{{-- One turn of the conversation. --}}
@if ($message->isFromUser())
  <div class="chat-turn is-user">
    <div class="avatar avatar-sm">
      @if (auth()->user()->photo_url)
        <img src="{{ auth()->user()->photo_url }}" alt="">
      @else
        <span class="mono" style="font-size:10px;">{{ auth()->user()->initials }}</span>
      @endif
    </div>
    <div class="bubble is-mine">{{ $message->content }}</div>
  </div>
@else
  <div class="chat-turn">
    <div class="avatar avatar-sm assistant-mark"></div>
    <div>
      <div class="bubble assistant-body">{!! $message->rendered !!}</div>
      @if ($message->latency_label)
        <div class="text-faint mono turn-meta">answered in {{ $message->latency_label }}</div>
      @endif
    </div>
  </div>
@endif
