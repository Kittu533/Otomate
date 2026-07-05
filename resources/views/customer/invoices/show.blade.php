@extends('layouts.app')

@section('main_class', 'mx-auto w-full max-w-4xl px-4 py-8 sm:px-6')

@section('content')
    @include('customer.partials.header')

    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Tagihan</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">{{ $service->kendaraan->customer->name }}</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $service->kendaraan->plat_nomor }}</p>
        </div>

        <div class="space-y-3">
            @foreach ($service->serviceDetails as $detail)
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <p class="font-medium text-stone-900">{{ $detail->product->name }}</p>
                    <p class="text-sm text-stone-600">Jumlah {{ $detail->qty }} • {{ \App\Support\Rupiah::format($detail->subtotal) }}</p>
                </article>
            @endforeach
        </div>

        <div class="mt-6 text-sm text-stone-700">
            <p>Metode: {{ \App\Support\UiLabel::paymentMethod($payment->metode) }}</p>
            <p>Status Pembayaran: {{ \App\Support\UiLabel::paymentStatus($payment->status) }}</p>
            <p>Status Servis: {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}</p>
            <p>Total: {{ \App\Support\Rupiah::format($payment->jumlah) }}</p>
        </div>
    </section>
@endsection
