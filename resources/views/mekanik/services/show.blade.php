@extends('layouts.app')

@section('content')
    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        @php
            $workflow = \App\Models\Service::operationalWorkflow();
            $currentIndex = array_search($service->operational_status, $workflow, true);
            $nextStatus = is_int($currentIndex) ? $workflow[$currentIndex + 1] ?? null : null;
        @endphp
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Service</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">{{ $service->kendaraan->customer->name }}</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $service->kendaraan->merk }} {{ $service->kendaraan->model }} - {{ $service->kendaraan->plat_nomor }}</p>
            <p class="mt-1 text-sm text-stone-600">Total: {{ number_format((float) $service->total_biaya, 0, ',', '.') }}</p>
            <p class="mt-1 text-sm text-stone-600">Assigned: {{ $service->assignedMekanik?->name ?? '-' }}</p>
            <p class="mt-1 text-sm text-stone-600">Status Operasional: {{ str($service->operational_status)->replace('_', ' ')->title() }} ({{ $service->operational_status }})</p>
        </div>

        @if (auth()->id() === $service->mekanik_id || auth()->id() === $service->assigned_mekanik_id)
            @if ($nextStatus)
                <form method="POST" action="{{ route('mekanik.services.update-status', $service) }}" class="mb-6 flex flex-wrap gap-2">
                    @csrf
                    <button type="submit" name="operational_status" value="{{ $nextStatus }}" class="rounded-md border border-stone-300 px-3 py-2 text-sm text-stone-700">
                        Ubah ke {{ str($nextStatus)->replace('_', ' ')->title() }}
                    </button>
                </form>
            @endif
        @endif

        <div class="space-y-3">
            @foreach ($service->serviceDetails as $detail)
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <p class="font-medium text-stone-900">{{ $detail->product->name }}</p>
                    <p class="text-sm text-stone-600">Qty {{ $detail->qty }} • Subtotal {{ number_format((float) $detail->subtotal, 0, ',', '.') }}</p>
                </article>
            @endforeach
        </div>
    </section>
@endsection
