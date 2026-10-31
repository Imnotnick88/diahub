<?php

namespace App\Support;

use App\Mail\BookingUpdate;
use App\Models\Booking;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Sends booking emails to whoever needs to know, if they have them turned on. */
class BookingMailer
{
    /** Send one update; a mail failure never stops the booking itself. */
    public static function send(Booking $booking, string $kind): void
    {
        $booking->loadMissing(['student', 'tutor', 'availability']);

        $recipients = match (BookingUpdate::KINDS[$kind]) {
            'tutor' => [$booking->tutor],
            'student' => [$booking->student],
            'both' => [$booking->student, $booking->tutor],
        };

        foreach ($recipients as $recipient) {
            if ($recipient === null || ! $recipient->notify_email || blank($recipient->email)) {
                continue;
            }

            try {
                Mail::to($recipient->email, $recipient->name)
                    ->send(new BookingUpdate($booking, $kind, $recipient));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
