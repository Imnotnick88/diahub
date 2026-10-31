@extends('layouts.app')

@section('title', 'AI Chatbot — DiaHub')
@section('topbar-eyebrow', 'AI CHATBOT')
@section('topbar-title', 'AI Chatbot')

@push('styles')
<style>
  /* The hidden attribute has to beat the display rules below it. */
  [hidden]{ display:none !important; }

  .chat-card{ display:flex; flex-direction:column; height:calc(100vh - 200px); min-height:460px; }
  .chat-head{ display:flex; justify-content:space-between; align-items:center; gap:14px;
              padding-bottom:20px; margin-bottom:20px; border-bottom:1px solid var(--line); flex-wrap:wrap; }
  .chat-log{ flex:1; overflow-y:auto; padding-right:6px; display:flex; flex-direction:column; gap:20px; }

  .chat-turn{ display:flex; gap:14px; max-width:84%; }
  .chat-turn.is-user{ margin-left:auto; flex-direction:row-reverse; }
  .chat-turn .avatar{ display:flex; align-items:center; justify-content:center; }

  .assistant-mark{ background:var(--grad-metal); }

  .bubble{ padding:13px 17px; border-radius:var(--radius-m); font-size:13.5px; line-height:1.7; }
  .bubble.is-mine{ background:var(--white); color:var(--black); }
  .assistant-body{ background:var(--black-elev); border:1px solid var(--line); }
  .assistant-body p{ margin:0 0 10px; }
  .assistant-body p:last-child{ margin-bottom:0; }
  .assistant-body ul, .assistant-body ol{ margin:10px 0; padding-left:20px; color:var(--white-dim); }
  .assistant-body li{ margin-bottom:6px; }
  .assistant-body code{ font-family:var(--font-mono); font-size:12.5px; background:var(--black-soft);
                        padding:1px 5px; border-radius:4px; }
  .assistant-body .assistant-heading{ font-weight:600; color:var(--white); }
  .turn-meta{ font-size:10.5px; margin-top:6px; }

  .chat-form{ display:flex; gap:10px; padding-top:16px; margin-top:20px; border-top:1px solid var(--line); }
  .chat-form input{ flex:1; background:var(--black-soft); border:1px solid var(--line); border-radius:999px;
                    padding:13px 18px; color:var(--white); outline:none; font-size:13.5px; }
  .chat-form input:focus{ border-color:var(--line-strong); }
  .chat-form input:disabled{ opacity:.5; }

  .typing{ display:flex; gap:5px; align-items:center; padding:15px 17px; }
  .typing span{ width:6px; height:6px; border-radius:50%; background:var(--white-faint); animation:blink 1.3s infinite; }
  .typing span:nth-child(2){ animation-delay:.18s; }
  .typing span:nth-child(3){ animation-delay:.36s; }
  @keyframes blink{ 0%,60%,100%{ opacity:.25; } 30%{ opacity:1; } }

  .saved-list{ display:flex; flex-direction:column; }
  .saved-list a.saved{ display:block; padding:10px 0; border-bottom:1px solid var(--line); font-size:12.5px; line-height:1.5; }
  .saved-list a.saved:last-of-type{ border-bottom:none; }
  .saved-list a.saved.active{ color:var(--white); }
  .saved-list a.saved:not(.active){ color:var(--white-dim); }

  .chat-error{ border-color:rgba(255,107,87,.35) !important; color:var(--danger); font-size:12.5px; }

  @media(max-width:1100px){
    .chat-col, .chat-side{ grid-column:span 12 !important; }
    .chat-card{ height:auto; min-height:420px; }
  }
</style>
@endpush

@section('content')

