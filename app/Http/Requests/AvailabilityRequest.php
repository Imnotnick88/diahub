<?php

namespace App\Http\Requests;

use App\Models\Availability;
use App\Models\TutorProfile;
use App\Support\FieldLabels;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Validation for one slot a tutor opens (FR11). */
class AvailabilityRequest extends FormRequest
{
    /** How far ahead a tutor may open a slot, in months. */
    public const HORIZON_MONTHS = 12;

    /** The most weeks one weekly repeat may open at once. */
    public const REPEAT_MAX_WEEKS = 12;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'slot_date' => [
                'required',
                'date',
                'after_or_equal:'.now()->toDateString(),
                'before_or_equal:'.now()->addMonths(self::HORIZON_MONTHS)->toDateString(),
            ],
            'slot_time' => ['required', 'date_format:H:i'],
            'minutes' => ['required', 'integer', Rule::in(Availability::LENGTHS)],
            'capacity' => ['required', 'integer', 'min:1', 'max:'.Availability::MAX_CAPACITY],
            'repeat_weeks' => ['nullable', 'integer', 'min:1', 'max:'.self::REPEAT_MAX_WEEKS],
            'mode' => ['required', Rule::in(Availability::MODES)],
            'note' => ['nullable', 'string', 'max:160'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slot_date.required' => 'Please choose a date for the slot.',
            'slot_date.after_or_equal' => 'That date has already passed. Please choose today or later.',
            'slot_date.before_or_equal' => 'Please choose a date within the next '.self::HORIZON_MONTHS.' months.',
            'slot_time.required' => 'Please choose a start time.',
            'slot_time.date_format' => 'Please give the time as hours and minutes, for example 14:30.',
            'minutes.required' => 'Please choose how long the session runs.',
            'minutes.in' => 'Please choose one of the lengths offered.',
            'repeat_weeks.max' => 'A weekly repeat can open up to '.self::REPEAT_MAX_WEEKS.' weeks at once.',
            'capacity.required' => 'Please say how many students this slot can take.',
            'capacity.min' => 'A slot takes at least 1 student.',
            'capacity.max' => 'A slot can take at most '.Availability::MAX_CAPACITY.' students.',
            'capacity.integer' => 'Please give the number of places as a whole number.',
            'mode.required' => 'Please say whether this slot is online, in person, or either.',
            'mode.in' => 'Please choose online, in person, or either.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return FieldLabels::forAll(array_keys($this->rules()));
    }

    /** Cross-field checks, run only once each field is valid. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $start = $this->startsAt();

            if ($start === null) {
                return;
            }

            // Reject a time earlier today.
            if ($start->isPast()) {
                $validator->errors()->add('slot_time', 'That time has already gone. Please choose a later one.');

                return;
            }

            $profile = $this->tutorProfile();

            if ($profile === null) {
                return;
            }

            // A slot cannot be offered a way the tutor does not teach.
            $needed = $this->input('mode') === 'either'
                ? TutorProfile::MODES
                : [$this->input('mode')];

            foreach ($needed as $mode) {
                if (! $profile->offers($mode)) {
                    $validator->errors()->add(
                        'mode',
                        'Your profile does not offer '.strtolower(TutorProfile::labelForMode($mode))
                        .' lessons. Please change your profile first, or choose another option.'
                    );

                    return;
                }
            }

            // Nobody can be in two places at once.
            $minutes = (int) $this->input('minutes');

            $clash = $profile->availabilities()
                ->whereDate('starts_at', $start->toDateString())
                ->get()
                ->first(fn (Availability $existing): bool => $existing->overlaps($start, $minutes));

            if ($clash !== null) {
                $validator->errors()->add(
                    'slot_time',
                    'That overlaps the slot you already have at '.$clash->starts_at->format('g:i A')
                    .' ('.$clash->length_label.').'
                );
            }
        });
    }

    /** Date and time as one moment, or null if either is missing. */
    public function startsAt(): ?Carbon
    {
        $date = $this->input('slot_date');
        $time = $this->input('slot_time');

        if (! is_string($date) || ! is_string($time)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d H:i', $date.' '.$time);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * The slot as it should be stored.
     *
     * @return array<string, mixed>
     */
    public function slot(): array
    {
        return [
            'starts_at' => $this->startsAt(),
            'minutes' => (int) $this->input('minutes'),
            'capacity' => (int) $this->input('capacity', 1),
            'mode' => $this->input('mode'),
            'note' => $this->input('note'),
        ];
    }

    /** How many weeks in a row to open, 1 for just this date. */
    public function repeatWeeks(): int
    {
        return max(1, min(self::REPEAT_MAX_WEEKS, (int) $this->input('repeat_weeks', 1)));
    }

    /** The signed-in tutor's profile. */
    private function tutorProfile(): ?TutorProfile
    {
        $user = $this->user();

        return $user === null
            ? null
            : TutorProfile::query()->where('user_id', $user->id)->first();
    }
}
