<?php

namespace App\Services;

use App\Models\ServiceBooking;

class ServiceBookingSlotService
{
    public function slotCapacity(): int
    {
        return max(1, (int) config('workshop.booking.slot_capacity', 1));
    }

    public function isFull(string $date, string $time): bool
    {
        return $this->occupiedCount($date, $time) >= $this->slotCapacity();
    }

    public function occupiedCount(string $date, string $time): int
    {
        return ServiceBooking::query()
            ->whereDate('preferred_date', $date)
            ->where('preferred_time', $time)
            ->whereIn('status', ServiceBooking::occupyingStatuses())
            ->count();
    }
}