<div class="grid grid-12 gap-20">

  {{-- The conversation --}}
  <div class="card chat-card chat-col" style="grid-column:span 8;">

    <div class="chat-head">
      <div class="flex items-center gap-14">
        <div class="avatar assistant-mark" style="display:flex; align-items:center; justify-content:center;">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0A0A0A" stroke-width="1.6"><circle cx="7" cy="12" r="4"/><circle cx="17" cy="12" r="4"/><path d="M11 12h2"/></svg>
        </div>
        <div>
          <div style="font-weight:600; font-size:14.5px;">DiaHub Assistant</div>
          <div class="text-faint mono" style="font-size:11px;">
            Powered by Google Gemini &middot; diabolo-only scope
          </div>
        </div>
      </div>

      <div class="flex items-center gap-10">
        @if ($configured)
          <span class="badge badge-live badge-dot">Online</span>
        @else
          <span class="badge" style="color:var(--danger); border-color:rgba(255,107,87,.4);">Not configured</span>
        @endif
        <a href="{{ route('chat.create') }}" class="btn btn-ghost btn-sm">New chat</a>
      </div>
    </div>

    @unless ($configured)
      <div class="card mb-24" style="border-color:rgba(255,107,87,.35);">
        <strong style="font-size:13.5px;">The assistant has no API key yet.</strong>
        <p class="text-dim mt-8" style="font-size:12.5px; line-height:1.7;">
          Add <span class="mono">GEMINI_API_KEY</span> to the environment file and
          run <span class="mono">php artisan config:clear</span>. A free key is
          created at Google AI Studio. The key stays on the server and is never
          sent to this page.
        </p>
      </div>
    @endunless

    <div class="chat-log" id="chat-log">
      @forelse ($messages as $message)
        @include('chat._message', ['message' => $message])
      @empty
        <div class="chat-turn">
          <div class="avatar avatar-sm assistant-mark"></div>
          <div class="bubble assistant-body">
            <p>
              Hello {{ Str::before(auth()->user()->name, ' ') }}. I am your diabolo
              assistant. Ask me about tricks, siteswap notation, equipment or
              competitions.
            </p>
          </div>
        </div>
      @endforelse

      {{-- Shown while an answer is on its way. --}}
      <div class="chat-turn" id="chat-typing" hidden>
        <div class="avatar avatar-sm assistant-mark"></div>
        <div class="bubble assistant-body typing"><span></span><span></span><span></span></div>
      </div>
    </div>

    <p class="chat-error mt-16" id="chat-error" hidden></p>

    <form method="POST" action="{{ route('chat.store') }}" class="chat-form" id="chat-form">
      @csrf
      <input type="hidden" name="conversation_id" id="conversation-id" value="{{ $conversation?->id }}">
      <input type="text" name="question" id="chat-question" maxlength="2000" required
             autocomplete="off"
             placeholder="Ask about tricks, equipment, or competitions…"
             value="{{ old('question') }}"
             @disabled(! $configured)>
      <button class="btn btn-primary" type="submit" id="chat-send" aria-label="Send" @disabled(! $configured)>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
      </button>
    </form>
  </div>

  {{-- Side panels --}}
  <div class="flex-col gap-20 chat-side" style="grid-column:span 4;">

    <div class="card">
      <div class="flex justify-between items-center">
        <div class="eyebrow">Your chats</div>
        <a href="{{ route('chat.create') }}" class="btn-text mono" style="font-size:11px;">New</a>
      </div>

      @if ($conversations->isEmpty())
        <p class="text-faint mt-16" style="font-size:12.5px; line-height:1.7;">
          Nothing saved yet. Conversations are kept so you can come back to them.
        </p>
      @else
        <div class="saved-list mt-16">
          @foreach ($conversations as $saved)
            <a href="{{ route('chat.show', $saved) }}"
               class="saved {{ $conversation && $conversation->id === $saved->id ? 'active' : '' }}">
              {{ $saved->display_title }}
              <span class="text-faint mono" style="display:block; font-size:10.5px; margin-top:3px;">
                {{ $saved->last_message_at?->diffForHumans() ?? 'not started' }}
              </span>
            </a>
          @endforeach
        </div>
      @endif
    </div>

    <div class="card">
      <div class="eyebrow">Scope</div>
      <h3 class="display-3 mt-12" style="font-size:17px;">What this assistant knows</h3>
      <p class="text-dim mt-12" style="font-size:12.5px; line-height:1.7;">
        Replies are limited to diabolo-related topics through structured prompt
        engineering: technique, equipment, competitions and general learning
        only. Ask it anything else and it will say so.
      </p>
    </div>

    <div class="card">
      <div class="eyebrow">Try asking</div>
      <div class="flex-col gap-10 mt-16">
        @foreach ($suggestions as $suggestion)
          <button type="button" class="btn btn-ghost btn-sm suggestion"
                  style="justify-content:flex-start; text-align:left;"
                  @disabled(! $configured)>{{ $suggestion }}</button>
        @endforeach
      </div>
    </div>

    <div class="card">
      <div class="eyebrow">This conversation</div>
      <div class="flex justify-between mt-16" style="font-size:12.5px;">
        <span class="text-dim">Messages</span>
        <span class="mono" id="stat-messages">{{ $messages->count() }}</span>
      </div>
      <div class="flex justify-between mt-10" style="font-size:12.5px;">
        <span class="text-dim">Avg. response</span>
        <span class="mono">
          {{ $averageLatencyMs === null ? '—' : number_format($averageLatencyMs / 1000, 1).'s' }}
        </span>
      </div>
      <div class="flex justify-between mt-10" style="font-size:12.5px;">
        <span class="text-dim">Model</span>
        <span class="mono text-faint">{{ $model }}</span>
      </div>

      @if ($conversation)
        <form method="POST" action="{{ route('chat.destroy', $conversation) }}" class="mt-16"
              onsubmit="return confirm('Delete this conversation? This cannot be undone.');">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn-text mono" style="font-size:11px; background:none; border:none; padding:0; color:var(--danger); cursor:pointer;">
            Delete conversation
          </button>
        </form>
      @endif
    </div>

  </div>
