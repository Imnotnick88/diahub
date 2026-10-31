{{-- Shared field set for the create and edit forms of the Tutorial Hub. --}}

@php($model = $tutorial ?? null)

<x-field name="video_url" label="YouTube link">
  <input type="url" id="video_url" name="video_url" value="{{ old('video_url', $model->video_url ?? '') }}" placeholder="https://www.youtube.com/watch?v=…">
</x-field>

<p class="text-faint mb-24" style="font-size:12px; margin-top:-8px;">
  Any YouTube channel is fine. Paste the link and the title, duration and
  channel name are filled in automatically, so you can leave the fields
  below blank unless you want to override them.
</p>

<x-field name="title" label="Title" hint="(optional if a link is given)">
  <input type="text" id="title" name="title" value="{{ old('title', $model->title ?? '') }}" placeholder="Taken from YouTube if left blank" maxlength="150">
</x-field>

<x-field name="skill_level" label="Skill level">
  <select id="skill_level" name="skill_level" required>
    <option value="" disabled @selected(old('skill_level', $model->skill_level ?? '') === '')>Select a level</option>
    @foreach ($skillLevels as $level)
      <option value="{{ $level }}" @selected(old('skill_level', $model->skill_level ?? '') === $level)>{{ ucfirst($level) }}</option>
    @endforeach
  </select>
</x-field>

<x-field name="description" label="Description">
  <textarea id="description" name="description" rows="3" maxlength="2000" placeholder="What does this tutorial teach?">{{ old('description', $model->description ?? '') }}</textarea>
</x-field>

<x-field name="duration" label="Duration" hint="(optional)">
  <input type="text" id="duration" name="duration" value="{{ old('duration', $model->duration ?? '') }}" placeholder="Taken from YouTube if left blank">
</x-field>

<hr class="string-divider mb-24">

<div class="grid grid-2">
  <x-field name="contributor_name" label="Contributor name" hint="(optional)">
    <input type="text" id="contributor_name" name="contributor_name" value="{{ old('contributor_name', $model->contributor_name ?? '') }}" placeholder="Leave blank for a featured tutorial">
  </x-field>
  <x-field name="contributor_country" label="Contributor country" hint="(optional)">
    <input type="text" id="contributor_country" name="contributor_country" value="{{ old('contributor_country', $model->contributor_country ?? '') }}" placeholder="e.g. Malaysia">
  </x-field>
</div>

<p class="text-faint" style="font-size:12px; margin-top:-6px;">Entering a contributor name moves this tutorial into the global contributions table instead of the featured cards.</p>
