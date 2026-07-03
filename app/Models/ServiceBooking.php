<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class ServiceBooking extends Model
{
    public const OCCUPYING_STATUSES = [
        'requested',
        'confirmed',
        'assigned',
        'checked_in',
        'inspection',
        'in_progress',
        'ready_for_pickup',
    ];

    public const TIMELINE_FIELDS = [
        'checked_in' => 'check_in_at',
        'inspection' => 'inspection_at',
        'in_progress' => 'started_at',
        'ready_for_pickup' => 'ready_at',
        'done' => 'completed_at',
    ];

    protected $fillable = [
        'booking_code',
        'customer_id',
        'kendaraan_id',
        'preferred_date',
        'preferred_time',
        'complaint',
        'status',
        'service_id',
        'reviewed_by',
        'reviewed_at',
        'review_note',
        'assigned_mekanik_id',
        'confirmed_capacity_snapshot',
        'check_in_at',
        'inspection_at',
        'started_at',
        'ready_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'preferred_date' => 'date',
            'reviewed_at' => 'datetime',
            'confirmed_capacity_snapshot' => 'integer',
            'check_in_at' => 'datetime',
            'inspection_at' => 'datetime',
            'started_at' => 'datetime',
            'ready_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected function preferredDate(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => $value ? Carbon::parse($value)->toDateString() : null,
        );
    }

    public static function occupyingStatuses(): array
    {
        return self::OCCUPYING_STATUSES;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function kendaraan(): BelongsTo
    {
        return $this->belongsTo(Kendaraan::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function assignedMekanik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_mekanik_id');
    }

    public function syncOperationalStatus(string $status): void
    {
        $attributes = [
            'status' => $status,
        ];

        $timelineField = self::TIMELINE_FIELDS[$status] ?? null;

        if ($timelineField && $this->{$timelineField} === null) {
            $attributes[$timelineField] = now();
        }

        $this->update($attributes);
    }
}
