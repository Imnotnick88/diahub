<?php

namespace App\Http\Requests;

use App\Models\Record;
use App\Support\FieldLabels;
use Illuminate\Foundation\Http\FormRequest;

/** Validation for a logged record (FR27). */
class RecordRequest extends FormRequest
{
    /** The furthest back a date may be, in years. */
    public const OLDEST_YEARS = 30;

    /** Authorisation is handled by the route middleware; this request only validates. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'trick' => ['required', 'string', 'min:3', 'max:100'],

            // Anything over a million catches is treated as a typo.
            'catches' => ['required', 'integer', 'min:1', 'max:1000000'],

            'achieved_on' => [
                'required',
                'date',
                'after_or_equal:'.now()->subYears(self::OLDEST_YEARS)->toDateString(),
                'before_or_equal:'.now()->toDateString(),
            ],

            // A video is required so every record can be checked.
            'video_url' => ['required', 'url', 'max:255', 'regex:'.self::YOUTUBE_PATTERN],

            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** The addresses a YouTube video can be reached by. */
    private const YOUTUBE_PATTERN =
        '%^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|v/)|youtu\.be/)[A-Za-z0-9_-]{11}%i';

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'trick.required' => 'Please name the trick, for example "two diabolo shuffle".',
            'trick.min' => 'Please give the full name of the trick.',
            'catches.required' => 'Please give the number of catches you made.',
            'catches.integer' => 'Please give a whole number of catches.',
            'catches.min' => 'A record needs at least one catch.',
            'catches.max' => 'That is more catches than anyone has ever made. Please check the number.',
            'achieved_on.required' => 'Please give the date you set this record.',
            'achieved_on.before_or_equal' => 'That date is in the future. Please give the day you actually set it.',
            'achieved_on.after_or_equal' => 'Please give a date within the last '.self::OLDEST_YEARS.' years.',
            'video_url.required' => 'Please link a video of the record. Every record on the board is backed by one.',
            'video_url.url' => 'Please give a full address beginning with https://.',
            'video_url.regex' => 'Please give a YouTube address. A normal link, a youtu.be link or a Shorts link all work.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return FieldLabels::forAll(array_keys($this->rules()));
    }

    /** Tidy the input before it is judged. */
    protected function prepareForValidation(): void
    {
        $trick = $this->input('trick');

        if (is_string($trick)) {
            $this->merge(['trick' => trim(preg_replace('/\s+/', ' ', $trick) ?? $trick)]);
        }
    }

    /**
     * The record as stored, with its grouping key and video ID.
     *
     * @return array<string, mixed>
     */
    public function record(): array
    {
        $fields = $this->only(Record::EDITABLE_FIELDS);

        $fields['trick_key'] = Record::keyFor($fields['trick']);
        $fields['video_id'] = Record::videoIdWithin($fields['video_url']);

        return $fields;
    }
}
