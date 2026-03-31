<?php

namespace App\Services;

use App\Enums\ClassBookingStatus;
use App\Enums\GymClassStatus;
use App\Exceptions\AlreadyBookedException;
use App\Exceptions\ClassFullException;
use App\Exceptions\ClassNotBookableException;
use App\Models\ClassBooking;
use App\Models\GymClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ClassBookingService
{
    /**
     * Book a gym class for a user.
     *
     * The class row is locked with SELECT … FOR UPDATE inside a transaction so
     * that two simultaneous requests cannot both see "1 slot left" and both
     * succeed — one will wait and then see capacity = 0.
     *
     * @throws ClassNotBookableException
     * @throws AlreadyBookedException
     * @throws ClassFullException
     */
    public function book(User $user, GymClass $gymClass): ClassBooking
    {
        return DB::transaction(function () use ($user, $gymClass): ClassBooking {

            // Re-fetch with a write lock to serialize concurrent requests.
            $locked = GymClass::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($gymClass->id);

            // ── Guard: class must be in a bookable state ──────────────────────
            if (! $locked->status->isBookable()) {
                throw new ClassNotBookableException(
                    "the class is {$locked->status->label()}."
                );
            }

            if ($locked->starts_at->isPast()) {
                throw new ClassNotBookableException('the class has already started or ended.');
            }

            // ── Guard: no duplicate active booking ────────────────────────────
            $existing = ClassBooking::withoutGlobalScopes()
                ->where('gym_class_id', $locked->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existing !== null) {
                if ($existing->status === ClassBookingStatus::Confirmed) {
                    throw new AlreadyBookedException($locked->name);
                }

                // Previous booking was cancelled — re-confirm it if there's room.
                $confirmedCount = ClassBooking::withoutGlobalScopes()
                    ->where('gym_class_id', $locked->id)
                    ->where('status', ClassBookingStatus::Confirmed)
                    ->count();

                if ($confirmedCount >= $locked->capacity) {
                    throw new ClassFullException($locked->name);
                }

                $existing->update(['status' => ClassBookingStatus::Confirmed]);

                return $existing->fresh();
            }

            // ── Guard: capacity check ─────────────────────────────────────────
            $confirmedCount = ClassBooking::withoutGlobalScopes()
                ->where('gym_class_id', $locked->id)
                ->where('status', ClassBookingStatus::Confirmed)
                ->count();

            if ($confirmedCount >= $locked->capacity) {
                throw new ClassFullException($locked->name);
            }

            // ── Create the booking ────────────────────────────────────────────
            return ClassBooking::withoutGlobalScopes()->create([
                'tenant_id'    => $locked->tenant_id,
                'gym_class_id' => $locked->id,
                'user_id'      => $user->id,
                'status'       => ClassBookingStatus::Confirmed,
            ]);
        });
    }

    /**
     * Cancel a booking.
     */
    public function cancel(ClassBooking $booking): ClassBooking
    {
        if ($booking->status === ClassBookingStatus::Cancelled) {
            return $booking;
        }

        $booking->update(['status' => ClassBookingStatus::Cancelled]);

        return $booking->fresh();
    }

    /**
     * Number of remaining open spots for a class.
     */
    public function availableSlots(GymClass $gymClass): int
    {
        $confirmed = ClassBooking::withoutGlobalScopes()
            ->where('gym_class_id', $gymClass->id)
            ->where('status', ClassBookingStatus::Confirmed)
            ->count();

        return max(0, $gymClass->capacity - $confirmed);
    }

    /**
     * Check whether a user has an active (confirmed) booking for a class.
     */
    public function isBooked(User $user, GymClass $gymClass): bool
    {
        return ClassBooking::withoutGlobalScopes()
            ->where('gym_class_id', $gymClass->id)
            ->where('user_id', $user->id)
            ->where('status', ClassBookingStatus::Confirmed)
            ->exists();
    }

    /**
     * All confirmed bookings for a class (with attendee info).
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function attendees(GymClass $gymClass)
    {
        return ClassBooking::withoutGlobalScopes()
            ->with('user')
            ->where('gym_class_id', $gymClass->id)
            ->where('status', ClassBookingStatus::Confirmed)
            ->get();
    }
}
