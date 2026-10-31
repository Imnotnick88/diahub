<?php

namespace App\Http\Requests;

use App\Models\Tutorial;
use App\Support\FieldLabels;
use Illuminate\Foundation\Http\FormRequest;

/** Validation rules shared by the store and update actions of the Tutorial Hub module. */
class TutorialRequest extends FormRequest
{
    /** Determine whether the user is authorised to make this request. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Title may be blank if a YouTube link is given; it is filled from the video.
            'title' => ['nullable', 'required_without:video_url', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'skill_level' => ['required', 'in:'.implode(',', Tutorial::SKILL_LEVELS)],
            'video_url' => [
                'nullable',
                'url',
                'max:255',
                // Any channel is fine, but it must be a YouTube video.
                'regex:%(?:youtube\.com/(?:watch\?|embed/|shorts/|v/|live/)|youtu\.be/)%i',
            ],
            'duration' => ['nullable', 'string', 'max:20', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'contributor_name' => ['nullable', 'string', 'max:100'],
            'contributor_country' => ['nullable', 'string', 'max:100'],
            // Used as the note when a tutor submits a change request.
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Get the custom messages for the validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required_without' => 'Enter a title, or paste a YouTube link and one will be filled in for you.',
            'skill_level.required' => 'Please choose a skill level.',
            'skill_level.in' => 'The skill level must be beginner, intermediate or advanced.',
            'video_url.url' => 'The video link must be a valid URL, for example https://www.youtube.com/watch?v=…',
            'video_url.regex' => 'That is not a YouTube link. Paste a youtube.com or youtu.be address from any channel.',
            'duration.regex' => 'The duration should be written as minutes:seconds, for example 6:42.',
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
}
