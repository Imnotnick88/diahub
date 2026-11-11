<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Readable names for form fields. */
class FieldLabels
{
    /**
     * Fields whose automatic label would be wrong or unhelpful.
     *
     * @var array<string, string>
     */
    public const OVERRIDES = [
        // Diabololist
        'display_name' => 'Name',
        'headline' => 'Specialty',
        'location' => 'City or town',
        'years_active' => 'Years playing',
        'photo' => 'Profile picture',
        'contact_email' => 'Contact email',
        'contact_phone' => 'Contact phone',
        'website_url' => 'Website',
        'instagram_url' => 'Instagram',
        'youtube_url' => 'YouTube',
        'available_for_events' => 'Availability for events',

        // Community Records
        'trick' => 'Trick',
        'catches' => 'Catches',
        'achieved_on' => 'Date achieved',
        'note' => 'Note',

        // Tutorial Hub.
        'video_url' => 'YouTube link',
        'contributor_name' => 'Contributor name',
        'contributor_country' => 'Contributor country',

        // Personal Practice Plan.
        'level' => 'Your level',
        'goal' => 'Goal',
        'hours_per_week' => 'Practice time per week',

        // Tutor Scheduling.
        'bio' => 'About your teaching',
        'years_teaching' => 'Years teaching',
        'offers_online' => 'How you teach',
        'offers_in_person' => 'How you teach',
        'hourly_rate' => 'Rate per hour',
        'slot_date' => 'Date',
        'slot_time' => 'Start time',
        'minutes' => 'Length',
        'capacity' => 'Places',
        'repeat_weeks' => 'Repeat',
        'mode' => 'How the lesson is given',
        'availability_id' => 'Time slot',
        'availability_ids' => 'Time slots',
        'party_size' => 'People attending',
        'response_note' => 'Reply to the student',

        // 3D Configurator and AI Colour Customiser
        'brand' => 'Brand',
        'cup_hex' => 'Cup colour',
        'axle_hex' => 'Axle colour',
        'string_hex' => 'String colour',
        'wanted' => 'Preferred colours',
        'purpose' => 'Intended use',

        // Tutor verification
        'organisation' => 'Club or organisation',
        'statement' => 'Teaching experience',
        'evidence' => 'Evidence file',

        // Moderation
        'review_note' => 'Note',
        'reason' => 'Reason for the request',
    ];

    /** The label for one field. */
    public static function for(string $field): string
    {
        $key = Str::afterLast($field, '.');

        return self::OVERRIDES[$key]
            ?? ucfirst(str_replace('_', ' ', $key));
    }

    /**
     * Lower-case labels for FormRequest::attributes().
     *
     * @param  list<string>  $fields
     * @return array<string, string>
     */
    public static function forAll(array $fields): array
    {
        $labels = [];

        foreach ($fields as $field) {
            $labels[$field] = lcfirst(self::for($field));
        }

        return $labels;
    }
}
