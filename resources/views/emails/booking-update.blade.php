<x-mail::message>
# Hi {{ $recipient->name }},

@switch($kind)
@case('requested')
**{{ $other }}** would like to book a lesson with you. Please accept or decline the request on DiaHub.
@break
@case('approved')
Good news: **{{ $other }}** has confirmed your lesson, so it is going ahead.
@break
@case('rejected')
**{{ $other }}** is not able to take your lesson request this time.
@break
@case('cancelled')
**{{ $other }}** has called off their lesson with you, and the slot is back on your calendar.
@break
@case('reminder')
This is a reminder that your lesson {{ $isTutor ? 'teaching' : 'with' }} **{{ $other }}** is coming up within the next day.
@break
@endswitch

<x-mail::panel>
**When:** {{ $when }}<br>
**How:** {{ $mode }}
@if ($booking->party_size > 1)
<br>**People attending:** {{ $booking->party_size }}
@endif
@if (filled($place))
<br>**Where or how to join:** {{ $place }}
@endif
@if ($kind === 'requested' && filled($booking->message))
<br>**Their message:** {{ $booking->message }}
@endif
@if (in_array($kind, ['approved', 'rejected', 'reminder'], true) && filled($booking->response_note))
<br>**Note from the tutor:** {{ $booking->response_note }}
@endif
</x-mail::panel>

<x-mail::button :url="$link">
Open my bookings
</x-mail::button>

Thanks,<br>
DiaHub

<x-mail::subcopy>
You are receiving this because booking emails are turned on for your account. You can turn them off at any time in [My profile]({{ $settings }}).
</x-mail::subcopy>
</x-mail::message>