</div>

@endsection

@push('scripts')
<script>
(function () {
  var form     = document.getElementById('chat-form');
  var input    = document.getElementById('chat-question');
  var send     = document.getElementById('chat-send');
  var log      = document.getElementById('chat-log');
  var typing   = document.getElementById('chat-typing');
  var error    = document.getElementById('chat-error');
  var idField  = document.getElementById('conversation-id');
  var counter  = document.getElementById('stat-messages');

  if (!form || !input) { return; }

  function scrollDown() { log.scrollTop = log.scrollHeight; }

  function avatar(extraClass) {
    var el = document.createElement('div');
    el.className = 'avatar avatar-sm ' + extraClass;
    return el;
  }

  // User text uses textContent, so it is never parsed as HTML.
  function addQuestion(text) {
    var turn = document.createElement('div');
    turn.className = 'chat-turn is-user';
    turn.appendChild(avatar(''));

    var bubble = document.createElement('div');
    bubble.className = 'bubble is-mine';
    bubble.textContent = text;
    turn.appendChild(bubble);

    log.insertBefore(turn, typing);
  }

  // The answer is HTML from AssistantMarkdown, which escapes the model's text.
  function addAnswer(html, latency) {
    var turn = document.createElement('div');
    turn.className = 'chat-turn';
    turn.appendChild(avatar('assistant-mark'));

    var column = document.createElement('div');

    var bubble = document.createElement('div');
    bubble.className = 'bubble assistant-body';
    bubble.innerHTML = html;
    column.appendChild(bubble);

    if (latency) {
      var meta = document.createElement('div');
      meta.className = 'text-faint mono turn-meta';
      meta.textContent = 'answered in ' + latency;
      column.appendChild(meta);
    }

    turn.appendChild(column);
    log.insertBefore(turn, typing);
  }

  function busy(isBusy) {
    input.disabled = isBusy;
    send.disabled = isBusy;
    typing.hidden = !isBusy;
    if (isBusy) { scrollDown(); }
  }

  function showError(message) {
    error.textContent = message;
    error.hidden = false;
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();

    var question = input.value.trim();
    if (question === '') { return; }

    error.hidden = true;
    addQuestion(question);
    input.value = '';
    busy(true);

    fetch(form.action, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify({
        question: question,
        conversation_id: idField.value || null
      })
    })
      .then(function (response) {
        return response.json()
          .catch(function () { return {}; })
          .then(function (data) { return { ok: response.ok, data: data }; });
      })
      .then(function (result) {
        busy(false);

        if (!result.ok) {
          var problem = result.data.message
            || (result.data.errors && result.data.errors.question && result.data.errors.question[0])
            || 'The assistant could not answer just now. Please try again.';
          showError(problem);
          return;
        }

        addAnswer(result.data.answer_html, result.data.latency_label);

        // New conversations get an id, so the next question joins the same thread.
        if (!idField.value && result.data.conversation_id) {
          idField.value = result.data.conversation_id;
        }

        if (counter) {
          counter.textContent = log.querySelectorAll('.chat-turn').length - 1;
        }

        scrollDown();
      })
      .catch(function () {
        busy(false);
        showError('The assistant could not be reached. Please check your connection and try again.');
      });
  });

  document.querySelectorAll('.suggestion').forEach(function (button) {
    button.addEventListener('click', function () {
      input.value = button.textContent.trim();
      input.focus();
    });
  });

  scrollDown();
})();
</script>
@endpush
