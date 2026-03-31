<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\AlreadyBookedException;
use App\Exceptions\ClassFullException;
use App\Exceptions\ClassNotBookableException;
use App\Http\Controllers\Controller;
use App\Http\Resources\ClassBookingResource;
use App\Models\ClassBooking;
use App\Models\GymClass;
use App\Services\ClassBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class ClassBookingController extends Controller
{
    public function __construct(private ClassBookingService $bookingService) {}

    /**
     * GET /api/v1/gym-classes/{gymClass}/bookings
     *
     * List all confirmed bookings for a class (Owner / Admin).
     */
    public function index(GymClass $gymClass): AnonymousResourceCollection
    {
        $bookings = ClassBooking::withoutGlobalScopes()
            ->with('user')
            ->where('gym_class_id', $gymClass->id)
            ->confirmed()
            ->paginate(50);

        return ClassBookingResource::collection($bookings);
    }

    /**
     * GET /api/v1/my-bookings
     *
     * The authenticated user's own class bookings.
     */
    public function myBookings(Request $request): AnonymousResourceCollection
    {
        $bookings = ClassBooking::withoutGlobalScopes()
            ->with(['gymClass.trainer'])
            ->where('user_id', $request->user()->id)
            ->where('status', \App\Enums\ClassBookingStatus::Confirmed)
            ->orderByDesc('created_at')
            ->paginate(20);

        return ClassBookingResource::collection($bookings);
    }

    /**
     * POST /api/v1/gym-classes/{gymClass}/bookings
     *
     * Book the authenticated user into a class.
     */
    public function store(Request $request, GymClass $gymClass): JsonResponse
    {
        try {
            $booking = $this->bookingService->book($request->user(), $gymClass);

            return response()->json(
                new ClassBookingResource($booking->load('gymClass')),
                Response::HTTP_CREATED
            );
        } catch (ClassFullException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_CONFLICT);
        } catch (AlreadyBookedException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_CONFLICT);
        } catch (ClassNotBookableException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * DELETE /api/v1/gym-classes/{gymClass}/bookings
     *
     * Cancel the authenticated user's booking.
     */
    public function destroy(Request $request, GymClass $gymClass): JsonResponse
    {
        $booking = ClassBooking::withoutGlobalScopes()
            ->where('gym_class_id', $gymClass->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $this->bookingService->cancel($booking);

        return response()->json(['message' => 'Booking cancelled.']);
    }
}
