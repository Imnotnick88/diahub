<?php

namespace App\Http\Requests;

use App\Models\DiaboloProfile;
use App\Support\FieldLabels;
use App\Support\ProfilePhotoStorage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validation for a Diabololist profile (FR23, FR24). */
class DiaboloProfileRequest extends FormRequest
{
    /** Access is checked by middleware and the controller; this only validates. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:100'],
            'headline' => ['nullable', 'string', 'max:150'],
            'skill_level' => ['required', Rule::in(DiaboloProfile::SKILL_LEVELS)],
            'location' => ['required', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'years_active' => ['nullable', 'integer', 'min:0', 'max:80'],
            'career_history' => ['required', 'string', 'min:20', 'max:3000'],
            'achievements' => ['nullable', 'string', 'max:3000'],
            'available_for_events' => ['nullable', 'boolean'],

            'photo' => [
                $this->requiresPhoto() ? 'required' : 'nullable',
                'image',
                ProfilePhotoStorage::mimesRule(),
                'max:'.ProfilePhotoStorage::MAX_KILOBYTES,
            ],

            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'display_name.required' => 'Please give the name that should appear on your listing.',
            'career_history.required' => 'Please describe your diabolo background.',
            'career_history.min' => 'Please write at least 20 characters so organisers know who you are.',
            'skill_level.required' => 'Please choose a skill level.',
            'skill_level.in' => 'Please choose beginner, intermediate or advanced.',
            'location.required' => 'A city or town is needed so organisers can filter by it.',
            'years_active.integer' => 'Please give a whole number of years, or leave it blank.',
            'photo.required' => 'Please choose a profile picture.',
            'photo.image' => 'The file chosen is not an image. Please choose a JPG, PNG or WebP.',
            'photo.mimes' => 'The picture must be a JPG, PNG or WebP file.',
            'photo.max' => 'The picture must be 2 MB or smaller.',
            'contact_email.email' => 'Please give a valid email address, or leave it blank.',
            'website_url.url' => 'Please give a full address beginning with https://, or leave it blank.',
            'instagram_url.url' => 'Please give a full address beginning with https://, or leave it blank.',
            'youtube_url.url' => 'Please give a full address beginning with https://, or leave it blank.',
        ];
    }

    /**
     * Friendly field names for default messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return FieldLabels::forAll(array_keys($this->rules()));
    }

    /** An unticked checkbox is missing from the request, so default it to false. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'available_for_events' => $this->boolean('available_for_events'),
        ]);
    }

    /** A picture is required on create, optional on edit. */
    private function requiresPhoto(): bool
    {
        $profile = $this->route('profile');

        return ! ($profile instanceof DiaboloProfile) || blank($profile->getAttribute('photo_path'));
    }
}
