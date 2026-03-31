<?php

namespace App\Models;

use App\Enums\ClassBookingStatus;
use App\Enums\GymClassStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GymClass extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'trainer_id',
        'name',
        'description',
        'capacity',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status'    => GymClassStatus::class,
            'starts_at' => 'datetime',
            'ends_at'   => 'datetime',
            'capacity'  => 'integer',
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function classBookings(): HasMany
    {
        return $this->hasMany(ClassBooking::class);
    }

    /** Only active (non-cancelled) bookings count against capacity. */
    public function confirmedBookings(): HasMany
    {
        return $this->hasMany(ClassBooking::class)
            ->where('status', ClassBookingStatus::Confirmed);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', GymClassStatus::Scheduled);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->scheduled()->where('starts_at', '>', now());
    }

    public function scopeWithAvailability(Builder $query): Builder
    {
        return $query->withCount([
            'classBookings as confirmed_count' => fn ($q) => $q->where('status', ClassBookingStatus::Confirmed),
        ]);
    }

    // ── Computed helpers ──────────────────────────────────────────────────────

    /**
     * Available spots. Requires withAvailability() scope or a loaded confirmedBookings count.
     */
    public function availableSlots(): int
    {
        $confirmed = $this->confirmed_count
            ?? $this->confirmedBookings()->count();

        return max(0, $this->capacity - $confirmed);
    }

    public function isFull(): bool
    {
        return $this->availableSlots() === 0;
    }

    public function isBookable(): bool
    {
        return $this->status->isBookable()
            && $this->starts_at->isFuture()
            && ! $this->isFull();
    }

    // ── Boot ──────────────────────────────────────────────────────────────────

    protected static function booted(): void
    {
        $flushCache = function (self $gymClass) {
            $ver = 'tenant:' . $gymClass->tenant_id . ':classes:ver';
            \Illuminate\Support\Facades\Cache::put($ver, \Illuminate\Support\Facades\Cache::get($ver, 1) + 1);
        };

        static::saved($flushCache);
        static::deleted($flushCache);
    }
}
