<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreServiceBookingRequest;
use App\Models\ServiceBooking;
use App\Services\AuditService;
use App\Services\ServiceBookingSlotService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceBookingController extends Controller
{
    public function index(Request $request): View
    {
        return view('customer.bookings.index', [
            'bookings' => ServiceBooking::query()
                ->with('kendaraan', 'assignedMekanik')
                ->whereHas('customer', fn ($query) => $query->where('user_id', $request->user()->id))
                ->latest('id')
                ->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('customer.bookings.create', [
            'kendaraans' => $request->user()->customer?->kendaraans()->orderBy('plat_nomor')->get() ?? collect(),
        ]);
    }

    public function show(Request $request, ServiceBooking $booking): View
    {
        $customer = $request->user()->customer;
        abort_unless($customer, 403);
        abort_unless($booking->customer_id === $customer->id, 403);

        $booking->load('kendaraan', 'assignedMekanik');

        return view('customer.bookings.show', [
            'booking' => $booking,
        ]);
    }

    public function store(
        StoreServiceBookingRequest $request,
        AuditService $auditService,
        ServiceBookingSlotService $slotService,
    ): RedirectResponse
    {
        $customer = $request->user()->customer;
        abort_unless($customer, 403);

        abort_unless(
            $customer->kendaraans()->whereKey($request->integer('kendaraan_id'))->exists(),
            403,
        );

        $date = $request->string('preferred_date')->toString();
        $time = $request->string('preferred_time')->toString();

        $booking = Cache::lock($slotService->lockKey($date, $time), 10)->block(
            5,
            function () use ($auditService, $customer, $date, $request, $slotService, $time): ServiceBooking {
                if ($slotService->isFull($date, $time)) {
                    throw ValidationException::withMessages([
                        'preferred_time' => 'Slot booking sudah penuh.',
                    ]);
                }

                $booking = ServiceBooking::create([
                    'customer_id' => $customer->id,
                    'kendaraan_id' => $request->integer('kendaraan_id'),
                    'preferred_date' => $date,
                    'preferred_time' => $time,
                    'complaint' => $request->string('complaint')->toString(),
                    'status' => 'requested',
                ]);

                $auditService->record(
                    'service_booking.created',
                    $booking,
                    [],
                    [
                        'customer_id' => $booking->customer_id,
                        'kendaraan_id' => $booking->kendaraan_id,
                        'preferred_date' => $booking->preferred_date?->toDateString(),
                        'preferred_time' => $booking->preferred_time,
                        'status' => $booking->status,
                    ],
                );

                return $booking;
            },
        );

        return redirect()->route('customer.bookings.index');
    }

    public function cancel(Request $request, ServiceBooking $booking, AuditService $auditService): RedirectResponse
    {
        $customer = $request->user()->customer;
        abort_unless($customer, 403);
        abort_unless($booking->customer_id === $customer->id, 403);

        DB::transaction(function () use ($auditService, $booking, $customer): void {
            $lockedBooking = ServiceBooking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            abort_unless($lockedBooking->customer_id === $customer->id, 403);
            abort_unless(
                in_array($lockedBooking->status, ['requested', 'confirmed'], true) && $lockedBooking->service_id === null,
                403,
            );

            $before = [
                'status' => $lockedBooking->status,
            ];

            $lockedBooking->update([
                'status' => 'cancelled',
            ]);

            $auditService->record(
                'service_booking.cancelled',
                $lockedBooking,
                $before,
                [
                    'status' => $lockedBooking->status,
                ],
            );
        });

        return redirect()->route('customer.bookings.index');
    }
}
