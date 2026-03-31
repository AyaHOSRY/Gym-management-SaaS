<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rules\Enum;

class BookingController extends Controller
{
    /**
     * GET /api/v1/bookings
     *
     * Supports filters: ?status=pending|confirmed|cancelled  ?upcoming=1
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $bookings = Booking::with(['user', 'trainer'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->boolean('upcoming'), fn ($q) => $q->upcoming())
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id))
            ->orderBy('start_at')
            ->paginate(20);

        return BookingResource::collection($bookings);
    }

    /**
     * GET /api/v1/bookings/{booking}
     */
    public function show(Booking $booking): BookingResource
    {
        return new BookingResource($booking->load(['user', 'trainer']));
    }

    /**
     * POST /api/v1/bookings
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title'      => ['required', 'string', 'max:255'],
            'notes'      => ['nullable', 'string'],
            'start_at'   => ['required', 'date', 'after:now'],
            'end_at'     => ['required', 'date', 'after:start_at'],
            'trainer_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $booking = Booking::create([
            ...$data,
            'user_id'    => $request->user()->id,
            'tenant_id'  => $request->user()->tenant_id,
            'status'     => BookingStatus::Pending,
        ]);

        return response()->json(
            new BookingResource($booking->load(['user', 'trainer'])),
            201
        );
    }

    /**
     * PUT /api/v1/bookings/{booking}
     */
    public function update(Request $request, Booking $booking): BookingResource
    {
        $data = $request->validate([
            'title'      => ['sometimes', 'string', 'max:255'],
            'notes'      => ['nullable', 'string'],
            'start_at'   => ['sometimes', 'date'],
            'end_at'     => ['sometimes', 'date', 'after:start_at'],
            'trainer_id' => ['nullable', 'integer', 'exists:users,id'],
            'status'     => ['sometimes', new Enum(BookingStatus::class)],
        ]);

        $booking->update($data);

        return new BookingResource($booking->fresh()->load(['user', 'trainer']));
    }

    /**
     * DELETE /api/v1/bookings/{booking}
     */
    public function destroy(Booking $booking): JsonResponse
    {
        $booking->delete();

        return response()->json(null, 204);
    }
}
