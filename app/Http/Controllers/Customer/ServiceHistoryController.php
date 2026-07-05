<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\ServiceReminder;
use App\Models\ServiceReminderRule;
use App\Services\ServiceReminderEvaluator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ServiceHistoryController extends Controller
{
    public function __construct(
        private readonly ServiceReminderEvaluator $serviceReminderEvaluator,
    ) {}

    public function dashboard(Request $request): View
    {
        $customerUserId = $request->user()->id;

        $services = Service::query()
            ->whereHas('kendaraan.customer', fn ($query) => $query->where('user_id', $customerUserId))
            ->count();

        $rules = ServiceReminderRule::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $recommendations = Service::query()
            ->with('kendaraan')
            ->whereHas('kendaraan.customer', fn ($query) => $query->where('user_id', $customerUserId))
            ->orderByDesc('tanggal')
            ->get()
            ->unique('kendaraan_id')
            ->map(fn (Service $service): ?array => $this->serviceReminderEvaluator->recommendationForService($service, $rules))
            ->filter()
            ->values();

        $reminders = ServiceReminder::query()
            ->with('kendaraan')
            ->where('status', 'pending')
            ->whereHas('customer', fn ($query) => $query->where('user_id', $customerUserId))
            ->latest('id')
            ->get();

        $activeBookingCount = ServiceBooking::query()
            ->whereHas('customer', fn ($query) => $query->where('user_id', $customerUserId))
            ->whereIn('status', ServiceBooking::occupyingStatuses())
            ->count();

        $latestBooking = ServiceBooking::query()
            ->with('kendaraan', 'assignedMekanik')
            ->whereHas('customer', fn ($query) => $query->where('user_id', $customerUserId))
            ->latest('id')
            ->first();

        $latestService = Service::query()
            ->with('kendaraan.customer', 'payments')
            ->whereHas('kendaraan.customer', fn ($query) => $query->where('user_id', $customerUserId))
            ->latest('id')
            ->first();

        return view('customer.dashboard', [
            'serviceCount' => $services,
            'activeBookingCount' => $activeBookingCount,
            'recommendations' => $recommendations,
            'reminders' => $reminders,
            'latestBooking' => $latestBooking,
            'latestService' => $latestService,
        ]);
    }

    public function index(Request $request): View
    {
        $services = Service::query()
            ->with('kendaraan.customer', 'payments')
            ->whereHas('kendaraan.customer', fn ($query) => $query->where('user_id', $request->user()->id))
            ->latest('id')
            ->get();

        return view('customer.services.index', [
            'services' => $services,
        ]);
    }

    public function show(Service $service): View
    {
        $service->load('kendaraan.customer', 'serviceDetails.product', 'payments', 'review');
        Gate::authorize('view', $service);

        return view('customer.services.show', [
            'service' => $service,
        ]);
    }

    public function invoice(Service $service): View
    {
        $service->load('kendaraan.customer', 'serviceDetails.product', 'payments');
        Gate::authorize('view', $service);

        $payment = $service->payments()->latest('id')->firstOrFail();
        Gate::authorize('view', $payment);

        return view('customer.invoices.show', [
            'service' => $service,
            'payment' => $payment,
        ]);
    }
}
