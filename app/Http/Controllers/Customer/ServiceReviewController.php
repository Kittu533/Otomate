<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreServiceReviewRequest;
use App\Models\Service;
use App\Models\ServiceReview;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ServiceReviewController extends Controller
{
    public function store(
        StoreServiceReviewRequest $request,
        Service $service,
        AuditService $auditService,
    ): RedirectResponse {
        $service->loadMissing('kendaraan.customer', 'review');
        Gate::authorize('view', $service);

        if ($service->review()->exists()) {
            throw ValidationException::withMessages([
                'service' => 'Review untuk service ini sudah ada.',
            ]);
        }

        $customer = $request->user()->customer;
        abort_unless($customer && $customer->id === $service->kendaraan?->customer_id, 403);

        $review = ServiceReview::create([
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'rating' => $request->integer('rating'),
            'review' => $request->string('review')->toString(),
        ]);

        $auditService->record(
            'service_review.created',
            $review,
            [],
            [
                'service_id' => $review->service_id,
                'customer_id' => $review->customer_id,
                'rating' => $review->rating,
            ],
        );

        return redirect()->route('customer.services.show', $service);
    }
}
