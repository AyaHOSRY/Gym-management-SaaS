<?php

namespace App\Http\Controllers;

use App\Enums\GymClassStatus;
use App\Models\GymClass;
use App\Models\User;
use App\Services\ClassBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

class GymClassController extends Controller
{
    public function __construct(private ClassBookingService $bookingService) {}

    /**
     * List upcoming classes with availability info.
     */
    public function index(Request $request): View
    {
        $tenantId   = \App\Support\TenantContext::get();
        $isUpcoming = $request->boolean('upcoming_only', true);
        $page       = $request->query('page', 1);
        $version    = \Illuminate\Support\Facades\Cache::get('tenant:' . $tenantId . ':classes:ver', 1);
        $cacheKey   = 'tenant:' . $tenantId . ':classes:v' . $version . ':upcoming_' . ($isUpcoming ? '1' : '0') . ':page_' . $page;

        $classes = \Illuminate\Support\Facades\Cache::remember($cacheKey, 3600, function () use ($isUpcoming) {
            return GymClass::withAvailability()
                ->with('trainer')
                ->when(
                    $isUpcoming,
                    fn ($q) => $q->upcoming(),
                    fn ($q) => $q->scheduled()
                )
                ->orderBy('starts_at')
                ->paginate(12);
        });

        $userBookedIds = $request->user()
            ? \App\Models\ClassBooking::withoutGlobalScopes()
                ->where('user_id', $request->user()->id)
                ->where('status', \App\Enums\ClassBookingStatus::Confirmed)
                ->pluck('gym_class_id')
                ->toArray()
            : [];

        return view('gym-classes.index', compact('classes', 'userBookedIds'));
    }

    /**
     * Show a single class with attendees and booking option.
     */
    public function show(GymClass $gymClass): View
    {
        $gymClass->loadCount([
            'classBookings as confirmed_count' => fn ($q) => $q->confirmed(),
        ]);
        $gymClass->load('trainer');

        $attendees   = $this->bookingService->attendees($gymClass);
        $isBooked    = Auth::check()
            ? $this->bookingService->isBooked(Auth::user(), $gymClass)
            : false;
        $available   = $this->bookingService->availableSlots($gymClass);

        return view('gym-classes.show', compact('gymClass', 'attendees', 'isBooked', 'available'));
    }

    /**
     * Create a new gym class (Owner / Admin only).
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'trainer_id'  => ['nullable', 'integer', 'exists:users,id'],
            'capacity'    => ['required', 'integer', 'min:1', 'max:500'],
            'starts_at'   => ['required', 'date', 'after:now'],
            'ends_at'     => ['required', 'date', 'after:starts_at'],
        ]);

        GymClass::create($data);

        return back()->with('success', 'Class created successfully.');
    }

    /**
     * Update a gym class.
     */
    public function update(Request $request, GymClass $gymClass): RedirectResponse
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

        return back()->with('success', 'Class updated successfully.');
    }

    /**
     * Cancel a class and notify attendees would happen here.
     */
    public function destroy(GymClass $gymClass): RedirectResponse
    {
        $gymClass->update(['status' => GymClassStatus::Cancelled]);

        return redirect()->route('gym-classes.index')
            ->with('success', 'Class cancelled.');
    }
}
