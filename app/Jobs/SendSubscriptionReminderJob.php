<?php

namespace App\Jobs;

use App\Mail\SubscriptionReminderMail;
use App\Models\Subscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendSubscriptionReminderJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Subscription $subscription
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // For a tenant subscription, we send the reminder to the tenant's owner email.
        $this->subscription->loadMissing(['tenant.owner']);

        $owner = $this->subscription->tenant->owner;

        if (! $owner || ! $owner->email) {
            return;
        }

        Mail::to($owner->email)
            ->send(new SubscriptionReminderMail($this->subscription));
    }
}
