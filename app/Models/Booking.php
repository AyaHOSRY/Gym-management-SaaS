<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'trainer_id',
        'title',
        'notes',
        'start_at',
        'end_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status'   => BookingStatus::class,
            'start_at' => 'datetime',
            'end_at'   => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', BookingStatus::Pending);
    }

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', BookingStatus::Confirmed);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('start_at', '>=', now())
            ->whereIn('status', [BookingStatus::Pending, BookingStatus::Confirmed]);
    }

    // ── Boot ──────────────────────────────────────────────────────────────────

    protected static function booted(): void
    {
        $flushCache = function (self $booking) {
            if ($booking->tenant_id) {
                \Illuminate\Support\Facades\Cache::forget('tenant:' . $booking->tenant_id . ':dashboard:owner');
                \Illuminate\Support\Facades\Cache::forget('tenant:' . $booking->tenant_id . ':dashboard:admin');
            }
        };

        static::saved($flushCache);
        static::deleted($flushCache);
    }
}
