<x-mail::message>
# Booking Confirmed

Hi {{ $booking->user->name }},

Your booking for **{{ $booking->gymClass->name ?? 'class' }}** has been confirmed!

**Status:** {{ ucfirst($booking->status->value) }}

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
