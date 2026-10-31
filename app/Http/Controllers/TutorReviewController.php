<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\TutorReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Students rate a lesson once it has finished. */
class TutorReviewController extends Controller
{
    /** Leave a rating, or change the one already left for this lesson. */
    public function save(Request $request, Booking $booking): RedirectResponse
    {
        $user = $request->user();

        abort_unless($booking->isReviewableBy($user), 403, 'Only the student of a finished lesson can rate it.');

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:'.TutorReview::MIN_RATING.','.TutorReview::MAX_RATING],
            'comment' => ['nullable', 'string', 'max:500'],
            'is_anonymous' => ['nullable', 'boolean'],
        ], [
            'rating.required' => 'Please choose a rating from 1 to 5 stars.',
            'rating.between' => 'Please choose a rating from 1 to 5 stars.',
            'comment.max' => 'Please keep your comment under 500 characters.',
        ]);

        $review = TutorReview::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'tutor_id' => $booking->tutor_id,
                'student_id' => $user->id,
                'rating' => (int) $validated['rating'],
                'comment' => filled($validated['comment'] ?? null) ? trim($validated['comment']) : null,
                'is_anonymous' => $request->boolean('is_anonymous'),
            ]
        );

        return back()->with('status', $review->wasRecentlyCreated
            ? 'Thank you, your rating has been added to the tutor\'s page.'
            : 'Your rating has been updated.');
    }

    public function destroy(Request $request, TutorReview $review): RedirectResponse
    {
        abort_unless($review->isRemovableBy($request->user()), 403);

        $review->delete();

        return back()->with('status', 'The rating has been removed.');
    }
}
