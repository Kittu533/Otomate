<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

class Service extends Model
{
    public const OPERATIONAL_WORKFLOW = [
        'queued',
        'checked_in',
        'inspection',
        'in_progress',
        'ready_for_pickup',
        'done',
    ];

    public const MEKANIK_OPERATIONAL_WORKFLOW = [
        'queued',
        'checked_in',
        'inspection',
        'in_progress',
        'ready_for_pickup',
    ];

    public $timestamps = false;

    protected $fillable = [
        'kendaraan_id',
        'mekanik_id',
        'assigned_mekanik_id',
        'tanggal',
        'keluhan',
        'status',
        'operational_status',
        'odometer_saat_service',
        'total_biaya',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'odometer_saat_service' => 'integer',
            'total_biaya' => 'decimal:2',
        ];
    }

    public function kendaraan(): BelongsTo
    {
        return $this->belongsTo(Kendaraan::class);
    }

    public function mekanik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mekanik_id');
    }

    public function assignedMekanik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_mekanik_id');
    }

    public function serviceDetails(): HasMany
    {
        return $this->hasMany(ServiceDetail::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(ServiceReview::class);
    }

    public function booking(): HasOne
    {
        return $this->hasOne(ServiceBooking::class);
    }

    public static function operationalWorkflow(): array
    {
        return self::OPERATIONAL_WORKFLOW;
    }

    public static function mekanikOperationalWorkflow(): array
    {
        return self::MEKANIK_OPERATIONAL_WORKFLOW;
    }

    public function canTransitionToOperationalStatus(string $status): bool
    {
        $currentIndex = array_search($this->operational_status, self::OPERATIONAL_WORKFLOW, true);
        $nextIndex = array_search($status, self::OPERATIONAL_WORKFLOW, true);

        return is_int($currentIndex) && is_int($nextIndex) && $nextIndex === $currentIndex + 1;
    }

    public function hasSettledPayment(): bool
    {
        return $this->payments()
            ->whereIn('status', Payment::settledStatuses())
            ->exists();
    }

    public function updateOperationalStatus(string $status): void
    {
        $currentStatus = static::query()
            ->whereKey($this->getKey())
            ->value('operational_status');

        if ($currentStatus !== $this->operational_status) {
            throw ValidationException::withMessages([
                'operational_status' => 'Status operasional servis sudah berubah. Muat ulang data lalu coba lagi.',
            ]);
        }

        if (! $this->canTransitionToOperationalStatus($status)) {
            throw ValidationException::withMessages([
                'operational_status' => 'Status operasional harus mengikuti alur pengerjaan servis.',
            ]);
        }

        $this->update([
            'operational_status' => $status,
        ]);

        $this->syncBookingOperationalStatus($status);
        $this->finalizeWhenPaymentSettled();
    }

    public function finalizeWhenPaymentSettled(): bool
    {
        if ($this->operational_status !== 'ready_for_pickup' || ! $this->hasSettledPayment()) {
            return false;
        }

        $this->update([
            'operational_status' => 'done',
        ]);

        $this->syncBookingOperationalStatus('done');

        return true;
    }

    private function syncBookingOperationalStatus(string $status): void
    {
        $booking = $this->relationLoaded('booking') ? $this->booking : $this->booking()->first();

        if (! $booking) {
            return;
        }

        $booking->syncOperationalStatus($status);
        $booking->refresh();
        $this->setRelation('booking', $booking);
    }
}
