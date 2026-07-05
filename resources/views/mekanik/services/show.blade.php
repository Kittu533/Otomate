@extends('layouts.app')

@section('main_class', 'mx-auto w-full max-w-5xl px-4 py-8 sm:px-6')

@section('content')
    @include('mekanik.partials.header')

    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        @php
            $workflow = \App\Models\Service::mekanikOperationalWorkflow();
            $currentIndex = array_search($service->operational_status, $workflow, true);
            $nextStatus = is_int($currentIndex) ? $workflow[$currentIndex + 1] ?? null : null;
            $payment = $service->payments->sortByDesc('id')->first();
        @endphp
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Servis</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">{{ $service->kendaraan->customer->name }}</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $service->kendaraan->merk }} {{ $service->kendaraan->model }} - {{ $service->kendaraan->plat_nomor }}</p>
            <p class="mt-1 text-sm text-stone-600">Total: {{ \App\Support\Rupiah::format($service->total_biaya) }}</p>
            <p class="mt-1 text-sm text-stone-600">Mekanik Tertugas: {{ $service->assignedMekanik?->name ?? '-' }}</p>
            <p class="mt-1 text-sm text-stone-600">Status Operasional: {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}</p>
        </div>

        <div class="mb-6 flex flex-wrap gap-2">
            @if ($nextStatus)
                <form method="POST" action="{{ route('mekanik.services.update-status', $service) }}">
                    @csrf
                    <button type="submit" name="operational_status" value="{{ $nextStatus }}" class="rounded-md bg-amber-400 px-4 py-2 text-sm font-semibold text-stone-950">
                        Ubah ke {{ \App\Support\UiLabel::serviceStatus($nextStatus) }}
                    </button>
                </form>
            @endif

            @if ($payment)
                <a href="{{ route('mekanik.invoices.show', $service) }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700">
                    Lihat Tagihan
                </a>
            @elseif ($service->operational_status === 'ready_for_pickup')
                <a href="{{ route('mekanik.payments.create', $service) }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700">
                    Catat Pembayaran
                </a>
            @endif
        </div>

        @if ($service->operational_status === 'ready_for_pickup' && ! $service->hasSettledPayment())
            <div class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Unit sudah siap diambil. Status `selesai` akan ditutup otomatis setelah pembayaran final.
            </div>
        @elseif ($service->operational_status === 'done')
            <div class="mb-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                Job sudah selesai dan transaksi sudah final.
            </div>
        @endif

        <div class="space-y-3">
            @foreach ($service->serviceDetails as $detail)
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <p class="font-medium text-stone-900">{{ $detail->product->name }}</p>
                    <p class="text-sm text-stone-600">Jumlah {{ $detail->qty }} • Subtotal {{ \App\Support\Rupiah::format($detail->subtotal) }}</p>
                </article>
            @endforeach
        </div>
    </section>
@endsection
