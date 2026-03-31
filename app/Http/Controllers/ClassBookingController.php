<?php

namespace App\Http\Controllers;

use App\Exceptions\AlreadyBookedException;
use App\Exceptions\ClassFullException;
use App\Exceptions\ClassNotBookableException;
use App\Models\ClassBooking;
use App\Models\GymClass;
use App\Services\ClassBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClassBookingController extends Controller
{
    public function __construct(private ClassBookingService $bookingService) {}

    /**
     * Book the authenticated user into a gym class.
     *
     * POST /gym-classes/{gymClass}/book
     */
    public function store(Request $request, GymClass $gymClass): RedirectResponse
    {
        abort_unless($request->user()->hasRole('Member'), 403, 'Only members can book classes.');

        try {
            $this->bookingService->book($request->user(), $gymClass);

            return back()->with('success', "You're booked into \"{$gymClass->name}\"!");
        } catch (ClassFullException $e) {
            return back()->with('error', $e->getMessage());
        } catch (AlreadyBookedException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ClassNotBookableException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Cancel the authenticated user's booking for a gym class.
     *
     * DELETE /gym-classes/{gymClass}/book
     */
    public function destroy(Request $request, GymClass $gymClass): RedirectResponse
    {
        abort_unless($request->user()->hasRole('Member'), 403, 'Only members can cancel bookings.');

        $booking = ClassBooking::withoutGlobalScopes()
            ->where('gym_class_id', $gymClass->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $this->bookingService->cancel($booking);

        return back()->with('success', "Your booking for \"{$gymClass->name}\" has been cancelled.");
    }
}
