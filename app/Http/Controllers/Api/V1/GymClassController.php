<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\GymClassStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\GymClassResource;
use App\Models\GymClass;
use App\Services\ClassBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rules\Enum;

class GymClassController extends Controller
{
    public function __construct(private ClassBookingService $bookingService) {}

    /**
     * GET /api/v1/gym-classes
     *
     * Supports: ?upcoming=1  ?status=scheduled|cancelled|completed
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $classes = GymClass::withAvailability()
            ->with('trainer')
            ->when($request->boolean('upcoming'), fn ($q) => $q->upcoming())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('starts_at')
            ->paginate(20);

        return GymClassResource::collection($classes);
    }

    /**
     * GET /api/v1/gym-classes/{gymClass}
     */
    public function show(GymClass $gymClass): GymClassResource
    {
        $gymClass->loadCount([
            'classBookings as confirmed_count' => fn ($q) => $q->confirmed(),
        ]);
        $gymClass->load('trainer');

        return new GymClassResource($gymClass);
    }

    /**
     * POST /api/v1/gym-classes
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'trainer_id'  => ['nullable', 'integer', 'exists:users,id'],
            'capacity'    => ['required', 'integer', 'min:1', 'max:500'],
            'starts_at'   => ['required', 'date', 'after:now'],
            'ends_at'     => ['required', 'date', 'after:starts_at'],
        ]);

        $gymClass = GymClass::create($data);
        $gymClass->load('trainer');

        return response()->json(new GymClassResource($gymClass), 201);
    }

    /**
     * PUT /api/v1/gym-classes/{gymClass}
     */
    public function update(Request $request, GymClass $gymClass): GymClassResource
    {
        $data = $request->validate([
            'name'        => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'trainer_id'  => ['nullable', 'integer', 'exists:users,id'],
            'capacity'    => ['sometimes', 'integer', 'min:1', 'max:500'],
            'starts_at'   => ['sometimes', 'date'],
            'ends_at'     => ['sometimes', 'date', 'after:starts_at'],
            'status'      => ['sometimes', new Enum(GymClassStatus::class)],
        ]);

        $gymClass->update($data);

        return new GymClassResource($gymClass->fresh()->load('trainer'));
    }

    /**
     * DELETE /api/v1/gym-classes/{gymClass}
     *
     * Soft-cancels rather than deletes to preserve booking history.
     */
    public function destroy(GymClass $gymClass): JsonResponse
    {
        $gymClass->update(['status' => GymClassStatus::Cancelled]);

        return response()->json(['message' => 'Class cancelled.']);
    }

    /**
     * GET /api/v1/gym-classes/{gymClass}/slots
     *
     * Returns a quick availability summary.
     */
    public function slots(GymClass $gymClass): JsonResponse
    {
        return response()->json([
            'capacity'        => $gymClass->capacity,
            'available_slots' => $this->bookingService->availableSlots($gymClass),
            'is_full'         => $gymClass->capacity - $this->bookingService->availableSlots($gymClass) >= $gymClass->capacity,
        ]);
    }
}
