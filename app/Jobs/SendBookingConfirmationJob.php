<?php

namespace App\Jobs;

use App\Mail\BookingConfirmedMail;
use App\Models\ClassBooking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendBookingConfirmationJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public ClassBooking $booking
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Load relationships needed for the email to prevent N+1 or missing data
        $this->booking->loadMissing(['user', 'gymClass']);

        if (! $this->booking->user->email) {
            return;
        }

        Mail::to($this->booking->user->email)
            ->send(new BookingConfirmedMail($this->booking));
    }
}
