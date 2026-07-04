<?php

namespace App\Http\Controllers\Mekanik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mekanik\StorePaymentRequest;
use App\Http\Requests\Mekanik\SyncPaymentStatusRequest;
use App\Models\Payment;
use App\Models\Service;
use App\Services\AuditService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function create(Service $service): View
    {
        abort_unless($service->assigned_mekanik_id === auth()->id(), 403);

        $service->load('kendaraan.customer', 'serviceDetails.product');

        return view('mekanik.payments.create', [
            'service' => $service,
        ]);
    }

    public function store(StorePaymentRequest $request, PaymentService $paymentService, AuditService $auditService): RedirectResponse
    {
        $service = Service::query()->findOrFail($request->integer('service_id'));
        abort_unless($service->assigned_mekanik_id === auth()->id(), 403);
        $payment = $paymentService->record($service, $request->validated());

        $auditService->record(
            'payment.recorded',
            $payment,
            [],
            [
                'service_id' => $payment->service_id,
                'metode' => $payment->metode,
                'provider' => $payment->provider,
                'reference' => $payment->reference,
                'jumlah' => number_format((float) $payment->jumlah, 2, '.', ''),
                'status' => $payment->status,
                'sync_status' => $payment->sync_status,
            ],
        );

        return redirect()->route('mekanik.invoices.show', $service);
    }

    public function sync(
        SyncPaymentStatusRequest $request,
        Payment $payment,
        PaymentService $paymentService,
        AuditService $auditService,
    ): RedirectResponse {
        $payment->loadMissing('service');
        abort_unless($payment->service?->assigned_mekanik_id === auth()->id(), 403);

        $before = [
            'status' => $payment->status,
            'sync_status' => $payment->sync_status,
        ];

        $payment = $paymentService->sync(
            $payment,
            $request->string('status')->toString(),
        );

        $auditService->record(
            'payment.synced',
            $payment,
            $before,
            [
                'status' => $payment->status,
                'sync_status' => $payment->sync_status,
            ],
        );

        return redirect()->route('mekanik.invoices.show', $payment->service);
    }

    public function invoice(Service $service): View
    {
        abort_unless($service->assigned_mekanik_id === auth()->id(), 403);

        $service->load('kendaraan.customer', 'serviceDetails.product', 'payments');

        return view('mekanik.invoices.show', [
            'service' => $service,
            'payment' => $service->payments()->latest('id')->first(),
        ]);
    }
}
