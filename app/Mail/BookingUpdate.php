<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** One booking email: a request, an answer, a cancellation or a reminder (FR13). */
class BookingUpdate extends Mailable
{
    use Queueable, SerializesModels;

    /** The kinds of update, and who each one goes to. */
    public const KINDS = [
        'requested' => 'tutor',
        'approved' => 'student',
        'rejected' => 'student',
        'cancelled' => 'tutor',
        'reminder' => 'both',
    ];

    public function __construct(
        public Booking $booking,
        public string $kind,
        public User $recipient,
    ) {
    }

    public function envelope(): Envelope
    {
        $other = $this->otherPerson();

        $subject = match ($this->kind) {
            'requested' => 'New lesson request from '.$other,
            'approved' => $other.' confirmed your lesson',
            'rejected' => $other.' declined your lesson request',
            'cancelled' => $other.' called off a lesson',
            'reminder' => 'Reminder: your lesson with '.$other.' is coming up',
        };

        return new Envelope(subject: $subject.' | DiaHub');
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.booking-update',
            with: [
                'other' => $this->otherPerson(),
                'when' => $this->booking->when_label,
                'mode' => $this->booking->mode_label,
                'place' => $this->booking->availability?->note,
                'isTutor' => $this->recipientIsTutor(),
                'link' => route('bookings.index', $this->recipientIsTutor() ? ['view' => 'requests'] : []),
                'settings' => route('profile.edit'),
            ],
        );
    }

    private function recipientIsTutor(): bool
    {
        return $this->recipient->id === $this->booking->tutor_id;
    }

    /** The name of the person on the other side of the booking. */
    private function otherPerson(): string
    {
        $other = $this->recipientIsTutor() ? $this->booking->student : $this->booking->tutor;

        return $other?->name ?? 'A DiaHub member';
    }
}
