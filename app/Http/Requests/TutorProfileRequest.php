<?php

namespace App\Http\Requests;

use App\Models\TutorProfile;
use App\Support\FieldLabels;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validation for a tutor's own listing (FR10). */
class TutorProfileRequest extends FormRequest
{
    /** The highest indicative hourly rate the form will take, in ringgit. */
    public const RATE_CEILING = 2000;

    /** Only tutors reach this via route middleware; this only validates. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'min:2', 'max:80'],
            'headline' => ['nullable', 'string', 'max:120'],
            'bio' => ['required', 'string', 'min:20', 'max:2000'],
            'skill_level' => ['required', Rule::in(TutorProfile::SKILL_LEVELS)],
            'location' => ['required', 'string', 'max:80'],
            'years_teaching' => ['nullable', 'integer', 'min:0', 'max:70'],

            'offers_online' => ['nullable', 'boolean'],
            'offers_in_person' => ['nullable', 'boolean'],

            'hourly_rate' => ['nullable', 'integer', 'min:0', 'max:'.self::RATE_CEILING],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'display_name.required' => 'Please give the name students should see.',
            'bio.required' => 'Please say something about how you teach.',
            'bio.min' => 'Please write at least 20 characters, so a student knows what to expect.',
            'skill_level.required' => 'Please choose the level you mainly teach.',
            'skill_level.in' => 'Please choose beginner, intermediate or advanced.',
            'location.required' => 'Please give the city or town you teach in. Put "Online only" if you never meet in person.',
            'years_teaching.integer' => 'Please give a whole number of years, or leave it blank.',
            'hourly_rate.integer' => 'Please give a whole number of ringgit, or leave it blank.',
            'hourly_rate.max' => 'Please check that rate. The form takes up to RM '.number_format(self::RATE_CEILING).' an hour.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return FieldLabels::forAll(array_keys($this->rules()));
    }

    /** An unticked box is missing from the request, so default it to false. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'offers_online' => $this->boolean('offers_online'),
            'offers_in_person' => $this->boolean('offers_in_person'),
        ]);
    }

    /** A tutor must offer online or in-person teaching. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->boolean('offers_online') && ! $this->boolean('offers_in_person')) {
                $validator->errors()->add(
                    'offers_online',
                    'Please tick at least one of online or in-person. Nothing can be booked otherwise.'
                );
            }
        });
    }

    /**
     * The profile as it should be stored.
     *
     * @return array<string, mixed>
     */
    public function profile(): array
    {
        return $this->only(TutorProfile::EDITABLE_FIELDS);
    }
}
