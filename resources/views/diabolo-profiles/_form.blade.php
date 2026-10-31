{{-- The Diabololist profile form, shared by create and edit (FR23, FR24). --}}
@php($editing = isset($profile))
@php($value = fn (string $field, $fallback = null) => old($field, $editing ? $profile->{$field} : $fallback))

<div class="card" style="max-width:720px;">
  <form method="POST"
        action="{{ $editing ? route('diabololist.update', $profile) : route('diabololist.store') }}"
        enctype="multipart/form-data">
    @csrf
    @if ($editing)
      @method('PUT')
    @endif

    <div class="eyebrow mb-16">Who you are</div>

    <x-field name="display_name" label="Name as it should appear">
      <input type="text" id="display_name" name="display_name" maxlength="100" required
             value="{{ $value('display_name', auth()->user()->name) }}"
             placeholder="Sam Wei Li">
    </x-field>

    <x-field name="headline" label="Specialty" hint="(optional, one line)">
      <input type="text" id="headline" name="headline" maxlength="150"
             value="{{ $value('headline') }}"
             placeholder="Stage performer, fire diabolo and duo acts">
    </x-field>

    <x-field name="skill_level" label="Skill level">
      <select id="skill_level" name="skill_level" required>
        @foreach ($skillLevels as $level)
          <option value="{{ $level }}" @selected($value('skill_level', 'beginner') === $level)>{{ ucfirst($level) }}</option>
        @endforeach
      </select>
    </x-field>

    <x-field name="location" label="City or town">
      <input type="text" id="location" name="location" maxlength="100" required
             value="{{ $value('location') }}"
             placeholder="Kuala Lumpur">
    </x-field>

    <x-field name="country" label="Country" hint="(optional)">
      <input type="text" id="country" name="country" maxlength="100"
             value="{{ $value('country') }}"
             placeholder="Malaysia">
    </x-field>

    <x-field name="years_active" label="Years playing" hint="(optional)">
      <input type="number" id="years_active" name="years_active" min="0" max="80"
             value="{{ $value('years_active') }}"
             placeholder="6">
    </x-field>

    <div class="string-divider mt-24 mb-24"></div>
    <div class="eyebrow mb-16">Your diabolo background</div>

    <x-field name="career_history" label="Career history" hint="(at least 20 characters)">
      <textarea id="career_history" name="career_history" rows="6" maxlength="3000" required
                placeholder="How you started, where you have performed or taught, the styles you work in.">{{ $value('career_history') }}</textarea>
    </x-field>

    <x-field name="achievements" label="Achievements" hint="(optional)">
      <textarea id="achievements" name="achievements" rows="5" maxlength="3000"
                placeholder="Competitions, records, notable shows. One per line reads well.">{{ $value('achievements') }}</textarea>
    </x-field>

    <div class="string-divider mt-24 mb-24"></div>
    <div class="eyebrow mb-16">Profile picture</div>

    @if ($editing && $profile->photo_url)
      <div class="flex items-center gap-14 mb-16">
        @include('diabolo-profiles._avatar', ['profile' => $profile, 'size' => 'avatar-lg'])
        <div class="text-faint mono" style="font-size:11px;">
          Current picture.<br>Choosing a new file replaces it.
        </div>
      </div>
    @endif

    <x-field name="photo"
             :label="$editing && $profile->photo_url ? 'Replace picture' : 'Choose a picture'"
             hint="(JPG, PNG or WebP, up to 2 MB)">
      <input type="file" id="photo" name="photo" accept="{{ $accept }}"
             @unless ($editing && $profile->photo_url) required @endunless>
    </x-field>

    <div class="string-divider mt-24 mb-24"></div>
    <div class="eyebrow mb-16">How organisers reach you</div>

    <p class="text-dim mb-16" style="font-size:12.5px; line-height:1.7;">
      Everything in this section is shown to signed-in accounts only, so
      your address stays off the open web. Fill in whichever you prefer.
    </p>

    <x-field name="contact_email" label="Email" hint="(optional)">
      <input type="email" id="contact_email" name="contact_email" maxlength="150"
             value="{{ $value('contact_email') }}"
             placeholder="you@example.com">
    </x-field>

    <x-field name="contact_phone" label="Phone" hint="(optional)">
      <input type="text" id="contact_phone" name="contact_phone" maxlength="40"
             value="{{ $value('contact_phone') }}"
             placeholder="+60 12 345 6789">
    </x-field>

    <x-field name="website_url" label="Website" hint="(optional)">
      <input type="url" id="website_url" name="website_url" maxlength="255"
             value="{{ $value('website_url') }}"
             placeholder="https://example.com">
    </x-field>

    <x-field name="instagram_url" label="Instagram" hint="(optional)">
      <input type="url" id="instagram_url" name="instagram_url" maxlength="255"
             value="{{ $value('instagram_url') }}"
             placeholder="https://instagram.com/yourname">
    </x-field>

    <x-field name="youtube_url" label="YouTube" hint="(optional)">
      <input type="url" id="youtube_url" name="youtube_url" maxlength="255"
             value="{{ $value('youtube_url') }}"
             placeholder="https://youtube.com/@yourchannel">
    </x-field>

    <div class="field {{ $errors->has('available_for_events') ? 'has-error' : '' }}">
      <label class="flex items-center gap-10" style="flex-direction:row;" for="available_for_events">
        <input type="checkbox" id="available_for_events" name="available_for_events" value="1"
               style="width:auto;"
               @checked((bool) $value('available_for_events', true))>
        <span>I am available to be booked for events</span>
      </label>
      @error('available_for_events')
        <p class="field-error" role="alert">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/></svg>
          <span>{{ $message }}</span>
        </p>
      @enderror
    </div>

    <div class="flex gap-10 mt-24" style="flex-wrap:wrap;">
      <button type="submit" class="btn btn-primary">
        {{ $editing ? 'Save and resubmit' : 'Submit for review' }}
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </button>
      <a href="{{ $editing ? route('diabololist.show', $profile) : route('diabololist.index') }}" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>
