<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

use App\Models\Subscription;
use App\Jobs\SendSubscriptionReminderJob;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    $expiringSubscriptions = Subscription::active()
        ->whereBetween('expires_at', [now(), now()->addDays(3)])
        ->get();

    foreach ($expiringSubscriptions as $subscription) {
        dispatch(new SendSubscriptionReminderJob($subscription));
    }
})->daily();
