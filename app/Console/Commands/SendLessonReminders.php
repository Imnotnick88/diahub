<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Support\BookingMailer;
use Illuminate\Console\Command;

/** Emails the student and tutor the day before a confirmed lesson. */
class SendLessonReminders extends Command
{
    /** How far ahead a lesson is reminded, in hours. */
    public const HOURS_AHEAD = 24;

    protected $signature = 'bookings:remind';

    protected $description = 'Send a reminder email for every confirmed lesson starting within the next 24 hours';

    public function handle(): int
    {
        $due = Booking::query()
            ->approved()
            ->whereNull('reminder_sent_at')
            ->whereHas('availability', function ($query) {
                $query->whereBetween('starts_at', [now(), now()->addHours(self::HOURS_AHEAD)]);
            })
            ->with(['availability', 'student', 'tutor'])
            ->get();

        foreach ($due as $booking) {
            BookingMailer::send($booking, 'reminder');

            // Marked even when both people have emails off, so it is never retried.
            $booking->forceFill(['reminder_sent_at' => now()])->save();
        }

        $this->info($due->count().' lesson '.($due->count() === 1 ? 'reminder' : 'reminders').' sent.');

        return self::SUCCESS;
    }
}
