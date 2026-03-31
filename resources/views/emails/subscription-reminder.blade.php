<x-mail::message>
# Subscription Expiring Soon

Hi {{ $subscription->tenant->owner->name ?? 'there' }},

This is a reminder that your subscription for **{{ $subscription->tenant->name }}** is set to expire on **{{ $subscription->expires_at->format('M d, Y') }}**.

Please renew your subscription to avoid any interruption in service.

<x-mail::button :url="url('/billing')">
Renew Now
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
