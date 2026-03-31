<?php

namespace App\Models;

use App\Enums\ClassBookingStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassBooking extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'gym_class_id',
        'user_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => ClassBookingStatus::class,
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function gymClass(): BelongsTo
    {
        return $this->belongsTo(GymClass::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', ClassBookingStatus::Confirmed);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    // ── Boot ──────────────────────────────────────────────────────────────────

    protected static function booted(): void
    {
        static::created(function (self $booking): void {
            dispatch(new \App\Jobs\SendBookingConfirmationJob($booking));
        });

        $flushCache = function (self $booking) {
            if ($booking->tenant_id) {
                $id  = $booking->tenant_id;
                $ver = 'tenant:' . $id . ':classes:ver';
                \Illuminate\Support\Facades\Cache::put($ver, \Illuminate\Support\Facades\Cache::get($ver, 1) + 1);
                \Illuminate\Support\Facades\Cache::forget('tenant:' . $id . ':dashboard:owner');
                \Illuminate\Support\Facades\Cache::forget('tenant:' . $id . ':dashboard:admin');
            }
        };

        static::saved($flushCache);
        static::deleted($flushCache);
    }
}
